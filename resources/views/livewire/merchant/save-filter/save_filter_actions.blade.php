<div class="dropdown">
    <button class="invoice-reject-button dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
        Saved Layouts
    </button>
    @if(count($savedFilters) > 0)
    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
        @foreach($savedFilters as $row)
            <li><a class="dropdown-item" href="{{ $row->data }}">{{ $row->name }}</a></li>
        @endforeach
    </ul>
    @endif
</div>
<a href="javascipt:void(0)"  style="text-decoration: none" class="saveFilter {{isset($custom_class)?$custom_class:'mx-3'}}">
    <button
        class="d-flex justify-content-center align-items-center flex-row invoice-reject-button">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M2.5 3C2.5 2.17157 3.17157 1.5 4 1.5H13.2929C13.6834 1.5 14.0574 1.65804 14.3284 1.93934L17.0607 4.67157C17.342 4.94263 17.5 5.31658 17.5 5.70711V16C17.5 16.8284 16.8284 17.5 16 17.5H4C3.17157 17.5 2.5 16.8284 2.5 16V3Z"
                stroke="black"
                stroke-width="1.66667"
                stroke-linecap="round"
                stroke-linejoin="round"/>
            <path
                d="M13.5 2V5.5H9.5V2H13.5Z"
                stroke="black"
                stroke-width="1.66667"
                stroke-linecap="round"
                stroke-linejoin="round"/>
            <path
                d="M6 10H14"
                stroke="black"
                stroke-width="1.66667"
                stroke-linecap="round"
                stroke-linejoin="round"/>
            <path
                d="M8 13H12"
                stroke="black"
                stroke-width="1.66667"
                stroke-linecap="round"
                stroke-linejoin="round"/>
        </svg>


        <span style="margin-left:5px; font-weight:600; font-size:14px">
            Save Layout
        </span>
    </button>
</a>
