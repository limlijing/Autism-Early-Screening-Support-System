<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

/**
 * My Children pages of Parent Mode (Child table).
 */
class ChildrenController extends Controller
{
    public function __construct(private ParentModeService $mode)
    {
    }

    public function index(Request $request)
    {
        $parent = $request->user();

        return view('parent.children.index', [
            'children' => $this->mode->children($parent),
            'activeChild' => $this->mode->activeChild($parent),
        ]);
    }

    public function action(Request $request): RedirectResponse
    {
        $parent = $request->user();
        $child = $this->mode->findChild($parent, (int) $request->input('id'));

        if (!$child) {
            return redirect()->route('parent.children');
        }

        // Choose the active child (the routine pages show this child)
        if ($request->input('action') === 'activate') {
            $this->mode->setActiveChild($child);
            session()->flash('message', $child->Cname . ' is now the active child.');
        }

        // Remove a child
        if ($request->input('action') === 'delete') {
            if ($this->mode->children($parent)->count() <= 1) {
                session()->flash('message', 'You need at least one child profile.');
                session()->flash('messageType', 'error');
            } else {
                $photo = $child->Cphoto;
                $child->delete();

                if ($photo) {
                    File::delete(public_path('aess/routine/images/' . $photo));
                }

                session()->forget('active_child_id');
                session()->flash('message', 'Child profile removed.');
            }
        }

        return redirect()->route('parent.children');
    }

    // ------------------------------------------------------ Add / Edit Child
    public function create()
    {
        return view('parent.children.form', ['child' => null]);
    }

    public function edit(Request $request, int $child)
    {
        $found = $this->mode->findChild($request->user(), $child);

        abort_unless($found, 404);

        return view('parent.children.form', ['child' => $found]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $child = Child::create([
            'Pemail' => $request->user()->parentProfile->Pemail,
            'Cname' => $data['name'],
            'Cdateofbirth' => $data['dob'],
            'Cgender' => $data['gender'],
            'CMykad' => $data['mykad'] !== '' ? $data['mykad'] : null,
            'Crace' => $data['race'] !== '' ? $data['race'] : null,
            'Cnotes' => $data['notes'] !== '' ? $data['notes'] : null,
            'Cphoto' => $request->hasFile('photo') ? $this->mode->storePhoto($request->file('photo')) : null,
        ]);

        $this->mode->setActiveChild($child);

        return redirect()
            ->route('parent.children')
            ->with('message', 'Child profile added and set as the active child.');
    }

    public function update(Request $request, int $child): RedirectResponse
    {
        $found = $this->mode->findChild($request->user(), $child);

        abort_unless($found, 404);

        $data = $this->validated($request, $found->ChildID);

        $found->fill([
            'Cname' => $data['name'],
            'Cdateofbirth' => $data['dob'],
            'Cgender' => $data['gender'],
            'CMykad' => $data['mykad'] !== '' ? $data['mykad'] : null,
            'Crace' => $data['race'] !== '' ? $data['race'] : null,
            'Cnotes' => $data['notes'] !== '' ? $data['notes'] : null,
        ]);

        if ($request->hasFile('photo')) {
            if ($found->Cphoto) {
                File::delete(public_path('aess/routine/images/' . $found->Cphoto));
            }
            $found->Cphoto = $this->mode->storePhoto($request->file('photo'));
        }

        $found->save();

        return redirect()->route('parent.children')->with('message', 'Child profile saved.');
    }

    private function validated(Request $request, ?int $ignoreChildId = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'dob' => trim((string) $request->input('dob')),
            'mykad' => trim((string) $request->input('mykad', '')),
            'race' => trim((string) $request->input('race', '')),
            'notes' => trim((string) $request->input('notes', '')),
        ]);

        $mykadRule = ['nullable', 'digits:12'];
        if ($ignoreChildId !== null) {
            $mykadRule[] = Rule::unique('Child', 'CMykad')->ignore($ignoreChildId, 'ChildID');
        } else {
            $mykadRule[] = Rule::unique('Child', 'CMykad');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'dob' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['Female', 'Male'])],
            'mykad' => $mykadRule,
            'race' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:1953'],
        ], [
            'name.required' => 'Child name is required.',
            'dob.required' => 'Please choose a valid date of birth.',
            'dob.date_format' => 'Please choose a valid date of birth.',
            'dob.before_or_equal' => 'Date of birth cannot be in the future.',
            'mykad.digits' => 'MyKad must be 12 digits.',
            'mykad.unique' => 'This MyKad number is already registered.',
            'photo.*' => 'Photo must be JPG, PNG, GIF or WEBP and smaller than 2 MB.',
        ]);

        $data['mykad'] = (string) ($data['mykad'] ?? '');
        $data['race'] = (string) ($data['race'] ?? '');
        $data['notes'] = (string) ($data['notes'] ?? '');

        return $data;
    }
}
