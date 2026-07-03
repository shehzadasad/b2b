<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServicesController extends Controller
{

    public function getServices()
    {
        $services = Service::where('status', 1)->get();
        $data['services'] = $services;
        $data['status'] = true;
        $data['message'] = 'Services fetched successfully';
        return response()->json($data, 200);
    }
}
