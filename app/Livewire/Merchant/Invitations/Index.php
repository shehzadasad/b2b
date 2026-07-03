<?php

namespace App\Livewire\Merchant\Invitations;

use App\Mail\CustomerOnboardingInvitationEmail;
use App\Models\MerchantApiKey;
use App\Models\MerchantCustomerInvite;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';


    public $user;

//    protected $listeners = ['acceptInvitationFn' => 'acceptInvitation'];

    public $company;

    public function mount(){
        $this->user = loggedInUser();
        $this->company = $this->user->company();
    }
    public function setsortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'asc';
        }
        $this->sortBy = $field;

    }

    public function resetSearchFn()
    {
        $this->reset('q');
        $this->sortBy = "created_at";
        $this->sortDirection = "desc";
        $this->resetPage();
    }

    public function searchFn()
    {
        $this->resetPage();

    }

    public function resendInviteFn($id)
    {

        try {
            $id = decrypt($id);
            $result = MerchantCustomerInvite::findOrFail($id); // This will automatically throw a ModelNotFoundException if no entry is found

            DB::transaction(function () use ($result) {

                $apiKey = MerchantApiKey::where('company_id', $this->company->id)->where('status', 1)->first();
                $apiToken = null;
                if (!$apiKey) {
                    /* CREATE API KEY */
                    $newAPI = new MerchantApiKey();
                    $newAPI->user_id = $this->user->id;
                    $newAPI->company_id = $this->company->id;
                    $newAPI->api_key = generateUniqueKey();
                    $newAPI->save();
                    $apiToken = $newAPI->api_key;
                } else {
                    $apiToken = $apiKey->api_key;
                }
                $registerUrl = url('register') . '?token=' . $apiToken.'&ref_id='.encrypt($result->id);
                Mail::to($result->email)->send(new CustomerOnboardingInvitationEmail($result->email, $registerUrl, false));
                $result->email_body = view('mails.user.onboarding', ['registerUrl' => $registerUrl])->render();
                $result->save();

                $this->dispatch('alert_pop','success', 'Invitation has been accepted successfully');
            });

        } catch (DecryptException $e) {
            Log::error("Decryption error: {$e->getMessage()}");
            $this->dispatch('alert_pop', 'error','Invalid invitation data provided');
        } catch (\Exception $e) {
            Log::error("Error accepting invitation: {$e->getMessage()}");
            $this->dispatch('alert_pop', 'error','There was an error. Please try again later');
        }

    }

    public function render()
    {

        $this->q = trim($this->q);
        $data['invites'] = MerchantCustomerInvite::where('company_id', $this->company->id)
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where('email', 'like', "%{$q}%");
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.merchant.invitations.index',$data)->layout('layouts.app');
    }
}
