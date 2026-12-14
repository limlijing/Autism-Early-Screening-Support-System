@php($title = 'BPPOKU Form: ' . $child->child_name)
@extends('parent.layout', ['pageTitle' => 'BPPOKU Form', 'pageCss' => 'parent_oku.css', 'active' => 'oku', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / <a href="' . route('parent.oku') . '">BPPOKU Form</a> / ' . e($child->child_name)])

@section('content')
@php($S = \App\Services\OkuFormService::class)
@php($form = compact('values', 'prefilled'))

<div class="title-row">
    <div>
        <h1>BPPOKU &ndash; Bahagian A</h1>
        <p class="page-subtitle">Biodata Pemohon for <strong>{{ $child->child_name }}</strong>
            (hendaklah diisi oleh Pemohon / Wakil / Waris Terdekat)</p>
    </div>
    @if ($application)
        <span class="status {{ $application->isCompleted() ? 'status-done' : 'status-draft' }}">
            {{ $application->isCompleted() ? 'Completed' : 'Draft' }}
        </span>
    @endif
</div>

@if (!$application)
    <div class="info-note">Fields marked <span class="auto-tag">auto-filled</span> came from your profile and your child's profile. Please check them.</div>
@elseif ($missing)
    <div class="info-note info-warn">Still needed to complete the form: {{ implode(', ', $missing) }}.</div>
@endif

@if ($errors->any())
    <div class="message message-error">
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="post" action="{{ route('parent.oku.save', $child->child_id) }}" id="okuForm" novalidate>
    @csrf

    {{-- ======================= MAKLUMAT PERIBADI ======================= --}}
    <section class="card oku-section">
        <h3 class="section-title">Maklumat Peribadi <small>Personal information</small></h3>
        <div class="oku-grid">
            @include('parent.oku.partials.input', $form + ['name' => 'mykad_no', 'label' => '1. No. MyKad/MyKid', 'maxlength' => 12, 'inputmode' => 'numeric', 'hint' => '12 digits, without "-"'])
            @include('parent.oku.partials.input', $form + ['name' => 'army_no', 'label' => '2. No. KP Tentera', 'maxlength' => 20])
            @include('parent.oku.partials.input', $form + ['name' => 'full_name', 'label' => '3. Nama Penuh', 'maxlength' => 150, 'span' => true])
            @include('parent.oku.partials.choices', $form + ['name' => 'marital_status', 'label' => '4. Status Perkahwinan', 'options' => $S::MARITAL])
            @include('parent.oku.partials.input', $form + ['name' => 'children_count', 'label' => '5. Bilangan Anak (orang)', 'type' => 'number', 'inputmode' => 'numeric'])
            <div></div>
            @include('parent.oku.partials.input', $form + ['name' => 'home_phone', 'label' => '6. No. Telefon Rumah', 'inputmode' => 'tel', 'placeholder' => '03-12345678'])
            @include('parent.oku.partials.input', $form + ['name' => 'office_phone', 'label' => '7. No. Telefon Pejabat', 'inputmode' => 'tel'])
            @include('parent.oku.partials.input', $form + ['name' => 'mobile_phone', 'label' => '8. No. Telefon Bimbit', 'inputmode' => 'tel', 'placeholder' => '012-3456789'])
            @include('parent.oku.partials.input', $form + ['name' => 'email', 'label' => '9. Alamat E-mel', 'type' => 'email'])
            @include('parent.oku.partials.textarea', $form + ['name' => 'mailing_address', 'label' => '10. Alamat Surat-Menyurat'])
            @include('parent.oku.partials.input', $form + ['name' => 'city', 'label' => '11. Bandar'])
            @include('parent.oku.partials.input', $form + ['name' => 'postcode', 'label' => '12. Poskod', 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('parent.oku.partials.select', $form + ['name' => 'state', 'label' => '13. Negeri', 'options' => $S::STATES, 'span' => true])
        </div>
    </section>

    {{-- ======================= MAKLUMAT PENDIDIKAN ======================= --}}
    <section class="card oku-section">
        <h3 class="section-title">Maklumat Pendidikan <small>Education</small></h3>
        <div class="oku-grid">
            @include('parent.oku.partials.choices', $form + ['name' => 'education_level', 'label' => '1. Tahap Pendidikan', 'options' => $S::EDUCATION])
            <div class="span-2" data-show-when="education_level=Lain-lain">
                @include('parent.oku.partials.input', $form + ['name' => 'education_other', 'label' => 'Lain-lain, nyatakan'])
            </div>
            @include('parent.oku.partials.input', $form + ['name' => 'study_field', 'label' => '2. Bidang pengajian (nyatakan)'])
            @include('parent.oku.partials.input', $form + ['name' => 'institution_name', 'label' => '3. Nama Institusi'])
        </div>
    </section>

    {{-- ======================= MAKLUMAT PEKERJAAN ======================= --}}
    <section class="card oku-section">
        <h3 class="section-title">Maklumat Pekerjaan <small>Employment</small></h3>
        <div class="oku-grid">
            @include('parent.oku.partials.choices', $form + ['name' => 'employment_sector', 'label' => '1. Sektor Pekerjaan', 'options' => $S::SECTOR])
            @include('parent.oku.partials.choices', $form + ['name' => 'employment_status', 'label' => '2. Status Pekerjaan', 'options' => $S::EMPLOYMENT_STATUS])
            @include('parent.oku.partials.input', $form + ['name' => 'occupation', 'label' => '3. Pekerjaan', 'span' => true])
            @include('parent.oku.partials.input', $form + ['name' => 'employer_name', 'label' => '4. Nama Majikan'])
            @include('parent.oku.partials.input', $form + ['name' => 'employer_phone', 'label' => '5. No. Tel. Majikan', 'inputmode' => 'tel'])
            @include('parent.oku.partials.textarea', $form + ['name' => 'employer_address', 'label' => '6. Alamat Majikan'])
            @include('parent.oku.partials.input', $form + ['name' => 'employer_city', 'label' => '7. Bandar'])
            @include('parent.oku.partials.input', $form + ['name' => 'employer_postcode', 'label' => '8. Poskod', 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('parent.oku.partials.select', $form + ['name' => 'employer_state', 'label' => '9. Negeri', 'options' => $S::STATES, 'span' => true])
            @include('parent.oku.partials.choices', $form + ['name' => 'income_range', 'label' => '10. Pendapatan (RM)', 'options' => $S::INCOME])
            @include('parent.oku.partials.input', $form + ['name' => 'other_income', 'label' => '11. Sumber Pendapatan Lain', 'hint' => 'Perkeso, Pencen, dsb', 'span' => true])
            @include('parent.oku.partials.choices', $form + ['name' => 'needs_job', 'label' => '12. Adakah anda memerlukan pekerjaan atau sedang mencari pekerjaan?', 'options' => $S::YES_NO])
        </div>
    </section>

    {{-- ======================= MAKLUMAT WARIS TERDEKAT ======================= --}}
    <section class="card oku-section">
        <h3 class="section-title">Maklumat Waris Terdekat <small>Next of kin (you)</small></h3>
        <div class="oku-grid">
            @include('parent.oku.partials.input', $form + ['name' => 'waris_mykad', 'label' => '1. No. MyKad', 'maxlength' => 12, 'inputmode' => 'numeric', 'hint' => '12 digits, without "-"'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_passport', 'label' => '2. No. Pasport', 'maxlength' => 30])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_name', 'label' => '3. Nama Penuh', 'maxlength' => 150, 'span' => true])
            @include('parent.oku.partials.choices', $form + ['name' => 'waris_nationality', 'label' => '4. Warganegara', 'options' => $S::NATIONALITY])
            <div class="span-2" data-show-when="waris_nationality=Lain-lain">
                @include('parent.oku.partials.input', $form + ['name' => 'waris_nationality_other', 'label' => 'Lain-lain (Nyatakan)'])
            </div>
            @include('parent.oku.partials.choices', $form + ['name' => 'waris_relationship', 'label' => '5. Hubungan', 'options' => $S::RELATIONSHIP])
            <div class="span-2" data-show-when="waris_relationship=Lain-lain">
                @include('parent.oku.partials.input', $form + ['name' => 'waris_relationship_other', 'label' => 'Lain-lain (Nyatakan)'])
            </div>
            @include('parent.oku.partials.input', $form + ['name' => 'waris_occupation', 'label' => '6. Pekerjaan', 'span' => true])
            @include('parent.oku.partials.choices', $form + ['name' => 'waris_income_range', 'label' => '7. Pendapatan Sebulan (RM)', 'options' => $S::INCOME])

            @include('parent.oku.partials.textarea', $form + ['name' => 'waris_address', 'label' => '8. Alamat Tetap'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_postcode', 'label' => '9. Poskod', 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_city', 'label' => '10. Bandar'])
            @include('parent.oku.partials.select', $form + ['name' => 'waris_state', 'label' => '11. Negeri', 'options' => $S::STATES, 'span' => true])

            @include('parent.oku.partials.input', $form + ['name' => 'waris_home_phone', 'label' => '12. No. Tel. Rumah', 'inputmode' => 'tel'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_office_phone', 'label' => '13. No. Tel. Pejabat', 'inputmode' => 'tel'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_mobile_phone', 'label' => '14. No. Tel. Bimbit', 'inputmode' => 'tel'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_email', 'label' => '15. Alamat E-mel', 'type' => 'email'])

            <label class="same-address span-2">
                <input type="checkbox" id="sameAddress"> Alamat surat-menyurat sama dengan alamat tetap
            </label>
            @include('parent.oku.partials.textarea', $form + ['name' => 'waris_mailing_address', 'label' => '16. Alamat Surat-Menyurat'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_mailing_postcode', 'label' => '17. Poskod', 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('parent.oku.partials.input', $form + ['name' => 'waris_mailing_city', 'label' => '18. Bandar'])
            @include('parent.oku.partials.select', $form + ['name' => 'waris_mailing_state', 'label' => '19. Negeri', 'options' => $S::STATES, 'span' => true])
        </div>
    </section>

    <div class="form-buttons sticky-buttons">
        <a class="button button-outline" href="{{ route('parent.oku') }}">Back</a>
        <button class="button">{{ $application ? 'Save changes' : 'Save form' }}</button>
    </div>
</form>

<script src="{{ asset('aess/routine/js/oku_form.js') }}"></script>
@endsection
