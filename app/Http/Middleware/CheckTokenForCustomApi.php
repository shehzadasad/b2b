<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTokenForCustomApi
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
            $token = \App\Models\ApiToken::where('token', $token)->first();
            if(!$token){
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please provide valid token'
                ]);
            }else{
                if ($token->status == 0) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Token is disabled'
                    ]);
                }
                if ($token->expiry_date!=null && strtotime($token->expiry_date) < strtotime(date('Y-m-d H:i:s'))){
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Token is expired'
                    ]);
                }
            }
        }


        $token->last_used_at = Carbon::now();
        $token->save();


        return $next($request);
    }
}
