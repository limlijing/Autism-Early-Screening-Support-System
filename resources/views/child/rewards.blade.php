{{-- Was routine/child/rewards.php --}}
@extends('child.layout', ['pageTitle' => 'Rewards', 'pageCss' => 'child_rewards.css', 'active' => 'rewards', 'background' => 'lavender'])

@section('content')
<div class="title-row">
    <h1>Rewards</h1>
    <span class="star-chip">⭐ {{ $child->stars }} stars</span>
</div>

@if (session('notice'))
    <div class="notice">{{ session('notice') }}</div>
@endif

<div class="star-banner">
    <span>🌟</span>
    <div>
        <h2>You have {{ $child->stars }} stars!</h2>
        <p>Keep doing little steps and collect more for your favourite rewards.</p>
    </div>
</div>

<div class="box">
    <h3>🎁 Reward Shop</h3>

    <form method="post" action="{{ route('child.rewards.redeem') }}" class="shop">
        @csrf

        @foreach ($rewards as $key => $reward)
            <div class="shop-item">
                <span>{{ $reward[1] }}</span>
                <strong>{{ $reward[0] }}</strong>
                <small>⭐ {{ $reward[2] }}</small>
                <button class="big-button indigo" name="item" value="{{ $key }}" @disabled($child->stars < $reward[2])>Redeem</button>
            </div>
        @endforeach
    </form>
</div>

<div class="box">
    <h3>🎉 My rewards</h3>

    @if ($myRewards->isEmpty())
        <p class="empty-text">You have not used your stars yet.</p>
    @endif

    @foreach ($myRewards as $myReward)
        <div class="my-reward">
            <strong>{{ $myReward->RequestDescription }}</strong>
            @if ($myReward->RequestStatus === 'Given')
                <span class="reward-given">Given ✓</span>
            @else
                <span class="reward-waiting">Waiting for your parent</span>
            @endif
        </div>
    @endforeach
</div>
@endsection
