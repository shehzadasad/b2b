<?php

namespace App\Console\Commands;

use App\Models\QBDatabaseModels\QuickbookInvoice;
use Illuminate\Console\Command;
use App\Models\UserQuickbookConnect;
use Illuminate\Support\Facades\Log;
use App\Traits\QuickbookConnect;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class QBSync extends Command
{

    use QuickbookConnect;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:qb-sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to maintain qb sync for invoices';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //$qb_connects = UserQuickbookConnect::where('company_id','<>',null)->get();

        //$qb_connects = UserQuickbookConnect::where('company_id',167)->get();
        $qb_connects = UserQuickbookConnect::where('company_id','<>',null)->chunk(100, function ($qb_connects) {
            foreach ($qb_connects as $qb_connect) {
                $this->syncInvoices($qb_connect);
            }
        });
    }

    private function syncInvoices(UserQuickbookConnect $qb_connect)
    {
        $lastSyncTime = $qb_connect->last_sync ?? Carbon::now()->subYears(5);

        try {
            $invoices = $this->getInvoices($qb_connect, $lastSyncTime);

            if($invoices){
                foreach ($invoices as $invoiceData) {
                    $this->processInvoice($qb_connect, $invoiceData);

                }
            }
        } catch (\Exception $e) {
            Log::error("Error syncing invoices for qb_connect {$qb_connect->id}: " . $e->getMessage());
        }

        $qb_connect->last_sync = Carbon::now();
        $qb_connect->save();
    }

    private function getInvoices($qb_connect, $lastSyncTime){
        $response = $this->quickbookInitialization($qb_connect->company_id,$qb_connect->mID);
        $dataServiceObj = null;
        $quickbook_connect_obj = null;
        if($response){
            $dataServiceObj = $response[1];
            $quickbook_connect_obj = $response[0];
        }else{
            Log::error('Error during quickbook initialization having qbconnectid - '.$qb_connect->id);
            return null;
        }

        if($dataServiceObj) {
            $allInvoices = [];
            $startPosition = 1;
            $maxResults = 50; // We'll fetch 100 at a time to be efficient

            do {
                if (!$this->allowApiRequest($qb_connect->mID)) {
                    sleep(1); // Wait for a second if rate limit is reached
                    continue;
                }

                $query = "SELECT * FROM Invoice WHERE MetaData.LastUpdatedTime >= '{$lastSyncTime->toIso8601String()}' ORDERBY MetaData.LastUpdatedTime STARTPOSITION $startPosition MAXRESULTS $maxResults";

                $batch = $dataServiceObj->Query($query);
                $allInvoices = array_merge($allInvoices, $batch);
                $startPosition += count($batch);

                if ($this->getRemainingRequests($qb_connect->mID) > 100) {
                    $maxResults = min($maxResults * 2, 100); // Increase batch size, but cap at 100
                } else {
                    $maxResults = max($maxResults / 2, 10); // Decrease batch size, but not below 10
                }

            } while (count($batch) == $maxResults);

            return $allInvoices;
        }
    }

    private function processInvoice($qb_connect,$invoiceData){
        $response = $this->addQuickbookInvoiceToQBODatabase($qb_connect->company_id, $qb_connect->user_id, $invoiceData);
        
        Log::info('200 ok invoice created in QB database having quickbook id - '.$invoiceData->Id.' having association with userId - '.$qb_connect->user_id);
    }

    public function allowApiRequest($realmId)
    {
        $key = "api_requests:{$realmId}:" . Carbon::now()->format('Y-m-d-H-i');
        $count = Session::get($key, 0) + 1;
        Session::put($key, $count);
        
        // Set session expiration
        if ($count === 1) {
            Session::put($key . '_expires', Carbon::now()->addMinute());
        }
        
        // Check if session has expired
        if (Carbon::now()->gt(Session::get($key . '_expires'))) {
            Session::forget($key);
            Session::forget($key . '_expires');
            $count = 1;
            Session::put($key, $count);
            Session::put($key . '_expires', Carbon::now()->addMinute());
        }
        
        return $count <= 500;
    }

    public function getRemainingRequests($realmId)
    {
        $key = "api_requests:{$realmId}:" . Carbon::now()->format('Y-m-d-H-i');
        $count = Session::get($key, 0);
        return 500 - $count;
    }
}
