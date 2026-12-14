<?php

namespace App\Services;

use App\Models\Child;
use App\Models\OkuApplication;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * BPPOKU (Pindaan 2019) Bahagian A - Biodata Pemohon.
 *
 * The form is for the child (the applicant). The parent is the "Waris Terdekat".
 * Everything we already know (child profile + parent profile) is filled in
 * automatically the first time; after that the saved form is shown.
 */
class OkuFormService
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_COMPLETED = 'completed';

    public const MARITAL = ['Tidak Berkahwin', 'Berkahwin', 'Balu/ Duda', 'Bercerai', 'Berpisah', 'Tiada Maklumat'];

    public const EDUCATION = [
        'Tidak bersekolah', 'Pra-Sekolah', 'Sekolah Rendah', 'Sekolah Menengah', 'Kolej Vokasional/Teknik',
        'Sijil', 'Diploma', 'Sarjana Muda', 'Sarjana', 'Doktor Falsafah', 'Lain-lain',
    ];

    public const SECTOR = ['Kerajaan', 'Badan berkanun', 'Swasta', 'Pertubuhan Bukan Kerajaan', 'Bekerja sendiri', 'Tidak Berkenaan'];

    public const EMPLOYMENT_STATUS = ['Tidak Bekerja', 'Majikan', 'Pekerja Kerajaan', 'Pekerja Swasta', 'Pekerja Sendiri', 'Pesara'];

    public const INCOME = [
        'Di bawah RM500.00', 'RM500.00-RM999.00', 'RM1,000.00-RM1,999.00',
        'RM2,000.00-RM2,999.00', 'RM3,000.00-RM3,999.00', 'RM4,000.00 dan ke atas',
    ];

    public const NATIONALITY = ['Malaysia', 'Lain-lain'];

    public const RELATIONSHIP = ['Ibu', 'Bapa', 'Suami/isteri', 'Penjaga', 'Saudara kandung', 'Lain-lain'];

    public const YES_NO = ['Ya', 'Tidak'];

    public const STATES = [
        'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
        'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
        'W.P. Kuala Lumpur', 'W.P. Labuan', 'W.P. Putrajaya',
    ];

    // Every column the parent can edit.
    public const FIELDS = [
        // Maklumat Peribadi
        'mykad_no', 'army_no', 'full_name', 'marital_status', 'children_count',
        'home_phone', 'office_phone', 'mobile_phone', 'email',
        'mailing_address', 'city', 'postcode', 'state',
        // Maklumat Pendidikan
        'education_level', 'education_other', 'study_field', 'institution_name',
        // Maklumat Pekerjaan
        'employment_sector', 'employment_status', 'occupation', 'employer_name', 'employer_phone',
        'employer_address', 'employer_city', 'employer_postcode', 'employer_state',
        'income_range', 'other_income', 'needs_job',
        // Maklumat Waris Terdekat
        'waris_mykad', 'waris_passport', 'waris_name', 'waris_nationality', 'waris_nationality_other',
        'waris_relationship', 'waris_relationship_other', 'waris_occupation', 'waris_income_range',
        'waris_address', 'waris_postcode', 'waris_city', 'waris_state',
        'waris_home_phone', 'waris_office_phone', 'waris_mobile_phone', 'waris_email',
        'waris_mailing_address', 'waris_mailing_postcode', 'waris_mailing_city', 'waris_mailing_state',
    ];

    // Fields that must be filled before the form counts as "Completed".
    // (A leaf can be satisfied by one of several fields, e.g. MyKad or Passport.)
    public const REQUIRED = [
        'mykad_no' => 'No. MyKad/MyKid',
        'full_name' => 'Nama Penuh',
        'marital_status' => 'Status Perkahwinan',
        'mobile_phone' => 'No. Telefon Bimbit',
        'mailing_address' => 'Alamat Surat-Menyurat',
        'city' => 'Bandar',
        'postcode' => 'Poskod',
        'state' => 'Negeri',
        'education_level' => 'Tahap Pendidikan',
        'employment_sector' => 'Sektor Pekerjaan',
        'employment_status' => 'Status Pekerjaan',
        'income_range' => 'Pendapatan',
        'needs_job' => 'Memerlukan pekerjaan',
        'waris_name' => 'Waris: Nama Penuh',
        'waris_mykad|waris_passport' => 'Waris: No. MyKad / No. Pasport',
        'waris_nationality' => 'Waris: Warganegara',
        'waris_relationship' => 'Waris: Hubungan',
        'waris_address' => 'Waris: Alamat Tetap',
        'waris_postcode' => 'Waris: Poskod',
        'waris_city' => 'Waris: Bandar',
        'waris_state' => 'Waris: Negeri',
        'waris_mobile_phone' => 'Waris: No. Telefon Bimbit',
    ];

    public function find(Child $child): ?OkuApplication
    {
        return OkuApplication::where('child_id', $child->child_id)->first();
    }

    /**
     * The values shown in the form: the saved application if there is one,
     * if not what we already know about the child and the parent.
     */
    public function values(Child $child, User $parent, ?OkuApplication $application): array
    {
        if ($application) {
            return $application->only(self::FIELDS);
        }

        return array_merge(
            array_fill_keys(self::FIELDS, null),
            $this->fromChild($child, $parent),
            $this->fromParent($parent),
        );
    }

    // Which fields were filled in by us (shown with a "pre-filled" hint).
    public function prefilledKeys(Child $child, User $parent): array
    {
        $known = array_merge($this->fromChild($child, $parent), $this->fromParent($parent));

        return array_keys(array_filter($known, fn ($value) => $value !== null && $value !== ''));
    }

    private function fromChild(Child $child, User $parent): array
    {
        $profile = $parent->parentProfile;
        $address = $this->splitAddress((string) $profile?->address);
        $isMinor = $child->date_of_birth && $child->date_of_birth->age < 18;

        $data = [
            'mykad_no' => $child->mykad_number,
            'full_name' => $child->child_name,
            // contact details: the parent's, because the child has none of their own
            'mobile_phone' => $parent->phone_number,
            'email' => $parent->email,
            'mailing_address' => $profile?->address,
            'postcode' => $address['postcode'],
            'state' => $address['state'],
        ];

        if ($isMinor) {
            $data += [
                'marital_status' => 'Tidak Berkahwin',
                'children_count' => 0,
                'employment_sector' => 'Tidak Berkenaan',
                'employment_status' => 'Tidak Bekerja',
                'needs_job' => 'Tidak',
            ];
        }

        return $data;
    }

    private function fromParent(User $parent): array
    {
        $profile = $parent->parentProfile;
        $address = $this->splitAddress((string) $profile?->address);

        $data = [
            'waris_name' => $parent->name,
            'waris_nationality' => 'Malaysia',
            'waris_occupation' => $profile?->occupation,
            'waris_mobile_phone' => $parent->phone_number,
            'waris_email' => $parent->email,
            'waris_address' => $profile?->address,
            'waris_postcode' => $address['postcode'],
            'waris_state' => $address['state'],
            'waris_mailing_address' => $profile?->address,
            'waris_mailing_postcode' => $address['postcode'],
            'waris_mailing_state' => $address['state'],
        ];

        // Another child already has a form: the parent's details are the same, so reuse them.
        $other = OkuApplication::where('parent_id', $parent->user_id)->latest('updated_at')->first();

        if ($other) {
            foreach ($other->only(array_filter(self::FIELDS, fn ($f) => str_starts_with($f, 'waris_'))) as $key => $value) {
                if ($value !== null && $value !== '') {
                    $data[$key] = $value;
                }
            }
        }

        return $data;
    }

    // Best effort: the profile address is one line, so we only look for a 5-digit postcode and a state name.
    private function splitAddress(string $address): array
    {
        $postcode = preg_match('/\b(\d{5})\b/', $address, $match) ? $match[1] : null;
        $state = null;

        foreach (self::STATES as $name) {
            if (Str::contains(Str::lower($address), Str::lower($name))) {
                $state = $name;
                break;
            }
        }

        // "Kuala Lumpur" / "Pulau Pinang" written in a different way
        if (!$state && preg_match('/kuala lumpur|\bKL\b/i', $address)) {
            $state = 'W.P. Kuala Lumpur';
        }
        if (!$state && preg_match('/penang/i', $address)) {
            $state = 'Pulau Pinang';
        }

        return ['postcode' => $postcode, 'state' => $state];
    }

    // The required fields that are still empty (label list).
    public function missing(array $values): array
    {
        $missing = [];

        foreach (self::REQUIRED as $keys => $label) {
            $filled = collect(explode('|', $keys))->contains(fn ($key) => filled($values[$key] ?? null));

            if (!$filled) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    // 0-100
    public function percent(array $values): int
    {
        $total = count(self::REQUIRED);

        return (int) round(($total - count($this->missing($values))) / $total * 100);
    }

    // Save (add or update) the form of this child.
    public function save(Child $child, User $parent, array $data): OkuApplication
    {
        $values = array_merge(array_fill_keys(self::FIELDS, null), $data);

        // Alternative fields only matter when "Lain-lain" is chosen.
        if ($values['education_level'] !== 'Lain-lain') {
            $values['education_other'] = null;
        }
        if ($values['waris_nationality'] !== 'Lain-lain') {
            $values['waris_nationality_other'] = null;
        }
        if ($values['waris_relationship'] !== 'Lain-lain') {
            $values['waris_relationship_other'] = null;
        }

        $status = $this->missing($values) ? self::STATUS_DRAFT : self::STATUS_COMPLETED;

        $application = OkuApplication::updateOrCreate(
            ['child_id' => $child->child_id],
            $values + ['parent_id' => $parent->user_id, 'status' => $status],
        );

        // The child profile has no MyKad field in My Children: remember it there too.
        if (!$child->mykad_number && $values['mykad_no']) {
            $child->forceFill(['mykad_number' => $values['mykad_no']])->save();
        }

        return $application;
    }
}
