@props(['value'])

<label {{ $attributes->merge(['class' => 'mb-0']) }}>
    {{ $value ?? $slot }}
</label>
