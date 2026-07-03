@props(['messages'])
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'list m-0 p-0']) }}>
        @foreach ((array) $messages as $message)
            <li class="list-group-item p-0 px-0 m-0 f12 text-danger">{{ $message }}</li>
        @endforeach
    </ul>
@endif
