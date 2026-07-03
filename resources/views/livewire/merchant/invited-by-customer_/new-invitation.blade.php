<div>

    @include('auth.includes.heading_and_support_text',
    ['heading'=>'Yay ! You are done with the application.',
    'supporting_text'=>'Please review the provided information before submitting'])

    <div class="card  border-0">
        <div class="card-header p-1 m-0 d-flex justify-content-between">
            <b>Account Information Section </b>
            <a href="{{route('customer.invite.new.merchant.edit',$invite->invite_token)}}" class="text-end text-success">Edit</a>
        </div>
        <div class="card-body">
            <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id">
            <ul class="list-unstyled">
                <li class="d-flex justify-content-between">
                    <span>  First Name  : {{$invite->first_name??''}}</span>
                    <span> Last Name : {{$invite->last_name??''}}</span>
                </li>

                <li> Email : {{$invite->email??''}}</li>
                <li> Phone Number : {{$invite_json->full_phone_number??''}}</li>
                <li> Account Type : Seller</li>
            </ul>

        </div>
    </div>
    <div class="card  border-0">
        <div class="card-header p-1 m-0">
            <b>Business Information </b>
        </div>
        <div class="card-body">

            <ul class="list-unstyled">
                <li> Company Name : {{$invite_json->company_name??''}}</li>
                <li> Start Month :
                    <small>{{numberToMonth($invite_json->start_month)??''}}</small>
                </li>
                <li> Start Year :
                    <small>{{$invite_json->start_year??''}}</small></li>
                <li> TaxId : <small>{{$invite_json->tax_id??''}}</small></li>
                <li> Business Type :
                    <small>{{$invite_json->business_type??''}}</small></li>
                <li> Annual Revenue :
                    <small>{{formatCurrency($invite_json->annual_revenue)??''}}</small></li>
                <li> Average Monthly Spend :
                    <small>{{formatCurrency($invite_json->avg_monthly_spend)??''}}</small>
                </li>
            </ul>
        </div>
    </div>
    <div class="card  border-0">
        <div class="card-header p-1 m-0">
            <b>Address Information </b>
        </div>
        <div class="card-body">

            @php
            if ($invite_json->address){
            $expload = explode(',', $invite_json->address);
            }
            @endphp
            <ul class="list-unstyled">
                <li> Address : <small>{{$expload[0]??''}}</small></li>
                <li> City : {{$invite_json->city??''}}</li>
                <li> State : {{$invite_json->state??''}}</li>
                <li> Zip : {{$invite_json->zip??''}}</li>
                <li> Country : {{$invite_json->country??''}}</li>
            </ul>
        </div>
    </div>
{{--    @if(!isset($invite_json->password))--}}
    <div class="card  border-0">
        <div class="card-header p-1 m-0 d-flex justify-content-between">
            <b>Set Password</b>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 mt-3">
                    {!! textInputWithoutlabel('Password','password',true,null,'password','password',null,array('maxlenth=18','minlegth=8')) !!}

                </div>
                <div class="col-12 mt-3">
                    {!! textInputWithoutlabel('Confirm Password','password_confirmation',true,null,'password','password_confirmation',null,array('maxlenth=18','minlegth=8')) !!}
                </div>
            </div>
        </div>
    </div>
{{--    @endif--}}
    <div class="row">
        <div class="col-12s">
            <div class="mt-4 d-flex justify-content-between">
                <div>
                    <a href="javascript:void(0)" wire:click="rejectInvitation"  wire:loading.attr="disabled"
                       class=" btn btn-simple thankyou-back-btn text-center">
                        Reject & Go Back
                    </a>
                </div>
                <div>
                    <a href="javascript:void(0)" wire:click="confirmData" wire:loading.attr="disabled"
                       class="btn text-center continue-btn">
                        <b wire:loading>
                    <span class="spinner-border spinner-border-sm mr-2" role="status"
                          aria-hidden="true"></span>
                            Processing ...
                        </b>
                        <b wire:loading.remove>
                            Accept & Continue
                        </b>

                    </a>
                </div>

            </div>
        </div>
    </div>
    <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id">
</div>
@include('auth.includes.customer_io_tracking')
@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            anonymousId = localStorage.getItem('anonymousId');
            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

            document.getElementById('customer_io_anonymous_id').value = anonymousId;

            let attributesArray = [];

            let attributesArrayResult = pullDeviceIpInfo();
            if (attributesArrayResult) {
                attributesArray = attributesArrayResult;
            }

            let event_name = 'RegisterPageStep6ReviewInfo';

            let flag = 'PageView';
            //if (country.toLowerCase() === 'united states') {
            let response1 = trackCustomerEvent(event_name, attributesArray, flag);
            //}

            if (response1 == null) {
                let attributesObject = {};


                let event_name2 = 'sign_up_info_reviewed';

                let flag2 = 'AnonymousEvent';
                //if (country.toLowerCase() === 'united states') {
                trackCustomerEvent(event_name2, attributesObject, flag2);
                //}
            }
        });

    </script>
@endpush
@script
<script>
    document.addEventListener('livewire:initialized', () => {
        const data = {
            id: document.getElementById('customer_io_anonymous_id').value
        };
        $wire.dispatch('setAnonymousIdFn', data);
    });
</script>
<script>function initApollo(){var n=Math.random().toString(36).substring(7),o=document.createElement("script");
        o.src="https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache="+n,o.async=!0,o.defer=!0,
            o.onload=function(){window.trackingFunctions.onLoad({appId:"663369ec3b5900043a7724e9"})},
            document.head.appendChild(o)}initApollo();</script>
@endscript
