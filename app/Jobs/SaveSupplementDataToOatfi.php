<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use Illuminate\Support\Facades\Log;


class SaveSupplementDataToOatfi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, OatfiConnect;

    protected $userId;
    /**
     * Create a new job instance.
     */
    public function __construct($userId)
    {
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('SaveSupplementDataToOatfi Job started');
        $invoices = [];
        $isExist = UserOatfiConnect::where('user_id',$this->userId)->first();
        if($isExist){
            Log::info('UserOatfiConnect obj found');
            $invoices = QuickbookInvoice::where('user_id',$this->userId)->get()->toArray();

            if (sizeof($invoices) != 0) {
                $decodedInvoices = [];

                foreach ($invoices as $invoice) {
                    Log::info('Processing Invoice: '.$invoice['doc_number']);
                    // Decode the JSON data
                    $decodedData = json_decode($invoice['json_data']);

                    // Check if decoding was successful
                    if ($decodedData !== null) {
                        // Save the decoded data in an object within an array
                        $decodedInvoices[] = $decodedData;
                    } else {
                        // Handle decoding error, if needed
                        // You can log an error, throw an exception, or take other appropriate action
                    }
                }
                Log::info('Invoices: '.json_encode($decodedInvoices[0]));
                try{
                    $response = $this->passSupplementalData($isExist['oatfi_business_id'],$decodedInvoices);
                    dd($response);
                }catch(\Exception $e){
                    Log::error('ERROR: '.$e->getMessage());
                }
            }
        }

        Log::info('SaveSupplementDataToOatfi Job completed');
    }
}
