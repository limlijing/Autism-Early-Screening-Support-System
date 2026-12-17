@if ($child && $child->Cphoto)<img src="{{ asset('aess/routine/images/' . $child->Cphoto) }}" alt="">@elseif ($child && $child->Cgender === 'Male')👦@else👧@endif
