@if ($child && $child->photo_path)<img src="{{ asset('aess/routine/images/' . $child->photo_path) }}" alt="">@elseif ($child && $child->gender === 'Male')👦@else👧@endif
