<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Traits\CustomerIo;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class CustomerIoWSync extends Command
{

    use CustomerIo;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:customer-io-w-sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to weekly sync our db with customer.io to ensure the data remains intact for customers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        User::chunk(20, function($users) {
            foreach ($users as $user) {
                $business = null;
                $role = null;
                try{
                    Log::info('customerio sync started for user - '.$user->id);
                    $company = $user->company()->company_name;
                    $user['company_name'] = $company;
                    if($company){
                        $business = $user->company();
                        $type = $user->type == 'merchant' ? 'seller' : 'buyer';
                        /* create or update existing company */
                        $createCompany = $this->createCompany($business,$type);
                        /* create or update existing user */
                        $createUserResponse = $this->createUser($user,null,$company);
                    }else{
                        $createUserResponse = $this->createUser($user);
                    }

                    $companyRole = $user->user_company($user->id);
                    if ($companyRole) {
                        $role = $companyRole->type;
                        /* associate user to a company */
                        $associateToCompany = $this->associateToCompany($user, $role, $business);
                    }
                    Log::info('customerio sync ended for user - '.$user->id);
                }catch(\Exception $exception){
                    Log::error('Error while syncing data for user '.$user->id.' getting exception '.$exception->getMessage());
                }
            }
        });
    }
}
