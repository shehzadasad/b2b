@extends('layouts.app')
@section('content')
    <div class="py-4">
        <h4>Detail</h4>
        <div class="row">
            <div class="col-md-7 col-sm-7 col-12">
                <livewire:merchant.profile lazy />
            </div>
            <div class="col-md-5 col-sm-5 col-12">
                <livewire:merchant.change-password lazy />
            </div>
        </div>
    </div>
@endsection
