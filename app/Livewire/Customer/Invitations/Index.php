<?php

namespace App\Livewire\Customer\Invitations;

use App\Models\MerchantCustomer;
use App\Models\MerchantCustomerInvite;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use SebastianBergmann\Type\TrueType;

use App\Traits\CustomerIo;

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

    protected $listeners = [
        'acceptInvitationFn' => 'acceptInvitation',
        'cancelInvitationFn' => 'cancelInvitation',
        ];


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

    public function acceptInvitation($id)
    {
        try {
            $id = decrypt($id);
            $result = MerchantCustomerInvite::findOrFail($id); // This will automatically throw a ModelNotFoundException if no entry is found

            DB::transaction(function () use ($result) {
                $merchantCustomer = MerchantCustomer::withTrashed()
                    ->where([
                        'merchant_user_id' => $result->merchant_user_id,
                        'customer_user_id' => $result->customer_user_id
                    ])->first() ?? new MerchantCustomer();

                $merchantCustomer->fill([
                    'merchant_user_id' => $result->merchant_user_id,
                    'customer_user_id' => $result->customer_user_id,
                    'company_id' => $result->company_id,
                    'customer_company_id' => $result->customer_company_id,
                    'status' => 1,
                    'deleted_at' => null
                ])->save();

                $result->update(['status' => "accepted"]);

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
    public function cancelInvitation($id)
    {
        try {
            $id = decrypt($id);
            $result = MerchantCustomerInvite::findOrFail($id); // This will automatically throw a ModelNotFoundException if no entry is found

            DB::transaction(function () use ($result) {
                $result->update(['status' => "rejected"]);
                $this->dispatch('alert_pop','success', 'Invitation has been rejected successfully');
            });

            try{
                $merchant_user = User::findOrFail($result->merchant_user_id);
                $attributesArray = ['user_id' => $result->merchant_user_id, 'buyer_invite_email' => $result->email, 'seller_email' => $merchant_user->email];
                $customerIoResponse = $this->trackEvent($result->merchant_user_id, 'buyer_rejected_invite', $attributesArray);
            }catch(\Exception $e){
                Log::error("Error while recording customerio event for cancelInvitation: {$e->getMessage()}");
            }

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
        $data['invites'] = MerchantCustomerInvite::where('customer_company_id', $this->company->id)
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q) {

                        // Add condition to search in the related 'User' model
                        $query->orWhereHas('merchant', function ($query) use ($q) {
                            $query->where('first_name', 'like', "%{$q}%")
                                ->orWhere('last_name', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%")
                                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
                        })

                        // Add condition to search in the 'UserBusinessInfo' through 'User' model
                        ->orWhereHas('merchant.business', function ($query) use ($q) {
                            $query->where('company_name', 'like', "%{$q}%");
                        });
                });
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.customer.invitations.index',$data)->layout('layouts.app');
    }
}
