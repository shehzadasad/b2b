<?php

namespace App\Http\Controllers\CustomApi;


use App\Models\UnderWritingStatus;
use App\Models\User;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class IntegrationController extends BaseApiController
{
    use OatfiConnect;

    public function integrateOatfi(Request $request)
    {
        // Validate email
        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|max:255', // Assuming users table has an email column
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400); // Updated to 400 Bad Request for validation errors
        }

        $session = $this->getSessionToken($request);
        if ($session) {
            $id = $request->business_id;
            // Determine the user based on email or UUID
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();
            $address = $company->addressSingle;

            $oatfiConnect = UserOatfiConnect::where('company_id', $company->id)->first();

            if ($oatfiConnect && $oatfiConnect->oatfi_business_id !== null) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Business found',
                    'data' => [
                        'harvv_financing_business_id' => $oatfiConnect->oatfi_business_id,
                    ]
                ], 200); // Successfully retrieved Oatfi business ID
            } else {
                // Create third-party business
                $uuid = Str::uuid();
                $result = $this->createBusiness($uuid, $address, $company, $user);

                if (isset($result->statusCode) && $result->statusCode != 200) {
                    return response()->json([
                        'status' => 'error',
                        'message' => implode(', ', $result->message),
                    ], 502); // Bad Gateway for third-party API failure
                } else {
                    if (isset($result->businesses[0]->externalId)) {
                        if ($oatfiConnect) {
                            $oatfiConnect->oatfi_business_id = $result->businesses[0]->externalId;
                            $oatfiConnect->save();
                        } else {
                            $oatfiConnect = new UserOatfiConnect();
                            $oatfiConnect->company_id = $company->id;
                            $oatfiConnect->user_id = $user->id;
                            $oatfiConnect->oatfi_business_id = $result->businesses[0]->externalId;
                            $oatfiConnect->save();
                        }
                        return response()->json([
                            'status' => 'success',
                            'message' => 'Business found',
                            'data' => [
                                'oatfi_business_id' => $oatfiConnect->oatfi_business_id,
                            ]
                        ], 201); // Created: New business ID assigned
                    } else {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Business not created',
                        ], 500); // Internal Server Error: Failed to create business
                    }
                }
            }
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }
    }
    public function integratedOatfiDetail(Request $request)
    {
        // Validate email
        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|max:255', // Assuming users table has an email column
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400); // Updated to 400 Bad Request for validation errors
        }

        $session = $this->getSessionToken($request);
        if ($session) {
            // Determine the user based on email or UUID
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found'
                ], 404); // User not found
            }

            $company = $user->company();
            $oatfiConnect = UserOatfiConnect::where('company_id', $company->id)->first();

            if ($oatfiConnect && $oatfiConnect->oatfi_business_id !== null) {
                $detail = $this->fetchBusiness($oatfiConnect->oatfi_business_id);

                if (isset($detail->externalId)) {
                    $oatfiConnect->oatfi_business_json = json_encode($detail);
                    $oatfiConnect->save();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Business integrated information',
                        'data' => $detail
                    ], 200); // Successfully retrieved business information
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'There was an issue fetching the business detail',
                    ], 502); // Bad Gateway for external service failure
                }
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not created yet. Please integrate first to get business ID',
                ], 409); // Conflict: Business not integrated yet
            }
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }
    }

    public function uwBusiness(Request $request)
    {
        // Validate email
        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|max:255', // Assuming users table has an email column
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400); // Updated to 400 Bad Request for validation errors
        }

        $session = $this->getSessionToken($request);
        if ($session) {
            // Determine the user based on email or UUID
            $id = $request->business_id;
            $user = $id === null ? User::where('email', $request->email)->first() : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                    'data' => $request->email
                ], 404); // User not found
            }

            $company = $user->company();
            $oatfiConnect = UserOatfiConnect::where('company_id', $company->id)->first();
            if ($oatfiConnect && $oatfiConnect->oatfi_business_id !== null) {

                $uw = UnderWritingStatus::where('company_id', $company->id)->first();
                if ($uw) {
                    $resfrsh = $request->refresh;
                    if ($resfrsh==1){
                        $result = $this->checkUnderwritingStatus($oatfiConnect->oatfi_business_id);
                    }else{
                        $result = $this->checkUnderwritingStatus($oatfiConnect->oatfi_business_id,true);
                    }

                    if (isset($result->status)) {
                        $uw->creditLimit_cents = @$result->creditLimit;
                        $uw->status = @$result->status;
                        $uw->save();
                        return response()->json([
                            'status' => 'success',
                            'message' => 'Underwriting status fetched',
                            'data' => $result
                        ], 200); // Successfully retrieved business information
                    }else{
                        return response()->json([
                            'status' => 'error',
                            'message' => 'There was an issue fetching the business detail',
                        ], 502); // Bad Gateway for external service failure
                    }
                } else {
                    $result = $this->checkUnderwritingStatus($oatfiConnect->oatfi_business_id);
                    if (isset($result->status)) {
                        $oatfi_underwriting = new \App\Models\UnderWritingStatus();
                        $oatfi_underwriting->user_id = $user->id;
                        $oatfi_underwriting->company_id = $company->id;
                        $oatfi_underwriting->creditLimit_cents = @$result->creditLimit;
                        $oatfi_underwriting->status = @$result->status;
                        $oatfi_underwriting->save();

                        return response()->json([
                            'status' => 'success',
                            'message' => 'Underwriting status fetched',
                            'data' => $result
                        ], 200); // Successfully retrieved business information

                    }else{
                        return response()->json([
                            'status' => 'error',
                            'message' => 'There was an issue fetching the business detail',
                        ], 502); // Bad Gateway for external service failure
                    }
                }
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not created yet. Please integrate first to get business ID',
                ], 409); // Conflict: Business not integrated yet
            }

        }else{
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }
    }

}
