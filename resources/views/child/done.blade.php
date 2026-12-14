{{-- Was routine/child/done.php --}}
@extends('child.layout', ['pageTitle' => 'You did it', 'pageCss' => 'child_done.css', 'active' => 'rewards', 'background' => 'purple'])

@section('content')
<div class="done-page">
    <div class="chick">🐥</div>
    <p>A MOMENT TO CELEBRATE</p>
    <h1>You Did It!</h1>
    <p>Every little step is something to feel proud of.</p>
    <a class="big-button indigo inline" href="{{ route('parent.child-mode') }}">Yay!</a>
</div>
@endsection
