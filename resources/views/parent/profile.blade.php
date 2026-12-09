{{-- Was routine/parent/profile.php --}}
@extends('parent.layout', ['pageTitle' => 'Profile', 'pageCss' => 'parent_profile.css', 'active' => 'profile', 'breadcrumb' => '<a href="' . route('parent.home') . '">Parent Home</a> / Profile'])

@section('content')
<h1>Profile</h1>

<div class="two-columns">

    <div class="card">
        <h3>Personal information</h3>

        @if ($errors->info->any())
            <div class="message message-error">
                <ul class="error-list">
                    @foreach ($errors->info->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('parent.profile.update') }}">
            @csrf
            <input type="hidden" name="action" value="info">

            <label class="form-group">Full name
                <input type="text" name="name" value="{{ old('action') === 'info' ? old('name') : $parent->name }}">
            </label>

            <label class="form-group">Email
                <input type="email" name="email" value="{{ old('action') === 'info' ? old('email') : $parent->email }}">
            </label>

            <label class="form-group">Phone
                <input type="text" name="phone" value="{{ old('action') === 'info' ? old('phone') : $parent->phone_number }}">
            </label>

            <button class="button">Save changes</button>
        </form>
    </div>

    <div class="card">
        <h3>Change password</h3>

        @if ($errors->password->any())
            <div class="message message-error">
                <ul class="error-list">
                    @foreach ($errors->password->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('parent.profile.update') }}">
            @csrf
            <input type="hidden" name="action" value="password">

            <label class="form-group">Current password
                <input type="password" name="oldPassword">
            </label>

            <label class="form-group">New password (at least 8 characters)
                <input type="password" name="newPassword">
            </label>

            <label class="form-group">Confirm new password
                <input type="password" name="confirmPassword">
            </label>

            <button class="button">Update password</button>
        </form>
    </div>

</div>
@endsection
