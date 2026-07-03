@php

$route = route('invoice.payment.index',$row->uuid);
if (isset($type) && $type == 'pending') {
   $route = route('invoice.payment.pending',$row->uuid);
}

@endphp

<div wire:key="key_{{$row->id}}">
    <button id="copyLinkButton" class="copyLinkButton" data-link="{{$route}}">
        <i class="fa fa-copy"></i>
    </button>
</div>


