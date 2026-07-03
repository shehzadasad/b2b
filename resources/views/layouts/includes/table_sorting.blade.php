<a style="color: #475467;" href="javascript:void(0)" wire:click="setsortBy('{{ $field }}')">
    @if(isset($text))
        {{$text}}
    @endif
    @if ($sortBy === $field && $sortDirection === 'asc')
        {{-- Not sorted --}}
        <i class="fas fa-sort-up"></i>
    @elseif ($sortBy === $field && $sortDirection === 'desc')
        <i class="fas fa-sort-down"></i>
    @else
        {{-- Sorted descending --}}
        <i class="fas fa-sort"></i>
    @endif
</a>
