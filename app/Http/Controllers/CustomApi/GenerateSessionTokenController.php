<?php

namespace App\Http\Controllers\CustomApi;

use App\Models\ApiTokenSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GenerateSessionTokenController extends BaseApiController
{

    public function generateToken(Request $request){
        $token = $this->getToken($request);
        $ip = $request->ip();
        if($token){

            $use_till_hours = $request->use_till_hours;
            if (is_numeric($use_till_hours) && $use_till_hours > 0) {
                $expires_at = Carbon::now()->addHours($use_till_hours);
            }else{
                $expires_at = Carbon::now()->addDays(1);
            }
            $token->allowed_modules = json_decode($token->allowed_modules, true);

            $checkExistin = ApiTokenSession::where('api_token_id', $token->id)->where('ip_address', $ip)->first();
            if ($checkExistin && Carbon::parse($checkExistin->expires_at) > Carbon::now()) {
                $checkExistin->expires_at = $expires_at;
                $checkExistin->save();
            }else{
                $checkExistin = new ApiTokenSession();
                $checkExistin->api_token_id = $token->id;
                $checkExistin->ip_address = $ip;
                $checkExistin->company_id = $token->company_id;
                $checkExistin->user_agent = $request->header('User-Agent');
                $checkExistin->token = Str::uuid().'-'.$token->company_id;
                $checkExistin->expires_at = $expires_at;
                $checkExistin->save();
            }

            $data = [
                'session_token' => $checkExistin->token,
                'expires_at' => Carbon::parse($checkExistin->expires_at)->toDateTimeString(),
                'allowed_modules' => $token->allowed_modules,
            ];
            return response()->json([
                'status' => 'success',
                'message' => 'Refresh token generated successfully',
                'data' =>$data,
            ]);

        }else{
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide valid token'
            ]);
        }
    }


}
