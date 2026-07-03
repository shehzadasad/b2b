<?php

namespace App\Livewire\Merchant\Customers;

use App\Mail\CustomerOnboardingInvitationEmail;
use App\Mail\MerchantExistCustomerInvites;
use App\Models\EmailLog;
use App\Models\MerchantApiKey;
use App\Models\MerchantCustomerInvite;
use App\Models\SaveFilters;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithPagination;

use App\Traits\CustomerIo;

class Index extends Component
{

    use WithPagination;
    use CustomerIo;

    protected $paginationTheme = 'bootstrap';
    public $user;
    public $add = false;
    public $is_added = false;

    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public $email;

    public $company;

    protected $listeners = ['modalHidden' => 'handleModalHidden'];

    public function mount(){
        $this->user = loggedInUser();
        $this->company = $this->user->company();
    }

    public function handleModalHidden()
    {
        $this->is_added = false;
        $this->email = '';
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

    public function addFn()
    {
        $this->add = !$this->add;
    }

    public function addCustomerFn()
    {
        $this->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    $disallowedDomains = array_unique([
                       'yandex.com', 'protonmail.com',
                        'mail.com', 'gmx.com', 'inbox.com', 'rediffmail.com', 'mailinator.com',
                        'lycos.com', 'rocketmail.com', 'hotmail.co.uk', 'yahoo.co.uk',
                        'ymail.com', 'live.co.uk', 'hotmail.fr', 'yahoo.fr', 'live.fr',
                        'hotmail.de', 'yahoo.de', 'live.de', 'hotmail.it', 'yahoo.it', 'live.it',
                        'tutanota.com', 'guerrillamail.com', '10minutemail.com', 'temp-mail.org',
                        'temp-mail.ru', 'yopmail.com', 'cock.li', 'trashmail.com', 'spambog.com',
                        'tempmail.de', 'mailnesia.com', 'sharklasers.com', 'tempinbox.com',
                        'mailinator.net', 'jetable.org', 'soodonims.com', 'spam4.me', 'my10minutemail.com',
                        '10minutemail.co.uk', '10minutemail.co.za', '10minutemail.net', 'temp-mail.com',
                        'cool.fr.nf', 'jetable.fr.nf', 'nospam.ze.tc', 'nomail.xl.cx', 'mega.zik.dj',
                        'speed.1s.fr', 'courriel.fr.nf', 'moncourrier.fr.nf', 'monemail.fr.nf',
                        'monmail.fr.nf', 'yopmail.biz.st', 'yopmail.fr.nf', 'yopmail.gq', 'yopmail.pp.ua',
                        'yopmail.xxi2.com', 'yopmail.zik.dj', 'fakeinbox.com', 'mailinator2.com',
                        'mailinater.com', 'guerrillamail.biz', '33mail.com', 'spamgourmet.com',
                        'throwawaymail.com', 'sendspamhere.com', 'givmail.com', 'incognitomail.org',
                        'spamex.com', 'guerrillamail.org', 'spamgourmet.net', 'e4ward.com', 'spambob.com',
                        'spambob.net', 'spambob.org', 'spamfree24.org', 'meltmail.com', 'mailinator.org',
                        'trbvm.com', 'inboxalias.com', 'bccto.me', 'discard.email', 'getairmail.com',
                        'emltmp.com', 'spambox.us', 'guerrillamailblock.com', 'guerrillamail.net',
                        'spamgourmet.org', 'soodonims.com', 'temp-mail.ru', 'temp-mail.de', 'temp-mail.in',
                        'jetable.org', 'spam4.me', 'tempmail.de'
                    ]);

                    $domain = substr(strrchr($value, "@"), 1); // Extract the domain from the email
                    if (in_array($domain, $disallowedDomains)) {
                        $fail('The ' . $attribute . ' must be a business email address.');
                    }

                    if (!checkdnsrr($domain, 'MX')){
                        $fail('The '.$domain.' must be real business domain');
                    }
                }
            ],
        ]);

        try {

            $checkSubscription = checkCompanySubscription($this->company->id);
            if (!$checkSubscription) {
                $this->dispatch('alert_pop', 'error', 'Please subscribe to a package to invite customers');
                return;
            }

            $checkEmail = User::where('email',$this->email)->first();
            $newMerchantCustomerInvite = MerchantCustomerInvite::where('email', $this->email)->first();
            if (!$newMerchantCustomerInvite) {
                $newMerchantCustomerInvite = new MerchantCustomerInvite();

            }

            $newMerchantCustomerInvite->company_id = $this->company->id;
            $newMerchantCustomerInvite->merchant_user_id = $this->user->id;
            $newMerchantCustomerInvite->email = $this->email;

            if (!$checkEmail) {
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
                $newMerchantCustomerInvite->save();
                $registerUrl = url('register') . '?token=' . $apiToken.'&ref_id='.encrypt($newMerchantCustomerInvite->id);
                Mail::to($this->email)->send(new CustomerOnboardingInvitationEmail($this->email, $registerUrl, false));
                $newMerchantCustomerInvite->email_body = view('mails.user.onboarding', ['registerUrl' => $registerUrl])->render();

            }else{
                Mail::to($this->email)->send(new MerchantExistCustomerInvites($this->user, $checkEmail));
                $newMerchantCustomerInvite->email_body = view('mails.user.merchantexistcustomerinvites', ['merchant' => $this->user,'customer'=>$checkEmail])->render();
                $newMerchantCustomerInvite->customer_user_id = $checkEmail->id;
                $newMerchantCustomerInvite->customer_company_id = $checkEmail->company()->id;

            }
            $newMerchantCustomerInvite->save();
            $this->is_added = true;

            try {
                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name,'invitee_email' => $this->email];

                $customerIoResponse = $this->trackEvent($this->user->id, 'invitation_sent', $attributesArray);

                $invites_sent_count = MerchantCustomerInvite::where('company_id',$this->company->id)->count();

                $attributesArray2 = ['invites_sent_count'=>$invites_sent_count];

                $updateCompany = $this->updateCompany($this->company->company_name,$attributesArray2);

            }catch(\Exception $e){
                Log::error('Error during tracking info in customer.io - '.$e->getMessage());
            }


            $this->dispatch('alert_pop', 'success', 'Customer has been invited successfully');
            $this->add = !$this->add;

        }catch (\Exception $exception){
            $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');

        }
    }

    public function render()
    {
//        $this->q = trim($this->q);
//        $data['customers'] = $this->company->customers()
//            ->when($this->q, function ($query) {
//                $query->where(function($subQuery) {
//                    $subQuery->where('first_name', 'like', "%{$this->q}%")
//                        ->orWhere('last_name', 'like', "%{$this->q}%")
//                        ->orWhere('email', 'like', "%{$this->q}%")
//                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
//                });
//            })
//            ->orderBy($this->sortBy, $this->sortDirection)
//            ->paginate($this->perPage);
//        $data['searchTerm'] = $this->q;

        $data = [
            'savedFilters' => SaveFilters::where('type', 'merchant_customers')->get()
        ];

        return view('livewire.merchant.customers.index', $data)->layout('layouts.app');
    }
}
