<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\UserPlaidAccount;
use Illuminate\Support\Facades\Log;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\PlaidConnect;
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;

    public $user;

    public $plaidsRecord;

    public string $unique_id;

    public $accounts = [];
    public $institution;
    public $company;

    public $updated_needed = false;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->reloadPlaid();
    }

    public function reloadPlaid()
    {
        $this->plaidsRecord = \App\Models\UserPlaidConnect::where('company_id', $this->company->id)->first();
        if ($this->plaidsRecord) {
            $accountInfoSubmit = $this->getPlaidAccountInfo($this->plaidsRecord->access_token);

            if (isset($accountInfoSubmit->error_code)) {
                $this->updated_needed = true;
                $this->plaidsRecord->is_valid = 0;
                $this->plaidsRecord->webhook_json = json_encode($accountInfoSubmit);
                $this->plaidsRecord->save();
            } else {
                if ($accountInfoSubmit) {
                    Log::info('plaid check - ' . json_encode($accountInfoSubmit));
                    if (isset($accountInfoSubmit->accounts)) {
                        $accounts = $accountInfoSubmit->accounts;
                        $sendEvent = false;
                        if (is_array($accounts) && sizeof($accounts) != 0) {
                            foreach ($accounts as $account) {
                                $checkExist = UserPlaidAccount::where('plaid_account_id', $account->account_id)->first();
                                if (!$checkExist) {
                                    // insert data
                                    $obj = new UserPlaidAccount();
                                    $obj->user_id = $this->user->id;
                                    $obj->company_id = $this->company->id;
                                    $obj->name = $account->name;
                                    $obj->plaid_account_id = $account->account_id;
                                    $obj->routing_no = @$accountInfoSubmit->numbers->ach[0]->routing;
                                    $obj->account_no = @$accountInfoSubmit->numbers->ach[0]->account;
                                    $obj->wire_routing = @$accountInfoSubmit->numbers->ach[0]->wire_routing;
                                    $obj->type = $account->subtype;
                                    $obj->save();

                                    $sendEvent = true;
                                }
                            }
                            if ($sendEvent) {
                                try {
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'bank_account_connected', $attributesArray);

                                    $attributesArray2 = ['bank_accounts_count' => sizeof($accounts)];

                                    $updateCompany = $this->updateCompany($this->company->company_name, $attributesArray2);
                                } catch (\Exception $e) {
                                    Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
                                }
                            }
                        }
                    } else {
                        try {
                            $attributesArray = ['userId' => $this->user->id, 'company_id' => $this->company->id, 'error' => 'Accounts not found for plaid'];

                            $customerIoResponse = $this->trackEvent($this->user->id, 'bank_account_connection_failed', $attributesArray);
                        } catch (\Exception $e) {
                            Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
                        }

                        Log::info('Accounts not found for plaid userId - ' . $this->user->id);
                    }
                    $this->plaidsRecord->json_data = json_encode($accountInfoSubmit, true);
                    $this->plaidsRecord->save();
                }
            }

            if (isset($this->plaidsRecord->meta_data) && $this->plaidsRecord->meta_data) {
                $jsonDecode = json_decode($this->plaidsRecord->meta_data);
                if (isset($jsonDecode->institution)) {
                    $this->institution = $jsonDecode->institution;
                }
                if (isset($jsonDecode->accounts)) {
                    //$this->accounts = $jsonDecode->accounts;
                    $this->accounts = UserPlaidAccount::where('company_id', $this->company->id)->get();
                }
            }
        }
    }

    public function createLinkToken()
    {
        // Generate a link token using Plaid SDK
        $this->unique_id = \Illuminate\Support\Str::uuid();

        $linkToken = $this->generatePlaidLinkToken($this->user, $this->unique_id);
        if (isset($linkToken->link_token)) {
            $this->dispatch('plaidLinkTokenCreated', $linkToken->link_token);
        } else {
            if (is_string($linkToken)) {
                $this->dispatch('alert_pop', 'error', $linkToken);
            } else {
                $this->dispatch('alert_pop', 'error', json_encode($linkToken));
            }
        }
    }

    public function processPublicToken($publicToken, $metadata)
    {

        try {
            // Exchange public token for an access token
            $accessTokenResponse = $this->exchangePublicTokenForAccessToken($publicToken);

            if (!isset($accessTokenResponse->access_token)) {
                $this->dispatch('alert_pop', 'error', 'There was an error while connecting to Plaid');
                return;
            }

            \Illuminate\Support\Facades\DB::beginTransaction();

            // Remove any existing Plaid connections for this company
            $existingPlaids = \App\Models\UserPlaidConnect::where('company_id', $this->company->id)->get();

            foreach ($existingPlaids as $row) {
                if ($row->access_token) {
                    $this->removePlaidItem($row->access_token);
                }
                $row->is_valid = 0;
                $row->save();
                $row->delete();
            }

            \App\Models\UserPlaidAccount::where('company_id', $this->company->id)->delete();
            // Create a new Plaid connection record
            $plaidConnect = new \App\Models\UserPlaidConnect();
            $plaidConnect->user_id = $this->user->id;
            $plaidConnect->company_id = $this->company->id;
            $plaidConnect->plaid_user_id = $this->unique_id;
            $plaidConnect->public_token = $publicToken;
            $plaidConnect->access_token = $accessTokenResponse->access_token;
            $plaidConnect->item_id = $accessTokenResponse->item_id;
            $plaidConnect->request_id = $accessTokenResponse->request_id;
            $plaidConnect->meta_data = json_encode($metadata);
            $plaidConnect->save();

            \Illuminate\Support\Facades\DB::commit();

            $data['plaidToken'] = $accessTokenResponse->access_token;
            $result = $this->updateBusinessOfi($this->company, $data);
            if (isset($result->externalId) && !empty($result->externalId)) {
                $plaidConnect->is_oatfi_connected = 1;
                $plaidConnect->save();
            }

            updateUserIntegrationConfig($this->company->id, 'plaid', 'completed', true);

            // Reload Plaid data
            return redirect(route('integration.plaid'));

            // Dispatch a success alert
            $this->dispatch('alert_pop', 'success', 'Plaid connected successfully');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            // Log the error for debugging purposes
            Log::error('Error processing public token: ' . $e->getMessage());

            // Dispatch an error alert
            $this->dispatch('alert_pop', 'error', 'There was an error while connecting to Plaid');
        }
    }
}; ?>

<div>
    {!! generateBreadcrumb(
        [['name' => 'Integrations', 'url' => '#'], ['name' => 'Plaid', 'url' => 'integration.plaid']],
        2,
    ) !!}
    <div class="card border-0 shadow mt-3">
        <div class="card-header border-0 mb-0 pb-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-start">
                <div class="w-100 text-md-start text-center">
                    <h2
                        class="d-flex flex-md-row flex-col justify-content-md-start justify-content-center align-items-center">
                        <div
                            style="font-size: 30px;
                        font-style: normal;
                        font-weight: 600;
                        color:#101828">
                            Plaid Integration
                        </div>

                        @if (isset($institution->name))
                            <span
                                class="fs-5 ms-md-2 mt-2 mt-md-0 invoice-status invoice-settled">{{ $institution->name ?? '' }}</span>
                        @endif
                    </h2>
                    <p class="col-12">
                        Your connected bank account will be used for sending and receiving funds from/to Harvv.
                    </p>
                </div>
                <div class="d-flex col-12 col-md-auto justify-content-md-end justify-content-center align-items-center">
                    <a wire:click="createLinkToken" href="javascript:void(0)" style="text-decoration: none"
                        class="">
                        <button
                            style="border-radius: 8px;
                        border: 1px solid #FF007A;
                        background: #FF007A;
                        padding: 10px 14px;
                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                            class="d-flex justify-content-center align-items-center flex-row">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path d="M9.99984 4.16797V15.8346M4.1665 10.0013H15.8332" stroke="white"
                                    stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                @if ($plaidsRecord)
                                    Reconnect Plaid
                                @else
                                    Connect Plaid
                                @endif
                            </span>
                        </button>
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body mt-0 pt-0">
            @include('layouts.includes.loader')
            @if ($updated_needed)
                <div class="row">
                    <div class="col-12">
                        <div class="alert alert-danger">
                            Your Access token has been expired.Please re-link your accounts.
                        </div>
                    </div>
                </div>
            @endif
            <div class="row">
                <div class="col-12">
                    <div class="table-responsive">
                        <table class="table border-0 table-borderless">
                            <thead style="background: #F9FAFB">
                                <tr class="border-bottom">
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                        color: #475467">
                                            Name
                                        </span>
                                    </th>
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                    color: #475467">
                                            Routing No
                                        </span>
                                    </th>
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                    color: #475467">
                                            Accounting No
                                        </span>
                                    </th>
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                    color: #475467">
                                            Wire Routing
                                        </span>
                                    </th>
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                   color: #475467">
                                            Subtype
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (!empty($accounts))

                                    @foreach ($accounts as $account)
                                        <tr class="border-bottom">
                                            <td
                                                style="color:#5D6481;
                                    font-size: 14px;
                                    font-weight: 400;">
                                                {{ $account->name }}</td>
                                            <td
                                                style="color:#5D6481;
                                    font-size: 14px;
                                    font-weight: 400;">
                                                {{ $account->routing_no }}</td>
                                            <td
                                                style="color:#5D6481;
                                    font-size: 14px;
                                    font-weight: 400;">
                                                {{ $account->account_no }}</td>
                                            <td
                                                style="color:#5D6481;
                                    font-size: 14px;
                                    font-weight: 400;">
                                                {{ $account->wire_routing }}</td>
                                            <td
                                                style="color:#5D6481;
                                    font-size: 14px;
                                    font-weight: 400;">
                                                {{ $account->type }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td style="color:#5D6481;
                                    font-size: 14px;
                                    font-weight: 400;"
                                            colspan="5">No accounts found.</td>
                                    </tr>
                                @endif

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('js')
    <script src="https://cdn.plaid.com/link/v2/stable/link-initialize.js"></script>
@endpush
@script
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('plaidLinkTokenCreated', linkToken => {
                console.log(linkToken);
                const handler = Plaid.create({
                    token: linkToken,
                    onSuccess: (public_token, metadata) => {
                        $wire.call('processPublicToken', public_token, metadata);
                    },

                });
                handler.open();
            });
        });
    </script>
@endscript
