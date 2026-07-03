<?php

namespace App\Http\Middleware;

use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CheckUserLoginType
{
    use OatfiConnect;
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $uriSegment = \request()->segment(1);
        $user = loggedInUser();
        if ($user->is_dummy == 1) {
            notify()->error('You are not allowed to access this page.', 'Dummy User');
            return redirect(route('login'));
        }
        try {

            $company = $user->company();
            $otafiNew = $company->oatfi_info;
            if (!$otafiNew) {
                $address = $company->addressSingle;
                $business = $company;
                $otafi = $this->createBusiness(Str::uuid(), $address, $business, $user);


                if (isset($otafi) && isset($otafi->businesses[0]->externalId)) {
                    $otafiNew = new UserOatfiConnect();
                    $otafiNew->user_id = $user->id;
                    $otafiNew->company_id = $company->id;
                    $otafiNew->oatfi_business_id = $otafi->businesses[0]->externalId;
                    $otafiNew->status = 1;
                    $otafiNew->save();
                    $oatfi = $this->fetchBusiness($otafiNew->oatfi_business_id);
                    if (isset($oatfi->streetAddress)) {
                        $otafiNew->oatfi_business_json = json_encode($oatfi);
                        $otafiNew->save();
                    }
                }
            }

            //            if (isset($otafiNew->oatfi_business_id)) {
//                if (!$company->oatfi_underwriting) {
//                    $result = $this->checkUnderwritingStatus($otafiNew->oatfi_business_id);
//
//
//                    if (isset($result->status) && $company->id > 0) {
//
//                        $oatfi_underwriting = new \App\Models\UnderWritingStatus();
//                        $oatfi_underwriting->user_id = $user->id;
//
//                        $oatfi_underwriting->company_id = $company->id;
//                        $oatfi_underwriting->creditLimit_cents = @$result->creditLimit;
//                        $oatfi_underwriting->status = @$result->status;
//                        $oatfi_underwriting->uw_json = json_encode(@$result);
//                        $oatfi_underwriting->save();
//                    }
//
//                }
//
//            }
        } catch (\Exception $exception) {
            Log::info('middleware oatfi for user .' . $user->id . '. create bussiness and underwritingg : ' . json_encode($exception->getMessage()));
        }



        if ($user->login_type==$uriSegment) {
            return $next($request);
        }else{
            return  redirect(url(loggedInUser()->login_type).'/dashboard');
        }
    }
}
