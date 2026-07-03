<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendVerificationEmail;
use App\Models\OnboardingProcess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;


class SignupController extends Controller
{

    public function emailPasswordSignup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|max:18',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
        }

        try {
            $existing = OnboardingProcess::where('email', $request->email)->orderby('id')->first();
            if (!$existing) {
                $new = new OnboardingProcess();
            } else {
                $new = $existing;
            }
            $new->email = $request->email;
            $new->password = Hash::make($request->password);

            $json = array(
                'account_info' => array(
                    'email' => $request->email,
                    'password' => $request->password
                ),
            );

            $code = generateRandomCodeNumeric();

            $json['email_verification_code'] = $code;
            $json['current_step'] = 'STEP_1';
            $new->jsonData = json_encode($json);


            $ip_info = getIpinfo($request->ip());
            if (count($ip_info) > 0) {
                $new->ip_json_data = json_encode($ip_info);
            }

            $new->save();

            SendVerificationEmail::dispatch($new);

            $data = json_decode($new->jsonData, true);


            $result['data'] = $data;
            $result['uuid'] = $new->uuid;
            $result['status'] = true;
            $result['data']['email_send_at'] = Carbon::now()->timestamp;
            $result['data']['number_email_sends'] = 1;
            $result['message'] = 'Record saved successfully';
            return response()->json($result, 200);
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }


    public function resendVerificationEmail($uuid)
    {
        try {
            $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
            if (!$onboarding) {
                return response()->json(['status' => false, 'message' => "Invalid request"], 200);
            }


            if ($onboarding->number_email_sends < 6 || \Illuminate\Support\Carbon::now() > \Illuminate\Support\Carbon::parse($onboarding->email_send_at)->addHour()) {
                $code = generateRandomCodeNumeric();
                if (Carbon::now() > \Illuminate\Support\Carbon::parse($onboarding->email_send_at)->addHour() || $onboarding->email_send_at == null) {
                    $onboarding->number_email_sends = 0;
                }

                $new_json = json_decode($onboarding->jsonData);
                $onboarding->email_send_at = Carbon::now();
                $new_json->email_verification_code = $code;
                $onboarding->jsonData = json_encode($new_json);
                $onboarding->save();
                try {
                    SendVerificationEmail::dispatch($onboarding);

                } catch (\Exception $e) {
                    Log::info($e->getMessage());
                    return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
                }
            } else {
                return response()->json(['status' => false, 'message' => "You have reached the maximum limit of email sends.try again after an hour"], 200);
            }

            $data['data'] = json_decode($onboarding->jsonData, true);
            $data['data']['email_send_at'] = Carbon::now()->timestamp;
            $data['data']['number_email_sends'] = $onboarding->number_email_sends;
            $data['uuid'] = $onboarding->uuid;

            $data['status'] = true;
            $data['message'] = 'Email resent successfully';
            return response()->json($data, 200);


        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }

    public function changeEmail($uuid)
    {
        try {
            $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
            if (!$onboarding) {
                return response()->json(['status' => false, 'message' => "Invalid request"], 200);
            }

            $validator = Validator::make(request()->all(), [
                'email' => 'required|email|unique:users',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
            }

            $code = generateRandomCodeNumeric();

            $new_json = json_decode($onboarding->jsonData);
            $onboarding->email_send_at = Carbon::now();
            $new_json->email_verification_code = $code;
            $new_json->account_info->email = request()->email;
            $onboarding->jsonData = json_encode($new_json);
            $onboarding->email = request()->email;
            $onboarding->number_email_sends = 0;
            $onboarding->save();


            try {
                SendVerificationEmail::dispatch($onboarding);

            } catch (\Exception $e) {
                Log::info($e->getMessage());
                return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
            }


            $data['data'] = json_decode($onboarding->jsonData, true);
            $data['data']['email_send_at'] = Carbon::now()->timestamp;
            $data['data']['number_email_sends'] = $onboarding->number_email_sends;
            $data['uuid'] = $onboarding->uuid;

            $data['status'] = true;
            $data['message'] = 'Email changed successfully';
            return response()->json($data, 200);


        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }

    }

    public function verifyOtp($uuid)
    {

        $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
        if (!$onboarding) {
            return response()->json(['status' => false, 'message' => "Invalid request"], 200);
        }

        $validator = Validator::make(request()->all(), [
            'otp' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
        }
        try {
            $json = json_decode($onboarding->jsonData);
            if ($json->email_verification_code == request()->otp) {
                $json->current_step = 'STEP_2';
                $onboarding->is_email_verified = 1;
                $onboarding->jsonData = json_encode($json);
                $onboarding->save();
                return response()->json(['status' => true, 'message' => "OTP verified successfully"], 200);
            } else {
                return response()->json(['status' => false, 'message' => "Invalid OTP"], 200);
            }

        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }

    public function getOnboardingData($uuid)
    {
        try {
            $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
            if (!$onboarding) {
                return response()->json(['status' => false, 'message' => "Invalid request"], 200);
            }

            $data['data'] = json_decode($onboarding->jsonData, true);

            $data['data']['email_send_at'] = Carbon::parse($onboarding->email_send_at)->timestamp;
            $data['data']['number_email_sends'] = $onboarding->number_email_sends;
            $data['data']['is_email_verified'] = $onboarding->is_email_verified;
            $data['uuid'] = $onboarding->uuid;
            $data['status'] = true;
            $data['message'] = 'Data fetched successfully';
            return response()->json($data, 200);
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }


    public function fileOrImagesUpload(Request $request,$uuid)
    {

        $validator = Validator::make($request->all(), [
            'type' => 'required|string',
            'file' => 'required|file',
        ]);


        $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
        if (!$onboarding) {
            return response()->json(['status' => false, 'message' => "Invalid request"], 200);
        }


        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
        }

        if (!in_array($request->type, ['bank_statement', 'balance_sheet','profit_loss'])) {
            return response()->json(['status' => false, 'message' => "Invalid type"], 200);
        }

        if ($request->type=="bank_statement") {
            $validator = Validator::make($request->all(), [
                'type' => 'required|string',
                'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
            }
        }

        if ($request->type=="balance_sheet") {
            $validator = Validator::make($request->all(), [
                'type' => 'required|string',
                'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
            }
        }

        if ($request->type=="profit_loss") {
            $validator = Validator::make($request->all(), [
                'type' => 'required|string',
                'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
            }
        }


        try {

            $onbbordingjson = json_decode($onboarding->jsonData,true);
            if (!isset($onbbordingjson['docs'])) {
                $onbbordingjson['docs'] = [];
            }



            $file = $request->file('file');
            $file_name = Str::uuid() . '_' .time(). '.' . $file->getClientOriginalExtension();

            $filePath = "onboarding_process/".$file_name;

           Storage::disk('azure')->put($filePath, file_get_contents($file));

            $globUrl = Storage::disk('azure')->url($filePath);
            if (file_get_contents($globUrl)) {

                if (isset($onbbordingjson['docs'][$request->type]) && !empty($onbbordingjson['docs'][$request->type])) {
                    $fileUrl = $onbbordingjson['docs'][$request->type];
                    $filePath = parse_url($fileUrl, PHP_URL_PATH);
                    $relativePath = preg_replace('/^\/harvvdocs\//', '', $filePath);

                    try {
                        if (Storage::disk('azure')->exists($relativePath)) {
                            Storage::disk('azure')->delete($relativePath);
                        }
                    }catch (\Exception $e) {
                        Log::info($e->getMessage());
                    }
                }



                $onbbordingjson['docs'][$request->type] = $globUrl;
                $onboarding->jsonData = json_encode($onbbordingjson);
                $onboarding->save();
                $data['data'] = json_decode($onboarding->jsonData, true);

                $data['data']['email_send_at'] = Carbon::parse($onboarding->email_send_at)->timestamp;
                $data['data']['number_email_sends'] = $onboarding->number_email_sends;
                $data['data']['is_email_verified'] = $onboarding->is_email_verified;
                $data['uuid'] = $onboarding->uuid;
                $data['status'] = true;
                $data['message'] = 'File uploaded successfully';
                return response()->json($data, 200);

            } else {
                return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());

            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
//            return response()->json(['status' => false, 'message' =>  $e->getMessage()], 200);
        }
    }

    public function saveSelectedService(Request $request,$uuid)
    {
        $validator = Validator::make($request->all(), [
            'service_ids' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 200);
        }

        try {
            $onboarding = OnboardingProcess::where('uuid', $uuid)->first();
            if (!$onboarding) {
                return response()->json(['status' => false, 'message' => "Invalid request"], 200);
            }

            $json = json_decode($onboarding->jsonData);
            $json->service_ids = $request->service_ids;
            $json->current_step = 'STEP_3';
            $onboarding->jsonData = json_encode($json);
            $onboarding->save();
            return response()->json(['status' => true, 'message' => "Service saved successfully"], 200);
        } catch (\Exception $e) {
            //Log::info($e->getMessage());
            return response()->json(['status' => false, 'message' => "There was some error while processing request"], 200);
        }
    }

}
