<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

/**
 * My Children pages of Parent Mode (was routine/parent/children.php and child_form.php).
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
            session()->flash('message', $child->child_name . ' is now the active child.');
        }

        // Remove a child
        if ($request->input('action') === 'delete') {
            if ($this->mode->children($parent)->count() <= 1) {
                session()->flash('message', 'You need at least one child profile.');
                session()->flash('messageType', 'error');
            } else {
                $photo = $child->photo_path;
                $child->delete(); // routines, activities and requests are removed by the foreign keys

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
            'parent_id' => $request->user()->user_id,
            'child_name' => $data['name'],
            'mykad_number' => $data['mykad_number'] !== '' ? $data['mykad_number'] : null,
            'date_of_birth' => $data['dob'],
            'gender' => $data['gender'],
            'diagnosis_level' => $data['diagnosis'],
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
            'photo_path' => $request->hasFile('photo') ? $this->mode->storePhoto($request->file('photo')) : null,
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

        $data = $this->validated($request, $found->child_id);

        $found->fill([
            'child_name' => $data['name'],
            'mykad_number' => $data['mykad_number'] !== '' ? $data['mykad_number'] : null,
            'date_of_birth' => $data['dob'],
            'gender' => $data['gender'],
            'diagnosis_level' => $data['diagnosis'],
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
        ]);

        // keep the old photo if no new photo was uploaded
        if ($request->hasFile('photo')) {
            if ($found->photo_path) {
                File::delete(public_path('aess/routine/images/' . $found->photo_path));
            }
            $found->photo_path = $this->mode->storePhoto($request->file('photo'));
        }

        $found->save();

        return redirect()->route('parent.children')->with('message', 'Child profile saved.');
    }

    // $ignoreId is the child we are editing, so its own MyKad number is not "already used"
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'dob' => trim((string) $request->input('dob')),
            'notes' => trim((string) $request->input('notes')),
            // "210101-01-1234" and "210101011234" are the same, so keep only the digits
            'mykad_number' => preg_replace('/\D/', '', (string) $request->input('mykad_number')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'mykad_number' => ['nullable', 'digits:12', Rule::unique('children', 'mykad_number')->ignore($ignoreId, 'child_id')],
            'dob' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['Female', 'Male'])],
            'diagnosis' => ['required', Rule::in(ParentModeService::DIAGNOSIS_LIST)],
            'notes' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:1953'],
        ], [
            'name.required' => 'Child name is required.',
            'mykad_number.digits' => 'MyKad number must have 12 digits.',
            'mykad_number.unique' => 'This MyKad number is already used by another child.',
            'dob.required' => 'Please choose a valid date of birth.',
            'dob.date_format' => 'Please choose a valid date of birth.',
            'dob.before_or_equal' => 'Date of birth cannot be in the future.',
            'photo.*' => 'Photo must be JPG, PNG, GIF or WEBP and smaller than 2 MB.',
        ]);

        $data['notes'] = (string) ($data['notes'] ?? '');
        $data['mykad_number'] = (string) ($data['mykad_number'] ?? '');

        return $data;
    }
}
