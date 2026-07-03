<?php

use App\Jobs\PendingOatfiInvoiceSubmission;
use Illuminate\Support\Facades\Log;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;

    public $oatfiData;
    public $oatfi_business_data = [];
    public $user;
    public $company;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->reloadOatfi();
    }

    public function reloadOatfi()
    {
        $this->oatfiData = \App\Models\UserOatfiConnect::where('company_id', $this->company->id)
            ->orderby('id', 'desc')
            ->first();
        if (!$this->oatfiData) {
            /* automatically call */
            $this->integrateOatfi();
        } else {
            if ($this->oatfiData->oatfi_business_id == null){
                $this->integrateOatfi();
            }else {
                $this->updateOatfi();
            }
        }
        if ($this->oatfiData && $this->oatfiData->oatfi_business_json != null) {
            $jsonDecode = json_decode($this->oatfiData->oatfi_business_json, true);
            if (isset($jsonDecode['streetAddress'])) {
                $this->oatfi_business_data = $jsonDecode;
            }
        }
    }

    public function updateOatfi()
    {
        $business = $this->company;
        $data['metadata'] = [
            'avgMonthlySpend' => formatCurrency($business->avg_monthly_spend * 100, true) ?? null,
            'annualRevenue' => formatCurrency($business->annual_revenue * 100, true) ?? null,
        ];
        $user = $this->user;
        $address = \App\Models\UserAddress::where('company_id', $this->company->id)->first();
        $business = $this->company;
        $data['streetAddress'] = $address->short_address ?? null;
        $zip = cleanZipCode($address->zip);
        $data['city'] = $address->city ?? null;
        $data['state'] = $address->state ?? null;
        $data['postalCode'] = $zip;
        $data['name'] = $business->company_name ?? null;
        $data['taxId'] = $business->tax_id ?? null;
        $data['contactFirstName'] = $user->first_name ?? null;
        $data['contactLastName'] = $user->last_name ?? null;
        $data['contactEmail'] = $user->email;
        $data['contactPhoneNumber'] = $user->phone_number ?? null;
        $data['businessStartDateMonth'] = isset($business->start_month) ? numberToMonth($business->start_month) : null;
        $data['businessStartDateYear'] = $business->start_year ?? null;
        $data['businessEntityType'] = $business->industry_type ?? null;

        $plaidsRecord = \App\Models\UserPlaidConnect::where('company_id', $this->company->id)->first();
        if ($plaidsRecord && !empty($plaidsRecord->access_token)) {
            $data['plaidToken'] = $plaidsRecord->access_token;
        }
        $this->updateBusinessOfi($this->company, $data);

        $oatfi = $this->fetchBusiness($this->oatfiData->oatfi_business_id);
        if (isset($oatfi->streetAddress)) {
            $this->oatfiData->oatfi_business_json = json_encode($oatfi);
            $this->oatfiData->save();
        }
    }

    public function integrateOatfi()
    {
        try {
            $user = $this->user;
            $address = \App\Models\UserAddress::where('company_id', $this->company->id)->first();
            $business = $this->company;
            $uuid = \Illuminate\Support\Str::uuid();
            $this->oatfiData = \App\Models\UserOatfiConnect::where('company_id', $this->company->id)->first();
            if (!$this->oatfiData) {
                $otafi = $this->createBusiness($uuid, $address, $business, $user);
            }else{
                if ($this->oatfiData->oatfi_business_id == null) {
                    $otafi = $this->createBusiness($uuid, $address, $business, $user);
                }
            }
            $is_new_created = false;
            $otafiNew = $this->oatfiData ?: new \App\Models\UserOatfiConnect();
            $is_new_created = !$this->oatfiData;

            $otafiNew->user_id = $user->id;
            $otafiNew->company_id = $this->company->id;
            $is_success = false;
            if (isset($otafi) && isset($otafi->businesses[0]->externalId)) {
                $is_success = true;
                $otafiNew->oatfi_business_id = $otafi->businesses[0]->externalId;
                $otafiNew->status = 1;
                $otafiNew->save();

                $plaidsRecord = \App\Models\UserPlaidConnect::where('company_id', $this->company->id)->first();
                if ($plaidsRecord && !empty($plaidsRecord->access_token)) {
                    $data['plaidToken'] = $plaidsRecord->access_token;
                    $this->updateBusinessOfi($this->company, $data);
                }
                $oatfi = $this->fetchBusiness($otafiNew->oatfi_business_id);
                if (isset($oatfi->streetAddress)) {
                    $otafiNew->oatfi_business_json = json_encode($oatfi);
                    if ($is_new_created) {
                        $otafiNew->save();
                        try {
                            PendingOatfiInvoiceSubmission::dispatch($user->id);
                            Log::info('PendingOatfiInvoiceSubmission dispatched successfully.');
                        } catch (\Exception $exception) {
                        }
                    }
                }

                $this->dispatch('alert_pop', 'success', 'Your account has been linked successfully.');
            } else {
                $this->dispatch('alert_pop', 'error', $otafi->message ?? 'There was some error while connecting to Oatfi');
                $otafiNew->status = 0;
                $otafiNew->oatfi_response_json = json_encode($otafi);
            }

            $otafiNew->save();
            if ($is_success){
                $this->reloadOatfi();
            }
        } catch (\Exception $exception) {
            Log::error('Error integrating Oatfi: ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', 'There was some error, please try again');
        }
    }

    public function fetchBusinessInfo()
    {
        try {
            $oatfi = $this->fetchBusiness($this->oatfiData->oatfi_business_id);
            if (isset($oatfi->streetAddress)) {
                $this->oatfiData->oatfi_business_json = json_encode($oatfi);
                $this->oatfiData->save();
                $this->reloadOatfi();
                $this->dispatch('alert_pop', 'success', 'Data reloaded successfully');
            } else {
                $this->dispatch('alert_pop', 'error', $oatfi->message ?? 'There was some error while connecting to Oatfi');
            }
        } catch (\Exception $exception) {
            Log::error('Error fetching business info: ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', 'There was some error, please try again');
        }
    }
};
?>

<div>
    {!! generateBreadcrumb(
        [['name' => 'Integrations', 'url' => '#'], ['name' => 'Account Information', 'url' => 'integration.oatfi']],
        2,
    ) !!}
    <div class="card border-0 shadow mt-3">
        <div class="card-header border-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-start">
                <div class="w-100 text-md-start text-center">
                    <h2
                        style="font-size: 30px;
                        font-style: normal;
                        font-weight: 600;
                        color:#101828">
                        Account Information
                    </h2>
                </div>
                @if ($oatfiData && $oatfiData->status == 1)
                    <div
                        class="d-flex col-12 col-md-auto justify-content-md-end justify-content-center align-items-center">
                        <a wire:click="fetchBusinessInfo" href="javascript:void(0)" style="text-decoration: none"
                            class="">
                            <button
                                style="border-radius: 8px;
                            border: 1px solid #FF007A;
                            background: #FF007A;
                            padding: 10px 14px;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                class="d-flex justify-content-center align-items-center flex-row">
                                <i style="color: #fff" class="fa fa-globe"></i>
                                <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                    Refresh Data
                                </span>
                            </button>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="card-body table-responsive">
            @include('layouts.includes.loader')
            <div class="col-12">
                <div class="table-responsive">
                    <table class="table border-0 table-borderless">
                        <thead style="background: #F9FAFB">
                            <tr class="border-bottom">
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                            color: #475467">
                                        Harvv Client ID
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                        color: #475467">
                                        Action
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-bottom">
                                @if ($oatfiData && $oatfiData->status == 1)
                                    <td
                                        style="color:#5D6481;
                                        font-size: 14px;
                                        font-weight: 400;">
                                        {{ $oatfiData->oatfi_business_id }}</td>
                                    <td>
                                        <a href="" data-bs-toggle="modal" data-bs-target="#view_otafi">
                                            <svg class="ms-3" width="20" height="20" viewBox="0 0 20 20"
                                                fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M2.01677 10.5937C1.90328 10.414 1.84654 10.3241 1.81477 10.1855C1.79091 10.0814 1.79091 9.91727 1.81477 9.81317C1.84654 9.67458 1.90328 9.58473 2.01677 9.40503C2.95461 7.92005 5.74617 4.16602 10.0003 4.16602C14.2545 4.16602 17.0461 7.92005 17.9839 9.40503C18.0974 9.58473 18.1541 9.67458 18.1859 9.81317C18.2098 9.91727 18.2098 10.0814 18.1859 10.1855C18.1541 10.3241 18.0974 10.414 17.9839 10.5937C17.0461 12.0786 14.2545 15.8327 10.0003 15.8327C5.74617 15.8327 2.95461 12.0786 2.01677 10.5937Z"
                                                    stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                                <path
                                                    d="M10.0003 12.4993C11.381 12.4993 12.5003 11.3801 12.5003 9.99935C12.5003 8.61864 11.381 7.49935 10.0003 7.49935C8.61962 7.49935 7.50034 8.61864 7.50034 9.99935C7.50034 11.3801 8.61962 12.4993 10.0003 12.4993Z"
                                                    stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                    </td>
                                @else
                                    <td colspan="2">
                                        @if (!$oatfiData || (isset($oatfiData->status) && $oatfiData->status == 0))
                                            <a wire:click="integrateOatfi" href="javascript:void(0)"
                                                style="text-decoration: none"
                                                class="d-flex justify-content-center align-items-center w-100">
                                                <button
                                                    style="border-radius: 8px;
                                                border: 1px solid #FF007A;
                                                background: #FF007A;
                                                padding: 10px 14px;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                                    class="d-flex justify-content-center align-items-center flex-row">
                                                    <svg width="20" height="20" viewBox="0 0 20 20"
                                                        fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M9.99984 4.16797V15.8346M4.1665 10.0013H15.8332"
                                                            stroke="white" stroke-width="1.66667" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                    <span
                                                        style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                                        Connect Now
                                                    </span>
                                                </button>
                                            </a>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>


    <!-- Modal -->
    <div class="modal fade" id="view_otafi" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-center align-items-center">
                    <h5 style="color:#101828;
                    font-size: 18px;
                    font-weight: 600;"
                        class="modal-title" id="exampleModalLabel">Account Details</h5>
                </div>
                <div class="modal-body">
                    @foreach ($oatfi_business_data as $key => $value)
                        <div class="row mb-3">
                            <!-- Display the key -->
                            <div class="col-lg-5">
                                <b>{{ ucfirst(str_replace('_', ' ', $key)) }}:</b>
                            </div>

                            <!-- Display the value or iterate through sub-array -->
                            <div class="col-lg-6">
                                @if (is_array($value))
                                    @foreach ($value as $skey => $svalue)
                                        <div
                                            class="mt-3 mt-lg-0 col-12 d-flex justify-content-start align-items-center flex-lg-row flex-col">
                                            <div class="w-100 text-start">
                                                <b>{{ ucfirst(str_replace('_', ' ', $skey)) }}:</b>
                                            </div>
                                            <div class="ms-lg-1 w-100 text-start">
                                                {{ $svalue }}
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="w-100 text-start">
                                        {{ $value }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer">
                    <button type="button" class="col-12 col-md-3"
                        style="border-radius: 8px;
                        border: 1px solid #FF007A;
                        background:#FF007A;
                        padding: 10px 16px;
                        color:#FFF;
                        font-size: 16px;
                        font-weight: 600;
                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                        data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
