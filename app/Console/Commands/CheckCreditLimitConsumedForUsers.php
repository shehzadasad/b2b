<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OatfiInvoiceLoanDetail;
use App\Models\UserOatfiConnect;
use App\Models\UnderWritingStatus;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class CheckCreditLimitConsumedForUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-credit-limit-consumed-for-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to to pass customerio event in case consumed credit limit is reached 50%,75%,80%,90%,100%';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        OatfiInvoiceLoanDetail::whereIn('status', ['ACTIVE', 'DELINQUENT'])
            ->latest('created_at')
            ->distinct('businessExternalId')
            ->chunk(100, function ($records) {
                foreach ($records as $record) {
                    $oatfi_connect = UserOatfiConnect::where('oatfi_business_id',$record->businessExternalId)->first();
                    $underwriting_status = UnderWritingStatus::where('company_id',$oatfi_connect->company_id)->where('user_id',$oatfi_connect->user_id)->where('status','APPROVED')->first();
                    
                    $creditLimitInDollars = (float)centsToDollars($underwriting_status->creditLimit_cents, false);
                    $availableCreditInDollars = (float)$record->availableCredit;

                    $result = ($creditLimitInDollars - $availableCreditInDollars) / $creditLimitInDollars;
                    $percentage_limit_consumed = $result * 100;

                    if($percentage_limit_consumed >= 50.0){
                        /* hit customerio if limit consumed is equivalent to 50% or more */
                        try{
                            $user = User::findOrFail($oatfi_connect->user_id);
                            $user_emails = $user->company->users->filter()->pluck('email');
                            $attributesArray = ['user_id' => $oatfi_connect->user_id,'email' => $user->email,'company_name' => $user->company->company_name,'percentage_underwriting_consumed' => $percentage_limit_consumed,'total_credit_limit' => $creditLimitInDollars, 'remaining_credit_limit' => $record->availableCredit,'user_emails' => $user_emails];
    
                            $customerIoResponse = $this->trackEvent($oatfi_connect->user_id, 'underwriting_consumed', $attributesArray);

                        }catch(\Exception $e){
                            Log::error('Error while recording customerio event - underwriting_consumed having exception - '.$e->getMessage());
                        }
                    }
                }
            });


    }
}
