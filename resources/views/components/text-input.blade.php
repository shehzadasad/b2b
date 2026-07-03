@props(['disabled' => false])
<div class="input-group">
    <input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'form-control']) !!}>
</div>
