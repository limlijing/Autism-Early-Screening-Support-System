<?php

namespace App\Http\Controllers;

use App\Services\OkuFormService as Oku;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * BPPOKU Bahagian A (Biodata Pemohon) - filled in by the parent, one form per child.
 */
class OkuController extends Controller
{
    public function __construct(private ParentModeService $mode, private Oku $oku)
    {
    }

    // List of children with the state of each form
    public function index(Request $request)
    {
        $parent = $request->user();

        $rows = $this->mode->children($parent)->map(function ($child) use ($parent) {
            $application = $this->oku->find($child);
            $values = $this->oku->values($child, $parent, $application);

            return (object) [
                'child' => $child,
                'application' => $application,
                'percent' => $application ? $this->oku->percent($values) : 0,
            ];
        });

        return view('parent.oku.index', ['rows' => $rows]);
    }

    // Add (first time) or edit (after that)
    public function edit(Request $request, int $child)
    {
        $parent = $request->user();
        $found = $this->mode->findChild($parent, $child);

        abort_unless($found, 404);

        $application = $this->oku->find($found);
        $values = $this->oku->values($found, $parent, $application);

        return view('parent.oku.form', [
            'child' => $found,
            'application' => $application,
            'values' => $values,
            'prefilled' => $application ? [] : $this->oku->prefilledKeys($found, $parent),
            'missing' => $application ? $this->oku->missing($values) : [],
        ]);
    }

    public function save(Request $request, int $child): RedirectResponse
    {
        $parent = $request->user();
        $found = $this->mode->findChild($parent, $child);

        abort_unless($found, 404);

        $data = $request->validate($this->rules($found), $this->messages());

        $application = $this->oku->save($found, $parent, $data);

        return redirect()
            ->route('parent.oku.edit', $found->child_id)
            ->with('message', $application->isCompleted()
                ? 'BPPOKU form saved. All required information is complete.'
                : 'BPPOKU form saved as a draft. You can come back and finish it later.');
    }

    private function rules($child): array
    {
        $phone = ['nullable', 'regex:/^[0-9+\-\s()]{7,20}$/'];
        $postcode = ['nullable', 'digits:5'];
        $text = fn (int $max) => ['nullable', 'string', 'max:' . $max];
        $in = fn (array $list) => ['nullable', Rule::in($list)];

        return [
            // Maklumat Peribadi
            'mykad_no' => ['nullable', 'digits:12', Rule::unique('children', 'mykad_number')->ignore($child->child_id, 'child_id')],
            'army_no' => $text(20),
            'full_name' => ['required', 'string', 'max:150'],
            'marital_status' => $in(Oku::MARITAL),
            'children_count' => ['nullable', 'integer', 'between:0,30'],
            'home_phone' => $phone,
            'office_phone' => $phone,
            'mobile_phone' => $phone,
            'email' => ['nullable', 'email', 'max:255'],
            'mailing_address' => $text(500),
            'city' => $text(100),
            'postcode' => $postcode,
            'state' => $in(Oku::STATES),

            // Maklumat Pendidikan
            'education_level' => $in(Oku::EDUCATION),
            'education_other' => $text(100),
            'study_field' => $text(150),
            'institution_name' => $text(150),

            // Maklumat Pekerjaan
            'employment_sector' => $in(Oku::SECTOR),
            'employment_status' => $in(Oku::EMPLOYMENT_STATUS),
            'occupation' => $text(100),
            'employer_name' => $text(150),
            'employer_phone' => $phone,
            'employer_address' => $text(500),
            'employer_city' => $text(100),
            'employer_postcode' => $postcode,
            'employer_state' => $in(Oku::STATES),
            'income_range' => $in(Oku::INCOME),
            'other_income' => $text(150),
            'needs_job' => $in(Oku::YES_NO),

            // Maklumat Waris Terdekat
            'waris_mykad' => ['nullable', 'digits:12'],
            'waris_passport' => $text(30),
            'waris_name' => $text(150),
            'waris_nationality' => $in(Oku::NATIONALITY),
            'waris_nationality_other' => $text(60),
            'waris_relationship' => $in(Oku::RELATIONSHIP),
            'waris_relationship_other' => $text(60),
            'waris_occupation' => $text(100),
            'waris_income_range' => $in(Oku::INCOME),
            'waris_address' => $text(500),
            'waris_postcode' => $postcode,
            'waris_city' => $text(100),
            'waris_state' => $in(Oku::STATES),
            'waris_home_phone' => $phone,
            'waris_office_phone' => $phone,
            'waris_mobile_phone' => $phone,
            'waris_email' => ['nullable', 'email', 'max:255'],
            'waris_mailing_address' => $text(500),
            'waris_mailing_postcode' => $postcode,
            'waris_mailing_city' => $text(100),
            'waris_mailing_state' => $in(Oku::STATES),
        ];
    }

    private function messages(): array
    {
        return [
            'full_name.required' => 'Nama Penuh (full name) is required.',
            'mykad_no.digits' => 'No. MyKad/MyKid must be 12 digits, without "-".',
            'mykad_no.unique' => 'This MyKad number is already used by another child profile.',
            'waris_mykad.digits' => 'Waris: No. MyKad must be 12 digits, without "-".',
            '*.digits' => 'Poskod must be 5 digits.',
            '*.regex' => 'Phone number can only contain digits, spaces, "+", "-" and brackets.',
            '*.email' => 'Please enter a valid email address.',
        ];
    }
}
