<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PlaidWebhookController extends Controller
{

    public function plaidWebhook(Request $request)
    {
        Log::info(json_encode($request->all()));
        return response()->json([],200);

    }
}
