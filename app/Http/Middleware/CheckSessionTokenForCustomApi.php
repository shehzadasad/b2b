<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionTokenForCustomApi
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //check if authorization tken is existin in APItoken table or not
        $token = $request->header('Authorization');
        if(!$token){
            return response()->json([
                'status' => 'error',
                'message' => 'Token not found'
            ]);
        }else{
            $token = str_replace('Bearer ', '', $token);
            $token = \App\Models\ApiTokenSession::where('token', $token)->first();
            if(!$token){
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please provide valid token'
                ]);
            }else{
                if ($token->expires_at!=null && strtotime($token->expires_at) < strtotime(date('Y-m-d H:i:s'))){
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Token is expired'
                    ]);
                }
                $ip = $request->ip();
                if ($token->ip_address != $ip) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Invalid IP address'
                    ]);
                }

            }
        }


        $token->last_activity_at = Carbon::now();
        $token->save();


        return $next($request);
    }

}
