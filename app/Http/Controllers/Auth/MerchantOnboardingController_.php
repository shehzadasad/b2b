<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\AccountEmailVerification;
use App\Models\BusinessType;
use App\Models\UserAddress;
use App\Models\UserBusinessInfo;
use App\Models\OnboardingProcess;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class MerchantOnboardingController_ extends Controller
{
    public function register()
    {
        return view('auth.register');
    }
  
    public function registerPost(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|unique:users|email|max:255',
            'password' => 'required|min:8|max:18',
        ]);

        $new = new OnboardingProcess();
        $new->email = $validated['email'];
        $new->password = $validated['password'];
        $new->jsonData = json_encode(array(
            'login_info'=>$validated
        ));
        $new->save();

        return redirect(route('onboarding.basic.info',encrypt($new->id)));

    }

    public function basicInfo($id)
    {
        try{
            $id = decrypt($id);

            $data['onboarding'] = OnboardingProcess::findorfail($id);
            return view('auth.basic_info',$data);

        }catch (\Exception $exception){
            return abort(404);
        }
    }

    public function basicInfoPost($id , Request $request)
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:15'],
            'full_number' => ['required', 'string', 'max:15'],
        ]);
        try {

            $id = decrypt($id);

            $onboarding= OnboardingProcess::findorfail($id);

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['profile_info'] = $validated;
            $onboarding->jsonData = $jsondecode;
            $onboarding->save();

            return redirect(route('onboarding.address',encrypt($onboarding->id)));
        }catch (\Exception $exception){
            echo "<pre>";
            print_r($exception->getMessage());
            die;
        }


//
//        return redirect(route('onboarding.basic.info',encrypt($new->id)));

    }

    public function applyScreen($id)
    {
//        try{
//            $id = decrypt($id);
//            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
//            $data['merchant'] = json_decode($merchant->jsonData);
//            return view('auth.apply',$data);
//
//        }catch (\Exception $exception){
//            return abort(404);
//        }
    }
    public function address($id)
    {
        try{
            $id = decrypt($id);
            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
            $data['merchant'] = json_decode($merchant->jsonData);
            return view('auth.address',$data);

        }catch (\Exception $exception){
            return abort(404);
        }
    }
    public function addressPost(Request $request, $id)
    {

        $validated = $request->validate([
            'address' => ['required', 'max:255'],
            'city' => ['required', 'max:255'],
            'state' => ['required', 'max:255'],
            'zip' => ['required', 'max:255'],
            'country' => ['required', 'max:255'],

        ]);
        try {

            $id = decrypt($id);

            $onboarding= OnboardingProcess::findorfail($id);

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['address_info'] = $validated;
            $onboarding->jsonData = $jsondecode;
            $onboarding->save();

            return redirect(route('onboarding.business.info',encrypt($onboarding->id)));
        }catch (\Exception $exception){
            echo "<pre>";
            print_r($exception->getMessage());
            die;
        }
    }

    public function businessInfo($id)
    {
        try{
            $id = decrypt($id);
            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
            $data['merchant'] = json_decode($merchant->jsonData);
            $data['business_types'] = BusinessType::pluck('name','name');
            return view('auth.business_info',$data);

        }catch (\Exception $exception){
            return abort(404);
        }
    }
    public function businessInfoPost(Request $request, $id)
    {


        $validated = $request->validate([
            'start_month' => ['required', 'numeric', 'max:11'],
            'start_year' => ['required', 'numeric', 'max:'.date('Y')],
            'tax_id' => ['required', 'min:9', 'max:9', 'regex:/^[^-]*$/'],
            'business_type' => ['required', 'string', 'max:255'],
            'annual_revenue' => ['required', 'max:18'],
            'avg_monthly_spend' => ['required', 'max:18'],
        ], [
            'tax_id.regex' => 'The tax ID must not contain a dash (-).',
        ]);
        try {

            $id = decrypt($id);

            $onboarding= OnboardingProcess::findorfail($id);

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['business_info'] = $validated;
            $onboarding->jsonData = $jsondecode;
            $onboarding->save();

            return redirect(route('onboarding.thankyou',encrypt($onboarding->id)));
        }catch (\Exception $exception){
            echo "<pre>";
            print_r($exception->getMessage());
            die;
        }
    }

    public function thankYou($id)
    {
        try{
            $id = decrypt($id);
            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
            $data['merchant'] = json_decode($merchant->jsonData);
//            notify()->success('Welcome to Laravel Notify ⚡️');
            return view('auth.thank_you',$data);

        }catch (\Exception $exception){
            return abort(404);
        }

    }
    public function verifyEmail($id)
    {
        try{
            $id = decrypt($id);
            $data['merchant']=$merchant = OnboardingProcess::findorfail($id);
            $merchant_data = json_decode($merchant->jsonData);

            if ($merchant) {
                try{
                    $url = route('onboarding.verify.email.redirect', [encrypt($merchant->id . '|' . Carbon::now())]);
                    Mail::to($merchant->email)->send(new AccountEmailVerification($merchant_data,$url));


                    $merchant->email_send_at = Carbon::now();
                    $merchant->number_email_sends = $merchant->number_email_sends+1;
                    $merchant->save();
                    //notify()->success('Email sent successfully.');
                    return  redirect()->back();
                }catch (\Exception $exception) {
                    notify()->error($exception->getMessage());
                    return  redirect()->back();

                }

            }else{
                notify()->error('No Record found please try again later.');
                return  redirect()->back();
            }


        }catch (\Exception $exception){
            notify()->success('No Record found please try again later.');
            return  redirect()->back();
        }

    }

    public function verifyEmailRedirect($verification)
    {
        try{
            $verification = decrypt($verification);

            $expload = explode('|',$verification);
            $id = $expload[0];
            $date = $expload[1];

            if (Carbon::parse($date)->addDay() > Carbon::now()) {

                $merchant = OnboardingProcess::findorfail($id);
                if ($merchant) {
                    $merchant->is_email_verified = 1;
                    $merchant->save();

                    $jsondata = json_decode($merchant->jsonData);

                    $user = new User();
                    $create_user = true;
                    if (isset($jsondata->login_info)) {
                        $user->email = $jsondata->login_info->email;
                        $user->password = Hash::make($jsondata->login_info->password);
                        $user->email_verified_at = Carbon::now();
                        $user->type = "merchant";
                    } else {
                        $create_user = false;
                    }
                    if (isset($jsondata->profile_info)) {
                        $user->first_name = $jsondata->profile_info->first_name;
                        $user->last_name = $jsondata->profile_info->last_name;
                        $user->phone_number = $jsondata->profile_info->full_number;
                    } else {
                        $create_user = false;
                    }
                    if (isset($jsondata->profile_info)) {
                        $user->first_name = $jsondata->profile_info->first_name;
                        $user->last_name = $jsondata->profile_info->last_name;
                        $user->phone_number = $jsondata->profile_info->full_number;
                    } else {
                        $create_user = false;
                    }

                    /*
                     * FOR BUSINESS
                     * */
                    $business = new UserBusinessInfo();
                    if (isset($jsondata->business_info)) {

                        $business->company_name = $jsondata->profile_info->company_name;
                        $business->start_month = $jsondata->business_info->start_month;
                        $business->start_year = $jsondata->business_info->start_year;
                        $business->tax_id = $jsondata->business_info->tax_id;
                        $business->industry_type = $jsondata->business_info->business_type;
                        $business->annual_revenue = $jsondata->business_info->annual_revenue;
                        $business->avg_monthly_spend = $jsondata->business_info->avg_monthly_spend;
                    } else {
                        $create_user = false;
                    }


                    /*
                     * FOR ADDRESS
                     * */

                    $address = new UserAddress();


                    if (isset($jsondata->address_info)) {

                        $addressArry = explode(',',$jsondata->address_info->address);
                        $address->address = $jsondata->address_info->address;

                        $address->short_address = (isset($addressArry[0]))?$addressArry[0]:'';

                        $address->city = $jsondata->address_info->city;
                        $address->state = $jsondata->address_info->state;
                        $address->zip = $jsondata->address_info->zip;
                        $address->country = $jsondata->address_info->country;
                    } else {
                        $create_user = false;
                    }


                    if ($create_user) {
                        $user->save();
                        $business->user_id = $user->id;
                        $address->user_id = $user->id;
                        $business->save();
                        $address->save();

                        auth()->loginUsingId($user->id);
                        return redirect()->intended('/dashboard');
                    }
                } else {
                    abort(403);
                }
            }else{
                notify()->info('Link has been expired. Please register again');
                return redirect(route('register'));
            }


        }catch (\Exception $exception){
            abort(404);
        }
    }



}
