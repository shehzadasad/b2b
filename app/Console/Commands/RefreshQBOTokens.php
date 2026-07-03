<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserQuickbookConnect;
use App\Traits\QuickbookConnect;
use Illuminate\Support\Facades\Log;

class RefreshQBOTokens extends Command
{

    use QuickbookConnect;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:refresh-qbo-tokens';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to refresh qbo tokens for all';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        UserQuickbookConnect::where('company_id','<>',null)
                   ->where('deleted_at',null)
                   ->chunk(100, function ($quickbookConnects) {
                        foreach ($quickbookConnects as $quickbookConnect) {
                            $dataServiceObj = $this->quickbookConfiguration($quickbookConnect, true);
                            $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                            try {
                                $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();
            
                                $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                                $quickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                                $quickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                                $quickbookConnect->save();

                                Log::info("Processed Quickbook Connect ID: " . $quickbookConnect->id);
                        
                            } catch (\Exception $e) {
                                $errorMessage = $e->getMessage();
                                Log::error('Error updating tokens for Quickbook Connect ID: '.$quickbookConnect->id.' having exception - '.$errorMessage.' on line '.$e->getLine());
                            }
                        }
                    });
    }
}
