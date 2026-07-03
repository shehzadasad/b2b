<?php

use Illuminate\Support\Facades\Log;
use Livewire\Volt\Component;
use App\Models\User;

new class extends Component {
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;

    public $business_info;
    public $user;
    public $oatfi_underwriting;
    public $company;
    public $is_plaid_connected = false;
    public $is_qb_connected = false;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->reloadData();
        $this->is_plaid_connected = \App\Models\UserPlaidConnect::where('company_id', $this->company->id)->exists();
        $this->is_qb_connected = \App\Models\UserQuickbookConnect::where('company_id', $this->company->id)->exists();
    }

    public function reloadData()
    {
        $this->oatfi_underwriting = $this->company->oatfi_underwriting;
        if ($this->is_plaid_connected || $this->is_qb_connected) {
            $this->gettingUnderwritingInfo();
            if ($this->oatfi_underwriting) {
                $this->gettingUnderwritingInfo(true);
            } else {
                $this->gettingUnderwritingInfo();
            }
        }
    }

    public function gettingUnderwritingInfo($refresh = false)
    {

        if ($this->is_plaid_connected || $this->is_qb_connected) {
            $oatfi_Info = $this->company->oatfi_info;
            if (isset($oatfi_Info->oatfi_business_id)) {

                $runUnderwrite = false;
                if (!$this->company->oatfi_underwriting) {
                    $runUnderwrite = true;
                } elseif ($this->company->oatfi_underwriting->status != 'APPROVED') {
                    $runUnderwrite = true;
                }

//                if ($runUnderwrite) {
                    if (!$this->company->oatfi_underwriting) {
                        $result = $this->checkUnderwritingStatus($oatfi_Info->oatfi_business_id, $refresh);
                    } elseif ($refresh) {
                        $result = $this->checkUnderwritingStatus($oatfi_Info->oatfi_business_id, $refresh);
                    } else {
                        $result = $this->checkUnderwritingStatus($oatfi_Info->oatfi_business_id, $refresh);
                    }


                    if (isset($result->status) && $this->company->id > 0) {
                        if ($this->company->oatfi_underwriting) {
                            $oatfi_underwriting = $this->company->oatfi_underwriting;
                        } else {
                            if (!$this->company->oatfi_underwriting) {
                                $oatfi_underwriting = new \App\Models\UnderWritingStatus();
                            } else {
                                $oatfi_underwriting = $this->company->oatfi_underwriting;
                            }
                            $oatfi_underwriting->user_id = $this->user->id;
                        }
                        $oatfi_underwriting->company_id = $this->company->id;
                        if (!empty($result->creditLimit) && $result->creditLimit !== 0) {
                        $oatfi_underwriting->creditLimit_cents = @$result->creditLimit;
                        }
                        $oatfi_underwriting->status = @$result->status;
                        $oatfi_underwriting->uw_json = json_encode(@$result);
                        $oatfi_underwriting->save();

                        $this->oatfi_underwriting = $oatfi_underwriting;
                        if ($refresh = false) {
                            /* underwriting initiated */
                            try {
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'underwriting_initiated', $attributesArray);

                                $attributesArray2 = ['underwriting_status' => @$result->status];

                                $updateCompany = $this->updateCompany($this->company->company_name, $attributesArray2);

                                if (@$result->status == 'APPROVED') {
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'underwriting_approved', $attributesArray);
                                } else if (@$result->status == 'DECLINED') {
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'underwriting_denied', $attributesArray);
                                }
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                            }
                        }
                        $this->dispatch('alert_pop', 'success', 'data updated successfully');
                    } else {
                        $this->dispatch('alert_pop', 'error', @$result->message);
                    }
//                }
            }
        } else {
            $this->dispatch('alert_pop', 'error', 'Please connect your plaid account or Quickbook account to proceed');
        }
    }
}; ?>

<div>
    <div class="card border-0 shadow mt-3">
        <div class="card-header">
            <div
                class="d-flex justify-content-lg-between justify-content-center flex-col flex-lg-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        class="d-flex flex-lg-row flex-col justify-content-lg-start justify-content-center align-items-center">
                        <div style="color:#101828;
                        font-size: 18px;
                        font-weight: 600;" class="me-2 mb-2 mb-md-0">
                            Business Onboarding Status
                        </div>
                        <div style="color:#101828;
                        font-size: 14px;
                        font-weight: 400;">
                            {!! getSVStatusBadge($oatfi_underwriting->status ?? 'Pending') !!}
                        </div>
                    </h2>
                </div>
                <div
                    class="d-flex w-100 flex-xl-row flex-col justify-content-xl-end justify-content-center align-items-center">
                    @if (isset($oatfi_underwriting->status))
                        <div
                            class="w-100 mt-2 mt-xl-0 d-flex flex-xl-row flex-col justify-content-xl-end justify-content-center align-items-center">
                            <a href="javascript:void(0)" wire:click="gettingUnderwritingInfo({{ true }})" style="border-radius: 8px;
                                padding: 10px 16px;
                                border: 1px solid #FF007A;
                                background:#FF007A;
                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                color: #FFF;
                                font-size: 16px;
                                font-weight: 600;" class="col-12 col-xl-auto text-center"><i class="fa fa-globe"></i>
                                Refresh</a>

                            <a href="javascript:void(0)" wire:click="gettingUnderwritingInfo({{ false }})" style="border-radius: 8px;
                                padding: 10px 16px;
                                border: 1px solid #FF007A;
                                background:#FF007A;
                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                color: #FFF;
                                font-size: 16px;
                                font-weight: 600;" class="ms-xl-2 mt-2 mt-xl-0 col-12 col-xl-auto text-center"><i
                                    class="fa fa-globe"></i>
                                Resubmit for
                                Underwriting</a>
                        </div>
                    @else
                        <div
                            class="w-100 mt-2 mt-md-0 d-flex flex-md-row flex-col justify-content-md-end justify-content-center align-items-center">
                            <a href="javascript:void(0)" wire:click="gettingUnderwritingInfo" style="border-radius: 8px;
                            padding: 10px 16px;
                            border: 1px solid #FF007A;
                            background:#FF007A;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                            color: #FFF;
                            font-size: 16px;
                            font-weight: 600;" class="mt-2 mt-md-0 col-12 col-md-auto text-center"><i
                                    class="fa fa-globe"></i> Submit
                                for Underwriting</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body">
            @include('layouts.includes.loader')
            <div class="table-responsive">
                <table class="table border-0 table-borderless">
                    <thead style="background: #F9FAFB">
                    <tr class="border-bottom">
                        <th>
                                <span style="border-radius: 2px;
                                color: #475467">
                                    Financing Limit
                                </span>
                        </th>
                        <th>
                                <span style="border-radius: 2px;
                                color: #475467">
                                    Supplemental Data Requested
                                </span>
                        </th>
                        <th>
                                <span style="border-radius: 2px;
                                color: #475467">
                                    Available To Factor
                                </span>
                        </th>
                        <th>
                                <span style="border-radius: 2px;
                                color: #475467">
                                    Status
                                </span>
                        </th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr class="border-bottom">
                        @if ($oatfi_underwriting)
                            <td style="color:#5D6481;
                             font-size: 14px;
                             font-weight: 400;">
                                {{ centsToDollars($oatfi_underwriting->creditLimit_cents) ?? 'NILL' }}</td>
                            <td style="color:#5D6481;
                             font-size: 14px;
                             font-weight: 400;">
                                {{ $oatfi_underwriting->supplementalDataRequested ? 'YES' : 'NO' }}</td>
                            <td style="color:#5D6481;
                             font-size: 14px;
                             font-weight: 400;">
                                {{ $oatfi_underwriting->availableToFactor_cents ?? 'NILL' }}</td>
                            <td>
                                {!! getSVStatusBadge($oatfi_underwriting->status ?? 'pending') !!}</td>
                        @endif
                    </tr>
                    </tbody>
                </table>

            </div>
        </div>
    </div>
