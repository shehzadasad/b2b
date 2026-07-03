<?php

namespace App\Http\Controllers\CustomApi;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\UserResource;
use App\Models\BusinessType;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\MerchantCustomer;
use App\Models\OnboardingProcess;
use App\Models\User;
use App\Models\UserAddress;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CustomersController extends BaseApiController
{

    public function onboarding(Request $request, $id=null): \Illuminate\Http\JsonResponse
    {

        $busimessType = BusinessType::pluck('name')->toArray();
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255', // Assuming users table has an email column
            'password' => 'required|string|min:8|max:18', // Add more password rules if needed
            'business.name' => 'nullable|string|max:255',
            'business.type' => 'nullable|string|in:' . implode(',', $busimessType), // Add allowed business types
            'business.start_month' => 'nullable|integer|between:1,12',
            'business.start_year' => 'nullable|integer|digits:4|before_or_equal:' . date('Y'), // Ensure it’s a valid year
            'business.tax_id' => 'nullable|integer|digits_between:9,10', // Adjust according to your tax ID format
            'business.annual_revenue' => 'nullable|numeric|min:0',
            'business.avg_monthly_spend' => 'nullable|numeric|min:0',
            'address.address' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:255',
            'address.zip' => 'nullable|string|max:255',
            'address.country' => 'nullable|string|max:2',
        ], [
            'business.type.in' => 'Invalid business type',
            'business.start_year.before_or_equal' => 'Invalid start year',
            'business.tax_id.digits_between' => 'Invalid tax ID',
            'address.country.max' => 'Invalid country code',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }
        $session = $this->getSessionToken($request);
        if ($session) {
            // Create a new user
            $onboarding = new OnboardingProcess();
            if ($request->onboarding_id){
                if (empty(trim($request->onboarding_id))){
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Please provide valid onboarding id'
                    ],422);
                }else{
                    $onboarding = OnboardingProcess::where('uuid',$request->onboarding_id)->first();
                    if (!$onboarding) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Onboarding id not found'
                        ], 422);
                    }
                }
            }else{
                $onboarding = OnboardingProcess::where('email',$request->email)
                    ->where('api_token_session_id',$session->id)
                    ->first();
                if (!$onboarding){
                    $onboarding = new OnboardingProcess();
                }
            }
            $onboarding->email = $request->email;
            $onboarding->password = Hash::make($request->password);
            $onboarding->jsonData = json_encode(
                array(
                    'account_type' => 'customer',
                    'register_url' => $request->ip(),
                    'profile_info'=> array(
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'email' => $request->email,
                        'password' => $request->password,
                    ),
                    'business_info'=>array(
                        'company_name' => $request->business['name']??'',
                        'business_type' => $request->business['type']??'',
                        'start_month' => $request->business['start_month']??'',
                        'start_year' => $request->business['start_year']??'',
                        'tax_id' => $request->business['tax_id']??'',
                        'annual_revenue' => $request->business['annual_revenue']??'',
                        'avg_monthly_spend' => $request->business['avg_monthly_spend']??'',
                    ),
                    'address_info'=>array(
                        'address' => $request->address['address']??'',
                        'city' => $request->address['city']??'',
                        'state' => $request->address['state']??'',
                        'zip' => $request->address['zip']??'',
                        'country' => $request->address['country']??'',
                    )

                )
            );
            $onboarding->api_token_session_id = $session->id;
            $onboarding->merchant_company_id = $session->company_id;
            $onboarding->save();

            $json = json_decode($onboarding->jsonData, true);
            $json['onboarding_id'] = $onboarding->uuid;
            return response()->json([
                'status' => 'success',
                'message' => 'Onboarding data created successfully',
                'data' => $json
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide valid token'
            ]);
        }

    }
    public function onboardingComplete(Request $request, $id): \Illuminate\Http\JsonResponse
    {

        $busimessType = BusinessType::pluck('name')->toArray();
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255', // Assuming users table has an email column
            'password' => 'required|string|min:8|max:18', // Add more password rules if needed
            'business.name' => 'required|string|max:255',
            'business.type' => 'required|string|in:' . implode(',', $busimessType), // Add allowed business types
            'business.start_month' => 'required|integer|between:1,12',
            'business.start_year' => 'required|integer|digits:4|before_or_equal:' . date('Y'), // Ensure it’s a valid year
            'business.tax_id' => 'required|integer|digits_between:9,10', // Adjust according to your tax ID format
            'business.annual_revenue' => 'required|numeric|min:1',
            'business.avg_monthly_spend' => 'required|numeric|min:1',
            'address.address' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:255',
            'address.zip' => 'nullable|string|max:255',
            'address.country' => 'nullable|string|max:2',
        ], [
            'business.type.in' => 'Invalid business type',
            'business.start_year.before_or_equal' => 'Invalid start year',
            'business.tax_id.digits_between' => 'Invalid tax ID',
            'address.country.max' => 'Invalid country code',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }
        $session = $this->getSessionToken($request);
        if ($session) {
            // Create a new user

            $onboarding = OnboardingProcess::where('uuid',$id)->first();
            if (!$onboarding) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Onboarding id not found'
                ], 422);
            }


            $onboarding->email = $request->email;
            $onboarding->password = Hash::make($request->password);
            $onboarding->jsonData = json_encode(
                array(
                    'account_type' => 'customer',
                    'register_url' => $request->ip(),
                    'profile_info'=> array(
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'email' => $request->email,
                        'password' => Hash::make($request->password),
                    ),
                    'business_info'=>array(
                        'company_name' => $request->business['name']??'',
                        'business_type' => $request->business['type']??'',
                        'start_month' => $request->business['start_month']??'',
                        'start_year' => $request->business['start_year']??'',
                        'tax_id' => $request->business['tax_id']??'',
                        'annual_revenue' => $request->business['annual_revenue']??'',
                        'avg_monthly_spend' => $request->business['avg_monthly_spend']??'',
                    ),
                    'address_info'=>array(
                        'address' => $request->address['address']??'',
                        'city' => $request->address['city']??'',
                        'state' => $request->address['state']??'',
                        'zip' => $request->address['zip']??'',
                        'country' => $request->address['country']??'',
                    )

                )
            );
            $onboarding->api_token_session_id = $session->id;
            $onboarding->merchant_company_id = $session->company_id;
            $onboarding->save();


            //create Users

            DB::beginTransaction();
            try {
                $json = json_decode($onboarding->jsonData);

                $user = new User();
                $user->first_name = $json->profile_info->first_name;
                $user->last_name = $json->profile_info->last_name;
                $user->email = $json->profile_info->email;
                $user->password = $json->profile_info->password;
                $user->email_verified_at = Carbon::now();
                $user->type = 'customer';
                $user->login_type = 'customer';
                $user->is_dummy = 0;
                $user->save();

                //user company
                $company = new Company();
                $company->company_name = $json->business_info->company_name;
                $company->industry_type = $json->business_info->business_type;
                $company->start_month = $json->business_info->start_month;
                $company->start_year = $json->business_info->start_year;
                $company->tax_id = $json->business_info->tax_id;
                $company->annual_revenue = $json->business_info->annual_revenue;
                $company->avg_monthly_spend = $json->business_info->avg_monthly_spend;
                $company->save();

                //company and customer relation
                $companyUser = new CompanyUser();
                $companyUser->company_id = $company->id;
                $companyUser->user_id = $user->id;
                $company->type = 'owner';
                $companyUser->save();

                //merchant company and customer relation
                $merchantCustomer = new MerchantCustomer();
                $merchantCustomer->company_id = $session->company_id;
                $merchantCustomer->customer_user_id = $user->id;

                $merchantCustomer->customer_company_id = $company->id;
                $merchantCompanyOwner = CompanyUser::where('company_id', $session->company_id)->where('type', 'owner')->first();
                if ($merchantCompanyOwner) {
                    $merchantCustomer->merchant_user_id = $merchantCompanyOwner->user_id;
                }
                $merchantCustomer->save();

                $address = new UserAddress();
                $address->company_id = $company->id;
                $address->user_id = $user->id;
                $address->short_address = $json->address_info->address;
                $address->address = $json->address_info->address;
                $address->city = $json->address_info->city;
                $address->state = $json->address_info->state;
                $address->zip = $json->address_info->zip;
                $address->country = $json->address_info->country;
                $address->save();

                DB::commit();
                return response()->json([
                    'status' => 'success',
                    'message' => 'Business created successfully.User business id to be used for further process',
                    'data' => array(
                        'business_id'=>$user->uuid,
                        'user' => array(
                            'first_name' => $user->first_name,
                            'last_name' => $user->last_name,
                            'email' => $user->email,
                        ),
                        'company' => $company,
                        'address' => $address
                    )
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Something went wrong',
                    'error' => $e->getMessage()
                ], 500);
            }




        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide valid token'
            ]);
        }

    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255', // Assuming users table has an email column
            'password' => 'required|string|min:8|max:18', // Add more password rules if needed
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $session = $this->getSessionToken($request);
        if ($session) {
            //check email and password from users table

            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not found'
                ], 404);
            }
            if (!Hash::check($request->password, $user->password)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid password'
                ], 401);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => array(
                    'business_id' => $user->uuid
                )]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide valid token'
            ]);
        }

    }

    public function getCustomerDetail(Request $request, $id=null)
    {
        //validate email

        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|max:255', // Assuming users table has an email column
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $session = $this->getSessionToken($request);
        if ($session) {
            if ($id == null) {
                $user = User::where('email', $request->email)->first();
            }else{
                $user = User::where('uuid', $id)->first();
            }
            if (!isset($user) || !$user){
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not found'
                ], 404);
            }


            $company = $user->company();
            $address = $company->addressSingle;
            return response()->json([
                'status' => 'success',
                'message' => 'User found',
                'data' => array(
                    'user' => new UserResource($user),
                    'company' => new CompanyResource($company),
                    'address' => new AddressResource($address)
                )
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide valid token'
            ]);
        }
    }

    public function getCustomerList(Request $request)
    {
        $session = $this->getSessionToken($request);

        if (!$session) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ]);
        }

        $users = MerchantCustomer::where('company_id', $session->company_id)
            ->paginate(20);
        $data= $users->map(function ($user) {
            return [
                'id'=>$user->id,
                'user' => new UserResource($user->customer),
                'company' => new CompanyResource($user->customer->company()),
                'address' => new AddressResource($user->customer->company()->addressSingle)
            ];
        });
        $pagination = [
            'total' => $users->total(),
            'per_page' => $users->perPage(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'from' => $users->firstItem(),
            'to' => $users->lastItem()
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Users found',
            'data'=>$data,
            'pagination'=>$pagination
        ]);
    }
}
