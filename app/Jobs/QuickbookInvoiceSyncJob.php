<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Traits\SlackNotification;
use Exception;
class QuickbookInvoiceSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels,SlackNotification;

    protected $companyId;
    protected $mID;

    protected $tries = 3; // Change this number to the desired maximum attempts
  // Delay between retries in seconds
    public $backoff = 60;
    public $timeout = 1800;

    /**
     * Create a new job instance.
     */
    public function __construct($companyId, $mID)
    {
        $this->companyId = $companyId;
        $this->mID = $mID;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        ini_set('max_execution_time', 1800);
        Log::info("Job started for Company ID: {$this->companyId}, mID: {$this->mID}");
         try {
            \Artisan::call('app:quickbook-invoice-sync', ['--company_id' => $this->companyId, '--mID' => $this->mID]);
            Log::info("QuickbookInvoiceSyncJob executed successfully for Company ID: {$this->companyId}, mID: {$this->mID}");
           
         }catch(\Exception $e){
             Log::error("QuickbookInvoiceSyncJob error for Company ID: {$this->companyId}, mID: {$this->mID}. Error: " . $e->getMessage());
            throw $e;
         }

        try {
            \Artisan::call('app:oatfi-invoice-history-submission', ['--company_id' => $this->companyId]);
            Log::info("OatfiInvoiceHistorySubmission executed successfully for Company ID : {$this->companyId}");
        }catch(\Exception $exception){
        
            Log::error("OatfiInvoiceHistorySubmission error for Company ID: {$this->companyId}. Error: " . $exception->getMessage());
            throw $exception; 
        }
      
        Log::info("Job completed for Company ID: {$this->companyId}, mID: {$this->mID}");
    }
}
