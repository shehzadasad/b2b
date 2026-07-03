<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\User;
use App\Models\UserSubscription;

class CheckUserPackage
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    protected $except = [

    ];
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            $userId = $user->id;
            $company = $user->company();
            if($user->type =='merchant'){
                $checkUserSubscriptionExistence = UserSubscription::where('user_id',$userId)
                    ->orwhere('company_id',$company->id)
                    ->whereNull('deleted_at')->first();
                if($checkUserSubscriptionExistence){
                    if($checkUserSubscriptionExistence['status'] == 'INACTIVE'){
                        // package is inactive, throw notification to activate again
                        return redirect()->route('view-subscriptions');
                    }
                }else{
                    return redirect()->route('view-subscriptions');
                }
            }
        }
        return $next($request);
    }
}
