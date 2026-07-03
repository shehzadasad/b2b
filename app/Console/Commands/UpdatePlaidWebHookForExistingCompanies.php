<?php

namespace App\Console\Commands;

use App\Models\OatfiInvoiceLoanDetail;
use App\Models\UserPlaidConnect;
use App\Traits\PlaidConnect;
use Illuminate\Console\Command;

class UpdatePlaidWebHookForExistingCompanies extends Command
{
    use PlaidConnect;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-plaid-web-hook-for-existing-companies';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command will update the plaid webhook for existing companies';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        UserPlaidConnect::chunk(10, function ($plaidConnects) {
            foreach ($plaidConnects as $plaidConnect) {
               $this->updateWebhookUrlPlaid($plaidConnect->access_token);
            }
        });
    }
}
