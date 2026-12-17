<?php

namespace App\Services;

use App\Models\Child;
use App\Models\OkuApplication;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * BPPOKU (Pindaan 2019) Bahagian A - Biodata Pemohon.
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

    public const FIELDS = [
        'mykad_no', 'army_no', 'full_name', 'marital_status', 'children_count',
        'home_phone', 'office_phone', 'mobile_phone', 'email',
        'mailing_address', 'city', 'postcode', 'state',
        'education_level', 'education_other', 'study_field', 'institution_name',
        'employment_sector', 'employment_status', 'occupation', 'employer_name', 'employer_phone',
        'employer_address', 'employer_city', 'employer_postcode', 'employer_state',
        'income_range', 'other_income', 'needs_job',
        'waris_mykad', 'waris_passport', 'waris_name', 'waris_nationality', 'waris_nationality_other',
        'waris_relationship', 'waris_relationship_other', 'waris_occupation', 'waris_income_range',
        'waris_address', 'waris_postcode', 'waris_city', 'waris_state',
        'waris_home_phone', 'waris_office_phone', 'waris_mobile_phone', 'waris_email',
        'waris_mailing_address', 'waris_mailing_postcode', 'waris_mailing_city', 'waris_mailing_state',
    ];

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
        return OkuApplication::where('ChildID', $child->ChildID)->first();
    }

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

    public function prefilledKeys(Child $child, User $parent): array
    {
        $known = array_merge($this->fromChild($child, $parent), $this->fromParent($parent));

        return array_keys(array_filter($known, fn ($value) => $value !== null && $value !== ''));
    }

    private function fromChild(Child $child, User $parent): array
    {
        $profile = $parent->parentProfile;
        $address = $this->splitAddress((string) $profile?->Paddress);
        $isMinor = $child->Cdateofbirth && $child->Cdateofbirth->age < 18;

        $data = [
            'mykad_no' => $child->CMykad,
            'full_name' => $child->Cname,
            'email' => $profile?->Pemail,
            'mailing_address' => $profile?->Paddress,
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
        $address = $this->splitAddress((string) $profile?->Paddress);

        $data = [
            'waris_mykad' => $profile?->PMyKad,
            'waris_name' => $profile?->Pname,
            'waris_nationality' => 'Malaysia',
            'waris_occupation' => $profile?->Poccupation,
            'waris_email' => $profile?->Pemail,
            'waris_address' => $profile?->Paddress,
            'waris_postcode' => $address['postcode'],
            'waris_state' => $address['state'],
            'waris_mailing_address' => $profile?->Paddress,
            'waris_mailing_postcode' => $address['postcode'],
            'waris_mailing_state' => $address['state'],
        ];

        if ($profile) {
            $other = OkuApplication::where('Pemail', $profile->Pemail)->latest('updated_at')->first();

            if ($other) {
                foreach ($other->only(array_filter(self::FIELDS, fn ($f) => str_starts_with($f, 'waris_'))) as $key => $value) {
                    if ($value !== null && $value !== '') {
                        $data[$key] = $value;
                    }
                }
            }
        }

        return $data;
    }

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

        if (!$state && preg_match('/kuala lumpur|\bKL\b/i', $address)) {
            $state = 'W.P. Kuala Lumpur';
        }
        if (!$state && preg_match('/penang/i', $address)) {
            $state = 'Pulau Pinang';
        }

        return ['postcode' => $postcode, 'state' => $state];
    }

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

    public function percent(array $values): int
    {
        $total = count(self::REQUIRED);

        return (int) round(($total - count($this->missing($values))) / $total * 100);
    }

    public function save(Child $child, User $parent, array $data): OkuApplication
    {
        $values = array_merge(array_fill_keys(self::FIELDS, null), $data);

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
            ['ChildID' => $child->ChildID],
            $values + ['Pemail' => $parent->parentProfile->Pemail, 'status' => $status],
        );

        if (!$child->CMykad && $values['mykad_no']) {
            $child->forceFill(['CMykad' => $values['mykad_no']])->save();
        }

        return $application;
    }
}
