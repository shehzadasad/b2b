<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{

    public function profile()
    {
        return view('profile');
    }

    function switchAccount()
    {
        $loginUser = loggedInUser();
        $loginUser->login_type = $loginUser->login_type == "customer" ? "merchant" : 'customer';
        $loginUser->save();
        notify()->success('Your account has been switch successfully', 'Account Switch');
        return redirect(url($loginUser->login_type . '/onboarding'));
    }

    function logout()
    {
        auth()->logout();
        return redirect(route('login'));
    }


}
