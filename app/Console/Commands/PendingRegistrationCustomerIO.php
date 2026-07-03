<?php

namespace App\Console\Commands;

use App\Models\OnboardingProcess;
use App\Models\User;
use App\Traits\CustomerIo;
use Illuminate\Console\Command;

class PendingRegistrationCustomerIO extends Command
{
    use CustomerIo;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:pending-registration-customer-i-o';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send unregistered customers to Customer.io for follow up.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // write code for OnboardingProcess model where created date is 1 days ago and email is not null using chunk in laravel
        OnboardingProcess::where('created_at', '<=', now()->subDay())
            ->where('is_customer_io_add', 0)
            ->whereNotNull('email')
            ->chunk(100, function ($onboardingProcesses) {
                foreach ($onboardingProcesses as $onboardingProcess) {
//                    if ($onboardingProcess->id==44) {
                        $checkCustomer = User::where('email', $onboardingProcess->email)->first();
                        if (!$checkCustomer) {
                            $result = $this->createUserPendingOnboarding($onboardingProcess);

                            $onboardingProcess->is_customer_io_add = 1;
                            $onboardingProcess->save();
                            echo "44 user has been added to the CIO";

                        }
//                    }
                }
            });
    }
}
