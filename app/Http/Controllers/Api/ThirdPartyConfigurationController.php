<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OnboardingProcess;
use Illuminate\Http\Request;
use App\Traits\PlaidConnect;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ThirdPartyConfigurationController extends Controller
{
    use PlaidConnect;
    public function plaidGenerateLinkToken($uuid)
    {
        try {
            $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
            if (!$onboarding) {
                return response()->json(['status' => false, 'message' => "Invalid request"], 200);
            }

            $unique_id = \Illuminate\Support\Str::uuid();

            $linkToken = $this->generatePlaidLinkToken($onboarding, $unique_id);

            if (isset($linkToken->link_token)) {

                $json = json_decode($onboarding->jsonData,true);
                $json['plaid_config']['link_token'] = $linkToken->link_token;
                $json['plaid_config']['unique_id'] = $unique_id;

                $onboarding->jsonData = json_encode($json);
                $onboarding->save();

                $data['data']['link_token'] = $linkToken->link_token;
                $data['data']['unique_id'] = $unique_id;
                $data['status'] = true;
                $data['message'] = "Link token generated successfully";


                return response()->json($data,200);


            } else {
                if (is_string($linkToken)) {
                    return response()->json(['status' => false, 'message' => $linkToken], 200);
                } else {
                    Log::info(json_encode($linkToken));
                    return response()->json(['status' => false, 'message' =>"There was some error while processing request"], 200);
                }
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }

    public function plaidGetAccessToken(Request $request,$uuid)
    {

        //validate request
        $validator = Validator::make($request->all(), [
            'public_token' => 'required'
        ]);

        try {
            $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
            if (!$onboarding) {
                return response()->json(['status' => false, 'message' => "Invalid request"], 200);
            }

            $json = json_decode($onboarding->jsonData,true);

            $accessToken = $this->exchangePublicTokenForAccessToken($request->public_token);

            if (isset($accessToken->access_token)) {
                $json['plaid_config']['access_token'] = $accessToken->access_token;
                $json['plaid_config']['public_token'] = $request->public_token;


                $json['plaid_config']['item_id'] = $accessToken->item_id;
                $json['plaid_config']['request_id'] = $accessToken->request_id;


                $onboarding->jsonData = json_encode($json);
                $onboarding->save();

                $data['data']['access_token'] = $accessToken->access_token;
                $data['status'] = true;
                $data['message'] = "Access token generated successfully";

                return response()->json($data,200);
            } else {
                if (is_string($accessToken)) {
                    return response()->json(['status' => false, 'message' => $accessToken], 200);
                } else {
                    Log::info(json_encode($accessToken));
                    return response()->json(['status' => false, 'message' =>"There was some error while processing request"], 200);
                }
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }
}
