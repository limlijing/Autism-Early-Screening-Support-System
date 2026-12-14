{{-- Was routine/child/change.php --}}
@extends('child.layout', ['pageTitle' => 'Change Activity', 'pageCss' => 'child_change.css', 'active' => 'home', 'background' => 'blue'])

@section('content')
<p class="back-link"><a href="{{ route('child.break') }}">← Back to break</a></p>

<h1>Change Activity</h1>
<p class="page-subtitle">Pick something else you would like to do.</p>

<form method="post" action="{{ route('child.change.store') }}" class="pick-grid">
    @csrf

    @foreach ($options as $name => $icon)
        <button class="pick" name="pick" value="{{ $name }}">
            <span>{{ $icon }}</span>
            {{ $name }}
        </button>
    @endforeach
</form>
@endsection
