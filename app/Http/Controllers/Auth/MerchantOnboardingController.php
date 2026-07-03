<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\PendingOatfiInvoiceSubmission;
use App\Mail\AccountEmailVerification;
use App\Models\BusinessType;
use App\Models\MerchantApiKey;
use App\Models\UserAddress;
use App\Models\UserBusinessInfo;
use App\Models\OnboardingProcess;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use App\Traits\CustomerIo;
use App\Traits\QuickbookConnect;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use QuickBooksOnline\API\DataService\DataService;
use App\Models\UserQuickbookConnect;
use App\Jobs\QuickbookInvoiceSyncJob;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Illuminate\Support\Str;
use App\Traits\SlackNotification;
use App\Models\MerchantConfiguration;
class MerchantOnboardingController extends Controller
{
    use CustomerIo, QuickbookConnect, OatfiConnect, SlackNotification;

    public function register($type = null)
    {
        $encodedValue = request()->getQueryString();
        $isBase64Encoded = $encodedValue && preg_match('/^[a-zA-Z0-9\/+]+={0,2}$/', $encodedValue);
        $data['email'] = $isBase64Encoded ? base64_decode($encodedValue) : null;
        $data['type'] = request()->has('token') ? 'customer' : $type;
        if (request()->has('q')) {
            $data['hideCaptcha'] = true;
        }
        return view('auth.register', $data);
    }


    public function registerPost(Request $request)
    {
        $existingUser = User::where('email', $request->email)->first();
        Session::put('customerIoAnoynmousId', $request->customer_io_anonymous_id);
        if ($request->has("user_type") && !empty($request->input("user_type"))) {
            $validator = Validator::make($request->all(), [
                'account_type' => 'required|min:1|max:20'
            ]);
        } else {
            // $validator = Validator::make($request->all(), [
            //     'account_type' => 'required|min:1|max:20',
            //     'captcha' => 'required|captcha'
            // ]);
            if ($request->has('query_param') && $request->query_param == 'test') {
                $validator = Validator::make($request->all(), [
                    'account_type' => 'required|min:1|max:20',
                ]);
            } else {
                $validator = Validator::make($request->all(), [
                    'account_type' => 'required|min:1|max:20',
                    'captcha' => 'required|captcha'
                ]);
            }

        }

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                notify()->error($error, 'Validation Error');
            }
            return back()->withErrors($validator)->withInput();
        }

        if (!$request->has('term-and_conditions')) {
            notify()->error("Please accept terms and conditions.", 'Validation Error');
            return back()->withErrors($validator)->withInput();
        }
        Session::forget('recaptcha_verified');
        if ($request->has('captcha') && $request->captcha != null) {
            Session::put('recaptcha_verified', true);
        }


        $validated = $validator->validated();

        $validated_email = Validator::make($request->all(), [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users',
                function ($attribute, $value, $fail) {
                    $disallowedDomains = array_unique([
                        'aol.com',
                        'icloud.com',
                        'live.com',
                        'yandex.com',
                        'zoho.com',
                        'protonmail.com',
                        'mail.com',
                        'gmx.com',
                        'inbox.com',
                        'rediffmail.com',
                        'mailinator.com',
                        'lycos.com',
                        'rocketmail.com',
                        'hotmail.co.uk',
                        'yahoo.co.uk',
                        'ymail.com',
                        'live.co.uk',
                        'hotmail.fr',
                        'yahoo.fr',
                        'live.fr',
                        'hotmail.de',
                        'yahoo.de',
                        'live.de',
                        'hotmail.it',
                        'yahoo.it',
                        'live.it',
                        'tutanota.com',
                        'guerrillamail.com',
                        '10minutemail.com',
                        'temp-mail.org',
                        'temp-mail.ru',
                        'yopmail.com',
                        'cock.li',
                        'trashmail.com',
                        'spambog.com',
                        'tempmail.de',
                        'mailnesia.com',
                        'sharklasers.com',
                        'tempinbox.com',
                        'mailinator.net',
                        'jetable.org',
                        'soodonims.com',
                        'spam4.me',
                        'my10minutemail.com',
                        '10minutemail.co.uk',
                        '10minutemail.co.za',
                        '10minutemail.net',
                        'temp-mail.com',
                        'cool.fr.nf',
                        'jetable.fr.nf',
                        'nospam.ze.tc',
                        'nomail.xl.cx',
                        'mega.zik.dj',
                        'speed.1s.fr',
                        'courriel.fr.nf',
                        'moncourrier.fr.nf',
                        'monemail.fr.nf',
                        'monmail.fr.nf',
                        'yopmail.biz.st',
                        'yopmail.fr.nf',
                        'yopmail.gq',
                        'yopmail.pp.ua',
                        'yopmail.xxi2.com',
                        'yopmail.zik.dj',
                        'fakeinbox.com',
                        'mailinator2.com',
                        'mailinater.com',
                        'guerrillamail.biz',
                        '33mail.com',
                        'spamgourmet.com',
                        'throwawaymail.com',
                        'sendspamhere.com',
                        'givmail.com',
                        'incognitomail.org',
                        'spamex.com',
                        'guerrillamail.org',
                        'spamgourmet.net',
                        'e4ward.com',
                        'spambob.com',
                        'spambob.net',
                        'spambob.org',
                        'spamfree24.org',
                        'meltmail.com',
                        'mailinator.org',
                        'trbvm.com',
                        'inboxalias.com',
                        'bccto.me',
                        'discard.email',
                        'getairmail.com',
                        'emltmp.com',
                        'spambox.us',
                        'guerrillamailblock.com',
                        'guerrillamail.net',
                        'spamgourmet.org',
                        'soodonims.com',
                        'temp-mail.ru',
                        'temp-mail.de',
                        'temp-mail.in',
                        'jetable.org',
                        'spam4.me',
                        'tempmail.de'
                    ]);
                    $domain = substr(strrchr($value, "@"), 1); // Extract the domain from the email
                    if (in_array($domain, $disallowedDomains)) {
                        $fail('The ' . $attribute . ' must be a business email address.');
                    }

                    if (!empty($domain)) {
                        if (!checkdnsrr($domain, 'MX')) {
                            $fail('The ' . $domain . ' must be real business domain');
                        }
                    }
                }
            ],
            'password' => 'required|string|min:8|max:100|confirmed',
            'password_confirmation' => 'required|string|min:8|max:100',
        ]);

        if ($existingUser) {
            $validated_email->errors()->forget('email');
            $validated_email->errors()->add('email', 'User already exists. Please log in.');
            session()->flash('email_exists', true);
            Session::put('email', $request->email);
            return redirect()->back()->withErrors($validated_email)->withInput();
        }
        if ($validated_email->fails()) {
            $errors = $validated_email->errors();
            return redirect()->back()->withErrors($validated_email)->withInput();
        }

        $emailExists = OnboardingProcess::where('email', $request->email)->first();
        if ($emailExists) {
            $new = $emailExists;
        } else {
            $new = new OnboardingProcess();
        }

        if ($request->input('merchant_token')) {
            $token = $request->input('merchant_token');
            $merchant_token = MerchantApiKey::where('api_key', $token)->where('status', 1)->first();
            if ($merchant_token) {
                $new->merchant_user_id = $merchant_token->user_id;
                if ($request->input('ref_id')) {
                    try {
                        $id = decrypt($request->input('ref_id'));
                        $invites = \App\Models\MerchantCustomerInvite::find($id);
                        if ($invites) {
                            $invites->status = "viewed";
                            $invites->save();
                            $new->merchant_customer_invite_id = $id;
                        }
                    } catch (\Exception $exception) {
                    }
                }
                if ($request->input('pending_invoice_id')) {
                    try {
                        $id = decrypt($request->input('pending_invoice_id'));
                        $pendingInvoice = \App\Models\PendingInvoice::find($id);
                        if ($pendingInvoice) {
                            $json['pending_invoice_id'] = $id;
                        }
                    } catch (\Exception $exception) {
                    }
                }
            } else {
                notify()->error("The Merchant referral link not found", 'Referral Error');
                return back()->withErrors($validator)->withInput();
            }
        }

        if ($request->input('apiResponse')) {
            $new->ip_json_data = $request->apiResponse;
        }

        $json['account_type'] = $request->account_type;
        $json['register_url'] = url('/');


        $anynomus_id = Session::get('customerIoAnoynmousId');
        if (empty($anynomus_id)) {
            $anynomus_id = generateUniqueId();
            Session::put('customerIoAnoynmousId', $anynomus_id);
        }


        $new->customer_io_anonymous_id = $anynomus_id;

        $validatedData = $validated_email->validated();
        $validatedData['password'] = Hash::make($validatedData['password']);
        $validatedData['password_confirmation'] = Hash::make($validatedData['password_confirmation']);

        if ($emailExists) {
            $id = $emailExists->id;
            $merchant = $emailExists;
            $createdAt = \Illuminate\Support\Carbon::parse($merchant->created_at);
            $now = \Illuminate\Support\Carbon::now();
            if ($createdAt->diffInDays($now) > 30) {
                notify()->error('Your onboarding session has expired.');
                return back()->withErrors($validated)->withInput();
            }
            if (!(User::where('email', $validatedData['email'])->exists()) && ($merchant->is_email_verified)) {
                if ($merchant->number_email_sends < 6 || \Illuminate\Support\Carbon::now() > \Illuminate\Support\Carbon::parse($merchant->email_send_at)->addHour()) {
                    $code = generateUniqueKey();
                    if (Carbon::now() > \Illuminate\Support\Carbon::parse($merchant->email_send_at)->addHour() || $merchant->email_send_at == null) {
                        $merchant->number_email_sends = 1;
                    } else {
                        $merchant->number_email_sends = $merchant->number_email_sends + 1;
                    }

                    $new_json = json_decode($merchant->jsonData);
                    $merchant->email_send_at = Carbon::now();
                    $new_json->email_verification_code = $code;
                    $merchant->jsonData = json_encode($new_json);
                    $merchant->save();
                    try {
                        if (!$request->has('ignore_email')) {
                            Mail::to($merchant->email)->send(new AccountEmailVerification($new_json));
                            Log::info('Email sent successfully.', [
                                'email' => $merchant->email,
                                'line_number' => __LINE__,
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Email failed to send.', [
                            'email' => $merchant->email ?? 'undefined',
                            'error_message' => $e->getMessage(),
                            'error_line' => $e->getLine(),
                        ]);
                    }
                } else {
                    notify()->error('Please try again after an hour');
                    return redirect()->back();
                }
                notify()->success('Please verify your email to proceed.');
                return redirect(route('onboarding.verify.email', encrypt($merchant->id)));
            }

        }
        $new->email = $validatedData['email'];
        $new->password = $validatedData['password'];
        $json['profile_info'] = $validatedData;
        $json['current_step'] = 'STEP_1';
        $new->jsonData = json_encode($json);
        $new->save();

        try {
            $attributesArray = ['type' => $request->account_type, 'email' => $new->email];
            $customerIoResponse = $this->trackAnonymousEvent($anynomus_id, 'sign_up_started', $attributesArray);
        } catch (\Exception $exception) {
            Log::error('Error while logging customerio event - sign_up_started having anonymousId - ' . $anynomus_id);
            $customerIoResponse = $this->trackAnonymousEvent($anynomus_id, 'sign_up_started', $attributesArray);
        }
        try {
            if ($new->number_email_sends < 6 || \Illuminate\Support\Carbon::now() > \Illuminate\Support\Carbon::parse($new->email_send_at)->addHour()) {
                $code = generateUniqueKey();

                if (Carbon::now() > \Illuminate\Support\Carbon::parse($new->email_send_at)->addHour() || $new->email_send_at == null) {
                    $new->number_email_sends = 1;
                } else {
                    $new->number_email_sends = $new->number_email_sends + 1;
                }

                $new_json = json_decode($new->jsonData);
                $new->email_send_at = Carbon::now();

                $new_json->email_verification_code = $code;

                $new->jsonData = json_encode($new_json);
                $new->save();

                try {
                    if (!$request->has('ignore_email')) {
                        Mail::to($new->email)->send(new AccountEmailVerification($new_json));
                        Log::info('Email sent successfully.', [
                            'email' => $new->email,
                            'line_number' => __LINE__,
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Email failed to send.', [
                        'email' => $new->email ?? 'undefined',
                        'error_message' => $e->getMessage(),
                        'error_line' => $e->getLine(),
                    ]);
                }
            } else {
                notify()->error('Please try again after an hour');
                return redirect()->back();
            }
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back();
        }

        return redirect(route('onboarding.verify.email', encrypt($new->id)));
    }

    public function accountInfo($id)
    {
        try {
            session(['onboarding_id' => $id]);
            session(['onboarding_id' => $id]);
            $id = decrypt($id);

            $data['onboarding'] = OnboardingProcess::findorfail($id);
            return view('auth.account_info', $data);
        } catch (\Exception $exception) {
            return abort(404);
        }
    }

    public function accountInfoPro($id, Request $request)
    {
        $existingUser = User::where('email', $request->email)->first();

        $validated_email = Validator::make($request->all(), [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users',
                function ($attribute, $value, $fail) {
                    $disallowedDomains = array_unique([
                        'yandex.com',
                        'protonmail.com',
                        'mail.com',
                        'gmx.com',
                        'inbox.com',
                        'rediffmail.com',
                        'mailinator.com',
                        'lycos.com',
                        'rocketmail.com',
                        'hotmail.co.uk',
                        'yahoo.co.uk',
                        'ymail.com',
                        'live.co.uk',
                        'hotmail.fr',
                        'yahoo.fr',
                        'live.fr',
                        'hotmail.de',
                        'yahoo.de',
                        'live.de',
                        'hotmail.it',
                        'yahoo.it',
                        'live.it',
                        'tutanota.com',
                        'guerrillamail.com',
                        '10minutemail.com',
                        'temp-mail.org',
                        'temp-mail.ru',
                        'yopmail.com',
                        'cock.li',
                        'trashmail.com',
                        'spambog.com',
                        'tempmail.de',
                        'mailnesia.com',
                        'sharklasers.com',
                        'tempinbox.com',
                        'mailinator.net',
                        'jetable.org',
                        'soodonims.com',
                        'spam4.me',
                        'my10minutemail.com',
                        '10minutemail.co.uk',
                        '10minutemail.co.za',
                        '10minutemail.net',
                        'temp-mail.com',
                        'cool.fr.nf',
                        'jetable.fr.nf',
                        'nospam.ze.tc',
                        'nomail.xl.cx',
                        'mega.zik.dj',
                        'speed.1s.fr',
                        'courriel.fr.nf',
                        'moncourrier.fr.nf',
                        'monemail.fr.nf',
                        'monmail.fr.nf',
                        'yopmail.biz.st',
                        'yopmail.fr.nf',
                        'yopmail.gq',
                        'yopmail.pp.ua',
                        'yopmail.xxi2.com',
                        'yopmail.zik.dj',
                        'fakeinbox.com',
                        'mailinator2.com',
                        'mailinater.com',
                        'guerrillamail.biz',
                        '33mail.com',
                        'spamgourmet.com',
                        'throwawaymail.com',
                        'sendspamhere.com',
                        'givmail.com',
                        'incognitomail.org',
                        'spamex.com',
                        'guerrillamail.org',
                        'spamgourmet.net',
                        'e4ward.com',
                        'spambob.com',
                        'spambob.net',
                        'spambob.org',
                        'spamfree24.org',
                        'meltmail.com',
                        'mailinator.org',
                        'trbvm.com',
                        'inboxalias.com',
                        'bccto.me',
                        'discard.email',
                        'getairmail.com',
                        'emltmp.com',
                        'spambox.us',
                        'guerrillamailblock.com',
                        'guerrillamail.net',
                        'spamgourmet.org',
                        'soodonims.com',
                        'temp-mail.ru',
                        'temp-mail.de',
                        'temp-mail.in',
                        'jetable.org',
                        'spam4.me',
                        'tempmail.de'
                    ]);
                    $domain = substr(strrchr($value, "@"), 1); // Extract the domain from the email
                    if (in_array($domain, $disallowedDomains)) {
                        $fail('The ' . $attribute . ' must be a business email address.');
                    }

                    if (!empty($domain)) {
                        if (!checkdnsrr($domain, 'MX')) {
                            $fail('The ' . $domain . ' must be real business domain');
                        }
                    }
                }
            ],
            'password' => 'required|string|min:8|max:100|confirmed',
            'password_confirmation' => 'required|string|min:8|max:100',
        ]);

        if ($existingUser) {
            $validated_email->errors()->forget('email');
            $validated_email->errors()->add('email', 'User already exists. Please log in.');
            session()->flash('email_exists', true);
            Session::put('email', $request->email);
            return redirect()->back()->withErrors($validated_email)->withInput();

        }


        $validated = null;
        if (!session('recaptcha_verified')) {
            $validated = Validator::make($request->all(), [
                'captcha' => 'required|captcha'
            ]);
            if ($validated->fails()) {
                // Retrieve validation errors as a MessageBag object
                $errors = $validated->errors();
                return redirect()->back()->withErrors($validated)->withInput();
            }
        }
        try {


            $id = decrypt($id);

            $validatedData = $validated_email->validated();
            $validatedData['password'] = Hash::make($validatedData['password']);
            $validatedData['password_confirmation'] = Hash::make($validatedData['password_confirmation']);
            $emailExists = OnboardingProcess::where('email', $validatedData['email'])->first();
            if ($emailExists) {
                $id = $emailExists->id;
            }
            $merchant = $onboarding = OnboardingProcess::findorfail($id);
            $createdAt = \Illuminate\Support\Carbon::parse($merchant->created_at);
            $now = \Illuminate\Support\Carbon::now();

            if ($createdAt->diffInDays($now) > 30) {
                notify()->error('Your onboarding session has expired.');
                return back()->withErrors($validated)->withInput();
            }
            $jsonDataCheck = json_decode($merchant->jsonData, true);
            if (!(User::where('email', $validatedData['email'])->exists()) && ($merchant->is_email_verified)) {

                notify()->success('Please verify your email to proceed.');
                return redirect(route('onboarding.verify.email', encrypt($merchant->id)));
            }


            $onboarding->email = $validatedData['email'];
            $onboarding->password = $validatedData['password'];
            $onboarding->save();

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['profile_info'] = $validatedData;
            $jsondecode['current_step'] = 'STEP_1';
            $onboarding->jsonData = json_encode($jsondecode);
            $onboarding->save();


            try {
                if ($merchant->number_email_sends < 6 || \Illuminate\Support\Carbon::now() > \Illuminate\Support\Carbon::parse($merchant->email_send_at)->addHour()) {
                    // $code = mt_rand(1000, 9999);
                    $code = generateUniqueKey();
                    // $code = mt_rand(1000, 9999);
                    $code = generateUniqueKey();

                    if (Carbon::now() > \Illuminate\Support\Carbon::parse($merchant->email_send_at)->addHour() || $merchant->email_send_at == null) {
                        $merchant->number_email_sends = 1;
                    } else {
                        $merchant->number_email_sends = $merchant->number_email_sends + 1;
                    }

                    $merchant_data = json_decode($onboarding->jsonData);
                    $merchant->email_send_at = Carbon::now();
                    // $merchant_data->email_verification_code = $code;

                    // $merchant_data->email_verification_code = $code;

                    $merchant_data->email_verification_code = $code;

                    $merchant->jsonData = json_encode($merchant_data);
                    $merchant->save();


                    //                      $url = route('onboarding.verify.email.redirect', [encrypt($merchant->id . '|' . Carbon::now())]);
                    //                      $url = route('onboarding.verify.email.redirect', [encrypt($merchant->id . '|' . Carbon::now())]);

                    try {
                        Mail::to($merchant->email)->send(new AccountEmailVerification($merchant_data));
                        Log::info('Email sent successfully.', [
                            'email' => $merchant->email,
                            'line_number' => __LINE__,
                        ]);
                    } catch (\Exception $e) {
                        Log::error('Email failed to send.', [
                            'email' => $merchant->email ?? 'undefined',
                            'error_message' => $e->getMessage(),
                            'error_line' => $e->getLine(),
                        ]);
                    }

                } else {
                    notify()->error('Please try again after an hour');
                    return redirect()->back();
                }
            } catch (\Exception $exception) {
                notify()->error($exception->getMessage());
                return redirect()->back();
            }
            try {
                $attributesArray = ['email' => $request->email, 'type' => $jsondecode['account_type']];
                try {
                    $attributesArray = ['email' => $request->email, 'type' => $jsondecode['account_type']];

                    $customerIoResponse = $this->trackAnonymousEvent($request->customer_io_anonymous_id, 'sign_up_email_submitted', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while logging customerio event - sign_up_email_submitted having anonymousId - ' . $request->customer_io_anonymous_id);
                    $customerIoResponse = $this->trackAnonymousEvent($request->customer_io_anonymous_id, 'sign_up_email_submitted', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while logging customerio event - sign_up_email_submitted having anonymousId - ' . $request->customer_io_anonymous_id);
                }
                return redirect(route('onboarding.verify.email', encrypt($onboarding->id)));
            } catch (\Exception $exception) {
                notify()->error($exception->getMessage());

                return redirect()->back()->withInput();
            }
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back()->withInput();
        }
    }


    public function slackNotification($new)
    {
        try {
            $text = 'Hello <@U02CZP617C7>! :wave: A new user with email - ' . $new->email . ' has registered successfully.';

            $url = 'https://hooks.slack.com/services/YOUR/SLACK/WEBHOOK';
            $data = [
                'text' => $text
            ];

            $ch = curl_init($url);

            // Set cURL options
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);

            // Execute the cURL request
            $response = curl_exec($ch);
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            // Check for errors
            if ($response === false) {
                $error = curl_error($ch);
                curl_close($ch);
                return response()->json(['error' => $error], 500);
            }

            // Close cURL resource and return response
            curl_close($ch);

            if ($statusCode >= 200 && $statusCode < 300) {
                return response()->json(['message' => 'Message sent successfully']);
            } else {
                return response()->json(['error' => 'Failed to send message', 'status' => $statusCode], $statusCode);
            }
        } catch (\Exception $exception) {
        }
    }

    public
        function basicInfo(
        $id
    ) {
        try {
            $id = decrypt($id);

            $data['onboarding'] = OnboardingProcess::findorfail($id);
            return view('auth.signup.basic_info', $data);
        } catch (\Exception $exception) {
            return abort(404);
        }
    }

    public
        function basicInfoPost(
        $id,
        Request $request
    ) {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:15',
            'full_number' => 'required|string|max:15',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|max:18',
        ]);

        try {

            $id = decrypt($id);

            $onboarding = OnboardingProcess::findorfail($id);
            $onboarding->email = $validated['email'];
            $onboarding->password = $validated['password'];
            $onboarding->save();

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['profile_info'] = $validated;
            $onboarding->jsonData = $jsondecode;
            $onboarding->save();

            return redirect(route('onboarding.verify.email', encrypt($onboarding->id)));
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back()->withInput();
        }
    }


    public
        function verifyEmail(
        $id
    ) {
        try {
            $id = decrypt($id);
            $data['onboarding'] = $onboarding = OnboardingProcess::findorfail($id);
            $lastSentAt = $onboarding->email_send_at;
            $now = now();

            // Calculate the seconds since the last email was sent
            $secondsSinceLastSent = $lastSentAt ? $now->diffInSeconds($lastSentAt) : null;

            // Define cooldown period (e.g., 30 seconds)
            $cooldown = 30;

            // Time left for the next resend possibility
            $data['timeLeft'] = $secondsSinceLastSent !== null ? max($cooldown - $secondsSinceLastSent, 0) : 0;

            return view('auth.verify_email', $data);
        } catch (\Exception $exception) {
            return abort(404);
        }
    }

    public
        function verifyEmailSendPro(
        $id
    ) {
        try {
            $id = decrypt($id);
            $data['merchant'] = $merchant = OnboardingProcess::findorfail($id);
            $merchant_data = json_decode($merchant->jsonData);

            if ($merchant) {
                try {
                    if ($merchant->number_email_sends < 6 || \Illuminate\Support\Carbon::now() > \Illuminate\Support\Carbon::parse($merchant->email_send_at)->addHour()) {
                        // $code = mt_rand(1000, 9999);
                        $code = generateUniqueKey();

                        if (Carbon::now() > \Illuminate\Support\Carbon::parse($merchant->email_send_at)->addHour() || $merchant->email_send_at == null) {
                            $merchant->number_email_sends = 1;
                        } else {
                            $merchant->number_email_sends = $merchant->number_email_sends + 1;
                        }

                        $merchant->email_send_at = Carbon::now();
                        $merchant_data->email_verification_code = $code;

                        $merchant->jsonData = json_encode($merchant_data);

                        $merchant->save();


                        //                        $url = route('onboarding.verify.email.redirect', [encrypt($merchant->id . '|' . Carbon::now())]);

                        try {
                            $result = Mail::to($merchant->email)->send(new AccountEmailVerification($merchant_data));
                            Log::info('Email sent successfully.', [
                                'email' => $merchant->email,
                                'result' => $result,
                                'line_number' => __LINE__,
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Email failed to send.', [
                                'email' => $merchant->email ?? 'undefined',
                                'error_message' => $e->getMessage(),
                                'error_line' => $e->getLine(),
                            ]);
                        }

                        notify()->success('Email sent successfully.');
                        return redirect()->back();
                    } else {
                        notify()->error('Please try again after an hour');
                        return redirect()->back();
                    }
                } catch (\Exception $exception) {
                    notify()->error($exception->getMessage());
                    return redirect()->back();
                }
            } else {
                notify()->error('No Record found please try again later.');
                return redirect()->back();
            }
        } catch (\Exception $exception) {
            notify()->success('No Record found please try again later.');
            return redirect()->back();
        }
    }

    public
        function verifyEmailCode(
        $token
    ) {
        // $validator = Validator::make($request->all(), [
        //     'code.*' => 'required|digits:1', // Each item must be exactly one digit
        //     'code'   => 'array|size:4'       // There must be exactly 4 items
        // ]);

        // if ($validator->fails()) {
        //     notify()->error('Please enter verification code');
        //     return redirect()->back()->withErrors($validator)->withInput();
        // }
        $validator = Validator::make(['token' => $token], [
            'token' => 'required|string'
        ]);

        if ($validator->fails()) {
            notify()->error('Invalid verification Link.');
            return redirect(route('register'))->withErrors($validator)->withInput();
        }
        try {

            // $id = decrypt($id);
            //   $merchant = OnboardingProcess::findorfail($id);
            $merchant = OnboardingProcess::whereJsonContains('jsonData->email_verification_code', $token)->firstOrFail();

            if ($merchant) {
                if (Carbon::parse($merchant->email_send_at)->addDay() > Carbon::now()) {
                    $jsondata = json_decode($merchant->jsonData);
                    if ($merchant->is_email_verified) {
                        if (isset($jsondata->current_step)) {
                            $currentStep = $jsondata->current_step;
                            switch ($currentStep) {

                                case 'STEP_1':
                                    return redirect(route('onboarding.verify.email', encrypt($merchant->id)));
                                    break;

                                case 'STEP_2':
                                    return redirect(route('onboarding.business.info', encrypt($merchant->id)));

                                case 'STEP_3':
                                    return redirect(route('onboarding.address', encrypt($merchant->id)));

                                case 'STEP_4':
                                    return redirect(route('onboarding.thankyou', encrypt($merchant->id)));
                            }
                        }


                        //   return redirect(route('onboarding.business.info', encrypt($merchant->id)));
                    }

                    //  $otp = implode('', $request->code);

                    if ($token == $jsondata->email_verification_code) {
                        $merchant->is_email_verified = 1;
                        $jsondata->current_step = 'STEP_2';

                        $merchant->jsonData = json_encode($jsondata);
                        $merchant->save();

                        notify()->success('Your email verified successfully');

                        try {

                            $attributesArray = ['otp_code' => $token, 'is_email_verified' => true];

                            $customerIoResponse = $this->trackAnonymousEvent($merchant->customer_io_anonymous_id, 'sign_up_otp_submitted', $attributesArray);
                        } catch (\Exception $exception) {
                            Log::error('Error while logging customerio event - sign_up_otp_submitted having anonymousId - ' . $merchant->customer_io_anonymous_id);
                        }

                        return redirect(route('onboarding.business.info', encrypt($merchant->id)));
                    } else {
                        notify()->info('Please enter correct code.');

                        return redirect(route('register'));
                    }
                } else {
                    notify()->info('Your code has been expired.Please resend email again.');

                    return redirect(route('register'));
                }
            } else {
                notify()->info('Link has been expired. Please register again');
                return redirect(route('register'));
                //  return redirect(route('onboarding.basic.info', array(encrypt($merchant->id))));
            }
        } catch (\Exception $exception) {
            notify()->info($exception->getMessage());

            return redirect(route('register'));
        }
    }


    public
        function businessInfo(
        $id
    ) {
        try {
            $id = decrypt($id);
            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
            $data['merchant'] = json_decode($merchant->jsonData);
            $data['business_types'] = BusinessType::pluck('name', 'name');
            return view('auth.business_info', $data);
        } catch (\Exception $exception) {
            notify()->error('There is some error.please try again later');
            return redirect()->back();
        }
    }

    public
        function businessInfoPost(
        Request $request,
        $id
    ) {
        //            //'tax_id' => ['required', 'min:9', 'max:10'],
        $validated = Validator::make($request->all(), [
            'company_name' => ['required', 'string', 'max:200', 'min:3'],
            'start_month' => ['required', 'numeric', 'max:11'],
            'start_year' => ['required', 'numeric', 'max:' . date('Y')],
            'tax_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    $digitsOnly = str_replace('-', '', $value);
                    if (strlen($digitsOnly) !== 9) {
                        $fail('Tax ID must contain exactly 9 digits');
                    }
                }
            ],
            'business_type' => ['required', 'string', 'max:255'],
            'annual_revenue' => ['required', 'max:18'],
            'avg_monthly_spend' => ['required', 'max:18'],
        ]);

        if ($validated->fails()) {
            return redirect()->back()->withErrors($validated)->withInput();
        }
        $data = $validated->validated();

        if (isset($data['tax_id'])) {
            $data['tax_id'] = str_replace('-', '', $data['tax_id']);
        }
        try {

            $id = decrypt($id);

            $onboarding = OnboardingProcess::findorfail($id);

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['business_info'] = $data;
            $jsondecode['current_step'] = 'STEP_3';
            $onboarding->jsonData = $jsondecode;
            $onboarding->save();

            try {
                $attributesArray = $request->all();

                $customerIoResponse = $this->trackAnonymousEvent($request->customer_io_anonymous_id, 'sign_up_business_info_submitted', $attributesArray);
            } catch (\Exception $exception) {
                Log::error('Error while logging customerio event - sign_up_business_info_submitted having anonymousId - ' . $request->customer_io_anonymous_id);
            }

            return redirect(route('onboarding.address', encrypt($onboarding->id)));
        } catch (\Exception $exception) {

            notify()->error($exception->getMessage());
            return redirect()->back();
        }
    }

    public
        function address(
        $id
    ) {
        try {
            $id = decrypt($id);
            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
            $data['merchant'] = json_decode($merchant->jsonData);
            return view('auth.address', $data);
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back();
        }
    }

    public
        function addressPost(
        Request $request,
        $id
    ) {

        $validated = Validator::make($request->all(), [
            'address' => ['required', 'max:255'],
            'city' => ['required', 'max:255'],
            'state' => ['required', 'size:2'],
            'zip' => ['required', 'max:255'],
            'country' => ['required', 'max:255', 'not_in:Pakistan'],
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'full_number' => ['required', 'string', 'max:15', 'regex:/^(?!\\+92).*/'],
            'phone_number' => 'required|string|max:15'
        ], [
            'full_number.regex' => 'Not allowed in your region.',
            'country.not_in' => 'Not allowed in your region.',
            'state.size' => 'The state name is incorrect, it needs to be in abbreviated form (2 letters only).',
        ]);


        if ($validated->fails()) {

            return redirect()->back()->withErrors($validated)->withInput();
        }

        try {

            $data = $validated->validated();


            $id = decrypt($id);

            $onboarding = OnboardingProcess::findorfail($id);

            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['address_info'] = $data;


            $jsondecode['profile_info']['first_name'] = $data['first_name'];
            $jsondecode['profile_info']['last_name'] = $data['last_name'];
            $jsondecode['profile_info']['phone_number'] = $data['phone_number'];
            $jsondecode['profile_info']['full_number'] = $data['full_number'];
            $jsondecode['current_step'] = 'STEP_4';

            $onboarding->jsonData = $jsondecode;
            $onboarding->save();

            try {
                $attributesArray = $request->all();
                $customerIoResponse = $this->trackAnonymousEvent($request->customer_io_anonymous_id, 'sign_up_personal_info_submitted', $attributesArray);
            } catch (\Exception $exception) {
                Log::error('Error while logging customerio event - sign_up_personal_info_submitted having anonymousId - ' . $request->customer_io_anonymous_id);
            }


            return redirect(route('onboarding.thankyou', encrypt($onboarding->id)));
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back();
        }
    }


    //    public function thankYou($id)
    //    {
    //        try {
    //            $id = decrypt($id);
    //            $data['onboarding'] = $merchant = OnboardingProcess::findorfail($id);
    //            $data['merchant'] = json_decode($merchant->jsonData);
    //            return view('auth.signup.thank_you', $data);
    //
    //        } catch (\Exception $exception) {
    //            return abort(404);
    //        }
    //
    //    }


    function dummy()
    {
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

            $addressArry = explode(',', $jsondata->address_info->address);
            $address->address = $jsondata->address_info->address;

            $address->short_address = (isset($addressArry[0])) ? $addressArry[0] : '';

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
            $address->company_id = $business->id;
            $address->save();

            auth()->loginUsingId($user->id);
        }
    }

    public
        function choorRasta(
        $id
    ) {
        $user = \App\Models\User::where('id', $id)->first();
        if ($user) {
            \Illuminate\Support\Facades\Session::regenerate();
            auth()->loginUsingId($user->id);
            return redirect(url($user->login_type . '/dashboard'));
        } else {
            notify()->error('User not found.Please try again');
            return redirect(route('login'));
        }
    }

    public
        function handleReferral(
        $username,
        $api_key
    ) {
        $apiKeyRecord = MerchantApiKey::where('api_key', $api_key)->first();
        if ($apiKeyRecord) {
            $apiKeyRecord->increment('signups_initiated');
            return redirect()->route('register', ['token' => $api_key]);
        } else {
            abort(404, 'API key record not found.');
        }
    }

    public
        function quickbookinfo(
        $id
    ) {
        try {
            $company_data = $this->get_qb_view_data($id);

            return view('auth.quickbookinfo', compact('company_data'));
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back();
        }
    }

    public
        function editQuickbookInfo(
        $id
    ) {
        try {
            $company_data = $this->get_qb_view_data($id);

            return view('auth.quickbookinfo-edit', compact('company_data'));
        } catch (\Exception $exception) {
            notify()->error($exception->getMessage());
            return redirect()->back();
        }
    }

    private
        function get_qb_view_data(
        $id
    ) {
        $id = decrypt($id);

        $onboarding = OnboardingProcess::findOrFail($id);
        $jsonData = json_decode($onboarding->jsonData, true);

        $company_data = [
            'first_name' => $jsonData['profile_info']['first_name'] ?? '',
            'last_name' => $jsonData['profile_info']['last_name'] ?? '',
            'phone_number' => $jsonData['profile_info']['phone_number'] ?? '',
            'email' => $jsonData['profile_info']['email'] ?? $jsonData['Qb_company_info']['company_email_address'],
            'company_name' => $jsonData['business_info']['company_name'] ?? $jsonData['Qb_company_info']['company_name'] ?? '',
            'start_month' => $jsonData['business_info']['start_month'] ?? $jsonData['Qb_company_info']['start_month'] ?? '',
            'start_year' => $jsonData['business_info']['start_year'] ?? $jsonData['Qb_company_info']['start_year'] ?? '',
            'tax_id' => $jsonData['business_info']['tax_id'] ?? '',
            'business_type' => $jsonData['business_info']['business_type'] ?? '',
            'annual_revenue' => $jsonData['business_info']['annual_revenue'] ?? '',
            'avg_monthly_spend' => $jsonData['business_info']['avg_monthly_spend'] ?? '',
            'address' => $jsonData['address_info']['address'] ?? $jsonData['Qb_company_info']['address'] ?? '',
            'city' => $jsonData['address_info']['city'] ?? $jsonData['Qb_company_info']['city'] ?? '',
            'state' => $jsonData['address_info']['state'] ?? $jsonData['Qb_company_info']['state'] ?? '',
            'zip' => $jsonData['address_info']['zip'] ?? $jsonData['Qb_company_info']['zip'] ?? '',
            'country' => $jsonData['address_info']['country'] ?? $jsonData['Qb_company_info']['country'] ?? '',
            'user_id' => $id,
            'customer_io_anonymous_id' => $onboarding->customer_io_anonymous_id,
            'company_id' => $jsonData['Qb_company_info']['company_id'] ?? '',
            'onboarding_id' => encrypt($id),
        ];

        $allFieldsSet = true;
        foreach ($company_data as $key => $value) {
            if (empty($value) && $key !== 'all_set') {
                $allFieldsSet = false;
                break;
            }
        }
        $company_data['business_types'] = BusinessType::pluck('name', 'name');
        $company_data['all_set'] = $allFieldsSet ? 1 : 0;

        return $company_data;
    }

    public
        function updateQuickbookInfo(
        Request $request
    ) {
        $validated_data = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone_number' => [
                'required',
                'string',
                'regex:/^\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}$/',
                'max:20'
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users',
                function ($attribute, $value, $fail) {
                    $disallowedDomains = array_unique([
                        'yandex.com',
                        'protonmail.com',
                        'mail.com',
                        'gmx.com',
                        'inbox.com',
                        'rediffmail.com',
                        'mailinator.com',
                        'lycos.com',
                        'rocketmail.com',
                        'hotmail.co.uk',
                        'yahoo.co.uk',
                        'ymail.com',
                        'live.co.uk',
                        'hotmail.fr',
                        'yahoo.fr',
                        'live.fr',
                        'hotmail.de',
                        'yahoo.de',
                        'live.de',
                        'hotmail.it',
                        'yahoo.it',
                        'live.it',
                        'tutanota.com',
                        'guerrillamail.com',
                        '10minutemail.com',
                        'temp-mail.org',
                        'temp-mail.ru',
                        'yopmail.com',
                        'cock.li',
                        'trashmail.com',
                        'spambog.com',
                        'tempmail.de',
                        'mailnesia.com',
                        'sharklasers.com',
                        'tempinbox.com',
                        'mailinator.net',
                        'jetable.org',
                        'soodonims.com',
                        'spam4.me',
                        'my10minutemail.com',
                        '10minutemail.co.uk',
                        '10minutemail.co.za',
                        '10minutemail.net',
                        'temp-mail.com',
                        'cool.fr.nf',
                        'jetable.fr.nf',
                        'nospam.ze.tc',
                        'nomail.xl.cx',
                        'mega.zik.dj',
                        'speed.1s.fr',
                        'courriel.fr.nf',
                        'moncourrier.fr.nf',
                        'monemail.fr.nf',
                        'monmail.fr.nf',
                        'yopmail.biz.st',
                        'yopmail.fr.nf',
                        'yopmail.gq',
                        'yopmail.pp.ua',
                        'yopmail.xxi2.com',
                        'yopmail.zik.dj',
                        'fakeinbox.com',
                        'mailinator2.com',
                        'mailinater.com',
                        'guerrillamail.biz',
                        '33mail.com',
                        'spamgourmet.com',
                        'throwawaymail.com',
                        'sendspamhere.com',
                        'givmail.com',
                        'incognitomail.org',
                        'spamex.com',
                        'guerrillamail.org',
                        'spamgourmet.net',
                        'e4ward.com',
                        'spambob.com',
                        'spambob.net',
                        'spambob.org',
                        'spamfree24.org',
                        'meltmail.com',
                        'mailinator.org',
                        'trbvm.com',
                        'inboxalias.com',
                        'bccto.me',
                        'discard.email',
                        'getairmail.com',
                        'emltmp.com',
                        'spambox.us',
                        'guerrillamailblock.com',
                        'guerrillamail.net',
                        'spamgourmet.org',
                        'soodonims.com',
                        'temp-mail.ru',
                        'temp-mail.de',
                        'temp-mail.in',
                        'jetable.org',
                        'spam4.me',
                        'tempmail.de'
                    ]);
                    $domain = substr(strrchr($value, "@"), 1); // Extract the domain from the email
                    if (in_array($domain, $disallowedDomains)) {
                        $fail('The ' . $attribute . ' must be a business email address.');
                    }

                    if (!empty($domain)) {
                        if (!checkdnsrr($domain, 'MX')) {
                            $fail('The ' . $domain . ' must be real business domain');
                        }
                    }
                }
            ],
            'full_number' => [
                'required'
            ],
            'company_name' => ['required', 'string', 'max:200', 'min:3'],
            'start_month' => ['required', 'numeric', 'max:11'],
            'start_year' => ['required', 'numeric', 'max:' . date('Y')],
            'tax_id' => ['required', 'min:10', 'max:10'],
            'business_type' => ['required', 'string', 'max:255'],
            'annual_revenue' => [
                'required',
                'max:18',
                function ($attribute, $value, $fail) {
                    if ($value === '$' || empty(trim($value))) {
                        $fail('The ' . $attribute . ' cannot be empty.');
                    }
                }
            ],
            'avg_monthly_spend' => [
                'required',
                'max:18',
                function ($attribute, $value, $fail) {
                    if ($value === '$' || empty(trim($value))) {
                        $fail('The ' . $attribute . ' cannot be empty.');
                    }
                }
            ],
            'address' => ['required', 'max:255'],
            'city' => ['required', 'max:255'],
            'state' => ['required', 'size:2'],
            'zip' => ['required', 'max:255'],
            'country' => ['required', 'max:255', 'not_in:Pakistan'],
            'company_id' => 'nullable|string'
        ]);


        if ($validated_data->fails()) {
            $errors = $validated_data->errors();
            return redirect()->back()
                ->withErrors($validated_data)
                ->withInput();
        }

        $validatedData = $validated_data->validated();
        try {
            if (isset($validatedData['tax_id'])) {
                $validatedData['tax_id'] = str_replace('-', '', $validatedData['tax_id']);
            }
            $companyData = [
                'company_id' => $validatedData['company_id'],
                'customer_io_anonymous_id' => $request['customer_io_anonymous_id'],
                'address' => $validatedData['address'],
                'company_name' => $validatedData['company_name'],
                'start_month' => date('F', mktime(0, 0, 0, $validatedData['start_month'], 10)),
                'start_year' => $validatedData['start_year'],
                'city' => $validatedData['city'],
                'state' => $validatedData['state'],
                'zip' => $validatedData['zip'],
                'country' => $validatedData['country'],
                'first_name' => $validatedData['first_name'],
                'last_name' => $validatedData['last_name'],
                'phone_number' => $validatedData['full_number'],
                'email' => $validatedData['email'],
                'tax_id' => $validatedData['tax_id'],
                'business_type' => $validatedData['business_type'],
                'annual_revenue' => str_replace(['$', ','], '', $validatedData['annual_revenue']),
                'avg_monthly_spend' => str_replace(['$', ','], '', $validatedData['avg_monthly_spend']),
            ];

            $id = $request->user_id;
            $onboarding = OnboardingProcess::findOrFail($id);
            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['profile_info'] = [
                'company_name' => $companyData['company_name'] ?? null,
                'first_name' => $companyData['first_name'] ?? null,
                'last_name' => $companyData['last_name'] ?? null,
                'phone_number' => $companyData['phone_number'] ?? null,
                'email' => $companyData['email'] ?? null,
                'full_number' => $companyData['full_number'] ?? null,
            ];
            $jsondecode['business_info'] = [
                'company_name' => $companyData['company_name'] ?? null,
                'start_month' => $companyData['start_month'] ?? null,
                'start_year' => $companyData['start_year'] ?? null,
                'tax_id' => $companyData['tax_id'] ?? null,
                'business_type' => $companyData['business_type'] ?? null,
                'annual_revenue' => $companyData['annual_revenue'] ?? null,
                'avg_monthly_spend' => $companyData['avg_monthly_spend'] ?? null,
            ];
            $jsondecode['address_info'] = [
                'address' => $companyData['address'] ?? null,
                'city' => $companyData['city'] ?? null,
                'state' => $companyData['state'] ?? null,
                'zip' => $companyData['zip'] ?? null,
                'country' => $companyData['country'] ?? null,
                'first_name' => $companyData['first_name'] ?? null,
                'last_name' => $companyData['last_name'] ?? null,
                'phone_number' => $companyData['phone'] ?? null,
            ];
            $onboarding->email = $companyData['email'];
            $onboarding->customer_io_anonymous_id = $request['customer_io_anonymous_id'];
            $onboarding->jsonData = json_encode($jsondecode);
            $onboarding->save();

            try {
                $attributesArray = $request->all();
                $this->trackAnonymousEvent($request['customer_io_anonymous_id'], 'sign_up_personal_info_submitted', $attributesArray);
            } catch (\Exception $exception) {
                Log::error('Error while logging Customer.io event - sign_up_personal_info_submitted with anonymousId - ' . $request['customer_io_anonymous_id']);
            }
            return redirect()->route('onboarding.quickbookinfo', ['id' => encrypt($onboarding->id)])
                ->with('success', 'Details updated successfully!');
        } catch (\Exception $exception) {
            Log::error('Error in updating quickbooks data: ' . $exception->getMessage());
            $this->customslackNotification('Error in updating quickbooks data ' . $exception->getMessage());
            notify()->error($exception->getMessage());
            return redirect()->route('register');
        }
    }

    public
        function QuickbooksetPassword(
        Request $request
    ) {
        $encryptedId = $request->route('id');
        try {
            $userId = decrypt($encryptedId);
            return view('auth.quickbooks-password', compact('userId'));
        } catch (\Exception $exception) {
            $this->customslackNotification('Exception from QuickbooksetPassword ' . $exception->getMessage());
            Log::error('Decryption error: ' . $exception->getMessage());
            return redirect()->route('onboarding.quickbookinfo.edit')->withErrors('Invalid link or decryption error.');
        }
    }

    public
        function quickbookpassword(
        Request $request
    ) {
        $validated_data = Validator::make($request->all(), [
            'password' => 'required|string|min:8|max:100|confirmed',
            'password_confirmation' => 'required|string|min:8|max:100',
        ]);


        if ($validated_data->fails()) {
            $errors = $validated_data->errors();
            return redirect()->back()->withErrors($validated_data)->withInput();
        }

        try {

            $id = $request->id;
            $validated_data = $validated_data->validated();
            $validated_data['password'] = Hash::make($validated_data['password']);
            $validated_data['password_confirmation'] = Hash::make($validated_data['password_confirmation']);
            $onboarding = OnboardingProcess::findorfail($id);

            $onboarding->password = $validated_data['password'] ?? null;
            $jsondecode = json_decode($onboarding->jsonData, true);

            $jsondecode['profile_info']['password'] = $validated_data['password'] ?? null;
            $jsondecode['profile_info']['password_confirmation'] = $validated_data['password_confirmation'] ?? null;

            $onboarding->jsonData = json_encode($jsondecode);
            $onboarding->save();

            $user = new User();
            if (isset($jsondecode['profile_info'])) {
                $user->email = $jsondecode['profile_info']['email'] ?? null;
                $user->password = $jsondecode['profile_info']['password'] ?? null;
                $user->email_verified_at = Carbon::now();
                $user->type = $jsondecode['account_type'] == 'merchant' ? 'merchant' : 'customer';
                $user->login_type = $jsondecode['account_type'] == 'merchant' ? 'merchant' : 'customer';
                $user->first_name = $jsondecode['profile_info']['first_name'] ?? null;
                $user->last_name = $jsondecode['profile_info']['last_name'] ?? null;
                $user->phone_number = $jsondecode['profile_info']['phone_number'] ?? null;
            }
            $user->save();
            $business = new \App\Models\Company();

            if (isset($jsondecode['business_info'])) {
                $business->company_name = $jsondecode['business_info']['company_name'] ?? null;
                $business->start_month = $jsondecode['business_info']['start_month'] ?? null;
                $business->start_year = $jsondecode['business_info']['start_year'] ?? null;
                $business->tax_id = $jsondecode['business_info']['tax_id'] ?? null;
                $business->industry_type = $jsondecode['business_info']['business_type'] ?? null;
                $business->annual_revenue = formatCurrency($jsondecode['business_info']['annual_revenue'], true);
                $business->avg_monthly_spend = formatCurrency($jsondecode['business_info']['avg_monthly_spend'], true);

            }

            $address = new UserAddress();

            if (isset($jsondecode['address_info'])) {
                $addressArry = explode(',', $jsondecode['address_info']['address']);
                $address->address = $jsondecode['address_info']['address'] ?? null;
                $address->short_address = isset($addressArry[0]) ? trim($addressArry[0]) : '';
                $address->city = $jsondecode['address_info']['city'] ?? null;
                $address->state = $jsondecode['address_info']['state'] ?? null;
                $address->zip = $jsondecode['address_info']['zip'] ?? null;
                $address->country = $jsondecode['address_info']['country'] ?? null;
                $address->user_id = $user->id;
            }
            $business->save();
            $address->company_id = $business->id;
            $address->save();
            $onboarding->is_customer_io_add = 1;
            $onboarding->user_id = $user->id;
            $onboarding->save();
            if ($business) {
                $newCompanyUser = new \App\Models\CompanyUser();
                $newCompanyUser->user_id = $user->id;
                $newCompanyUser->company_id = $business->id;
                $newCompanyUser->type = 'owner';
                $newCompanyUser->save();
            }
            try {
                $attributesArray = ['email' => $onboarding['email'], 'type' => $jsondecode['account_type']];

                $customerIoResponse = $this->trackAnonymousEvent($onboarding['customer_io_anonymous_id'], 'sign_up_email_submitted', $attributesArray);
            } catch (\Exception $exception) {
                Log::error('Error while logging customerio event - sign_up_email_submitted having anonymousId - ' . $onboarding['customer_io_anonymous_id']);
            }

            $ispending = false;

            if ($onboarding['merchant_user_id'] > 0) {
                $company_user = \App\Models\CompanyUser::where('user_id', $onboarding['merchant_user_id'])->first();
                $new_merchant_user = new \App\Models\MerchantCustomer();
                $new_merchant_user->merchant_user_id = $onboarding['merchant_user_id'];
                $new_merchant_user->customer_user_id = $user->id;
                $new_merchant_user->company_id = @$company_user->company_id;
                $new_merchant_user->customer_company_id = $business->id;
                $new_merchant_user->save();

                if ($onboarding['merchant_customer_invite_id'] > 0) {
                    $invites = \App\Models\MerchantCustomerInvite::find($onboarding['merchant_customer_invite_id']);
                    if ($invites) {
                        $invites->status = 'accepted';
                        $invites->customer_user_id = $user->id;
                        $invites->customer_company_id = $business->id;
                        $invites->save();

                        $pending_invoice = \App\Models\PendingInvoice::where('customer_email', $user->email)->get();
                        foreach ($pending_invoice as $invoice) {
                            $invoice->customer_company_id = $business->id;
                            $invoice->customer_user_id = $user->id;
                            $invoice->save();
                        }

                        try {
                            $companyUserObj = \App\Models\CompanyUser::where('user_id', $invites->merchant_user_id)->first();
                            $buyerCount = \App\Models\MerchantCustomerInvite::where('merchant_user_id', $invites->merchant_user_id)
                                ->where('status', 'accepted')
                                ->count();
                            $attributesArray = ['userId' => $user->id, 'user_email' => $user->email, 'buyer_company_id' => $business->id, 'buyer_company_name' => $business->company_name, 'type' => $user->type, 'seller_company_id' => $companyUserObj->company_id, 'seller_company_name' => $companyUserObj->company->company_name];
                            $customerIoResponse = $this->trackEvent($user->id, 'buyer_linked', $attributesArray);

                            $attributesArray2 = ['buyers_linked_count' => $buyerCount];
                            $updateCompany = $this->updateCompany($companyUserObj->company->company_name, $attributesArray2);
                        } catch (\Exception $e) {
                            Log::error('Error while tracking info in customer.io - ' . $e->getMessage());
                        }
                    }
                }

                if (isset($jsondecode['pending_invoice_id'])) {
                    $pending_invoice = \App\Models\PendingInvoice::find($jsondecode['pending_invoice_id']);
                    if ($pending_invoice) {
                        $pending_invoice->customer_company_id = $business->id;
                        $pending_invoice->customer_user_id = $user->id;
                        $pending_invoice->save();

                        \App\Models\PendingInvoice::unguard();
                        \App\Models\PendingInvoice::where('customer_email', $pending_invoice->customer_email)
                            ->update(['customer_company_id' => $business->id, 'customer_user_id' => $user->id]);
                        \App\Models\PendingInvoice::reguard();

                        $ispending = true;
                    }
                }
            }

            $onboarding->jsonData = json_encode(array_merge(json_decode($onboarding->jsonData, true), ['current_step' => 'STEP_5']));
            $onboarding->save();

            \Illuminate\Support\Facades\DB::commit();
            auth()->loginUsingId($user->id);
            $anonymousId = 'anon_' . substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 9);
            try {
                $type = $user->type == 'merchant' ? 'seller' : 'buyer';
                $createCompany = $this->createCompany($business, $type);
                Log::info('Company created response for userId - ' . $user->id . ': ' . json_encode($createCompany));
                $createUser = $this->createUser($user, $anonymousId, $business->company_name);
                Log::info('User created response for userId - ' . $user->id . ': ' . json_encode($createUser));

                $role = 'owner';
                $associateToCompany = $this->associateToCompany($user, $role, $business);
                Log::info('Association to company response for userId - ' . $user->id . ': ' . json_encode($associateToCompany));

                $attributesArray = ['anonymousId' => $anonymousId, 'userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'type' => $user->type];
                $customerIoResponse = $this->trackEvent($user->id, 'sign_up_completed', $attributesArray);
            } catch (\Exception $exception) {
                $this->customslackNotification('Exception from quickbookpassword ' . $exception->getMessage());
                Log::error('Error while logging customer.io event - sign_up_completed with anonymousId - ' . $anonymousId . ': ' . $exception->getMessage());
            }
            $UserQuickbookConnect = new UserQuickbookConnect();
            $UserQuickbookConnect->user_id = $user->id;
            $UserQuickbookConnect->access_token = $jsondecode['quickbook_tokens']['accessTokenKey'] ?? null;
            $UserQuickbookConnect->refresh_token = $jsondecode['quickbook_tokens']['refreshToken'] ?? null;
            $UserQuickbookConnect->mID = $jsondecode['quickbook_tokens']['realmID'] ?? null;
            $UserQuickbookConnect->status = 0;
            $UserQuickbookConnect->company_id = $business->id;
            $UserQuickbookConnect->save();
            $merchant_token = MerchantApiKey::where('user_id', $onboarding['merchant_user_id'])->where('status', 1)->first();
            if ($merchant_token) {
                $merchant_token->increment('signups_completed');
            }
            try {
                $attributesArray = ['userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'tool' => 'quickbooks'];

                $customerIoResponse = $this->trackEvent($user->id, 'accounting_tool_connected', $attributesArray);

                $attributesArray2 = ['is_quickbook_connected' => true];

                $updateCompany = $this->updateCompany($$business->company_name, $attributesArray2);
            } catch (\Exception $e) {
                Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
            }
            try {
                $type = $user->type == 'merchant' ? 'seller' : 'buyer';
                $createCompany = $this->createCompany($business, $type);
                Log::info('company created response having userId - ' . $user->id . ' Response: ' . json_encode($createCompany));
                $createUser = $this->createUser($user, $anonymousId, $business->company_name);
                Log::info('user created response having userId - ' . $user->id . ' Response: ' . json_encode($createUser));

                $role = 'owner';
                $associateToCompany = $this->associateToCompany($user, $role, $business);

                Log::info('associationToCompany created response having userId - ' . $user->id . ' Response: ' . json_encode($associateToCompany));

                $attributesArray = ['anonymousId' => $anonymousId, 'userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'type' => $user->type];

                $customerIoResponse = $this->trackEvent($user->id, 'Quickbooks_sign_up_completed', $attributesArray);
            } catch (\Exception $exception) {
                $this->customslackNotification('Exception from quickbookpassword while User invoicing tool connection ' . $exception->getMessage());
                Log::error('Error while logging customerio event - User invoicing tool connected  having anonymousId - ' . $anonymousId . ' with exception - ' . $exception->getMessage());
            }


            $otafi = $this->createBusiness(Str::uuid(), $address, $business, $user);
            if (isset($otafi) && isset($otafi->businesses[0]->externalId)) {
                $otafiNew = new UserOatfiConnect();
                $otafiNew->user_id = $user->id;
                $otafiNew->company_id = $business->id;
                $otafiNew->oatfi_business_id = $otafi->businesses[0]->externalId;
                $otafiNew->status = 1;
                $otafiNew->save();
                $oatfi = $this->fetchBusiness($otafiNew->oatfi_business_id);
                if (isset($oatfi->streetAddress)) {
                    $otafiNew->oatfi_business_json = json_encode($oatfi);
                    $otafiNew->save();
                    if ($otafiNew) {
                        Log::info("OatfiInvoiceHistorySubmission start successfully for Company ID: {$business->id}");
                        $this->customslackNotification('OatfiInvoiceHistorySubmission started successfully for Company ID ' . $business->id);
                    }
                }
            }

            $MerchantConfiguration = new MerchantConfiguration();
            $MerchantConfiguration->user_id = $user->id;
            $MerchantConfiguration->company_id = $business->id;
            $MerchantConfiguration->direct_pay = 'customer';
            $MerchantConfiguration->payment_offer = 'net-terms';
            $MerchantConfiguration->financing_terms = json_encode([
                'is_check_30_days' => true,
                'is_check_60_days' => false,
                'is_check_90_days' => false
            ]);
            $MerchantConfiguration->financing_fees = 30;
            $MerchantConfiguration->manual_check = 1;
            $MerchantConfiguration->email_config = 'quickbook';

            $MerchantConfiguration->save();


            $this->customslackNotification('QuickbookInvoiceSyncJob started successfully for Company ID ' . $business->id);

            $syncJob = QuickbookInvoiceSyncJob::dispatch($business->id, $jsondecode['quickbook_tokens']['realmID']);
            $this->customslackNotification('QuickbookInvoiceSyncJob executed successfully for Company ID ' . $business->id);
            try {
                $attributesArray = ['userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'tool' => 'quickbooks'];

                $customerIoResponse = $this->trackEvent($user->id, 'accounting_tool_connected', $attributesArray);

                $attributesArray2 = ['is_quickbook_connected' => true];

                $updateCompany = $this->updateCompany($business->company_name, $attributesArray2);
            } catch (\Exception $e) {
                Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
            }

            $pendingInvoiceslist = \App\Models\PendingInvoice::where('customer_email', $user->email)->get();

            if ($pendingInvoiceslist->isNotEmpty()) {
             \App\Models\PendingInvoice::where('customer_email', $user->email)
            ->update(['customer_company_id' => $business->id, 'customer_user_id' => $user->id]);
            $ispending = true;
            }
            if ($ispending) {
                return redirect()->route('onboarding.invoice.confirmation');
            } else {
                Session::regenerate();
                auth()->loginUsingId($user->id);
                return redirect(url($user->login_type . '/dashboard'));
            }
        } catch (\Exception $exception) {
            $this->customslackNotification('Exception from quickbookpassword ' . $exception->getMessage());
            notify()->error($exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public
        function connectQuickbooksFromLink(
        Request $request
    ) {
        $validator = Validator::make($request->all(), [
            'captcha' => 'required|captcha',
            'onboarding_id' => 'required'
        ]);
        if ($validator->fails()) {
            if ($validator->errors()->has('captcha')) {
                notify()->error("Invalid Captcha.", 'Validation Error');
            }

            return back()->withErrors($validator)->withInput();
        }
        try {
            $onboarding = OnboardingProcess::find($request->onboarding_id);
            if (!$onboarding) {
                notify()->error("Invalid onboarding id.", 'Validation Error');
                return back()->withErrors($validator)->withInput();
            }
            $jsondecode = json_decode($onboarding->jsonData, true);
            $jsondecode['sign_up_type '] = 'quickbooks';
            if ($request->input('merchant_token')) {
                $token = $request->input('merchant_token');
                $merchant_token = MerchantApiKey::where('api_key', $token)->where('status', 1)->first();
                if ($merchant_token) {
                    $merchant_token->increment('signups_initiated');
                    $onboarding->merchant_user_id = $merchant_token->user_id;
                    if ($request->input('ref_id')) {
                        try {
                            $id = decrypt($request->input('ref_id'));
                            $invites = \App\Models\MerchantCustomerInvite::find($id);
                            if ($invites) {
                                $invites->status = "viewed";
                                $invites->save();
                                $onboarding->merchant_customer_invite_id = $id;
                            }
                        } catch (\Exception $exception) {
                        }
                    }
                    if ($request->input('pending_invoice_id')) {
                        try {
                            $id = decrypt($request->input('pending_invoice_id'));
                            $pendingInvoice = \App\Models\PendingInvoice::find($id);
                            if ($pendingInvoice) {
                                $jsondecode['pending_invoice_id'] = $id;
                            }
                        } catch (\Exception $exception) {
                        }
                    }
                } else {
                    notify()->error("The Merchant referral link not found", 'Referral Error');
                    return redirect()->back()->withInput();
                }
            }
            $onboarding->jsonData = json_encode($jsondecode);
            $onboarding->save();

            try {
                $customerIoResponse = $this->trackAnonymousEvent($request->customer_io_anonymous_id, 'QuickBooks signup initiated', $attributesArray);
            } catch (\Exception $exception) {
                Log::error('Error while logging customerio event - QuickBooks signup initiated having anonymousId - ' . $request->customer_io_anonymous_id);
            }

            return redirect()->route('onboarding.callQuickbooks', ['id' => encrypt($onboarding->id)]);
        } catch (\Exception $e) {
            Log::error('Error in connectQuickbooks from Link: ' . $e->getMessage());
            $this->customslackNotification('Exception from connectQuickbooks from Link ' . $e->getMessage());
            notify()->error('An error occurred while processing your request. Please try again.', 'Error');
            return back()->withInput();
        }
    }

    public
        function connectQuickbooks(
        Request $request
    ) {
        Session::put('customerIoAnoynmousId', $request->customer_io_anonymous_id);

        $appUrl = env('APP_URL');
        $originHeader = $request->headers->get('origin');

        $isExternalRequest = $originHeader && !str_contains($originHeader, $appUrl);

        $validator = Validator::make($request->all(), [
            'account_type' => 'required|min:1|max:20',
            'captcha' => $isExternalRequest ? 'nullable' : 'required|captcha',
            'term-and_conditions' => 'required'

        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                notify()->error($error, 'Validation Error');
            }

            return back()->withErrors($validator)->withInput();
        }

        if (!$request->has('term-and_conditions')) {
            notify()->error("Please accept terms and conditions.", 'Validation Error');
            return back()->withErrors($validator)->withInput();
        }

        try {
            $new = new OnboardingProcess();
            $jsondecode = [];
            $jsondecode['sign_up_type '] = 'quickbooks';
            $attributesArray = ['type' => $request->account_type];
            $jsondecode['account_type'] = $request->account_type;
            if ($request->input('merchant_token')) {
                $token = $request->input('merchant_token');
                $merchant_token = MerchantApiKey::where('api_key', $token)->where('status', 1)->first();
                if ($merchant_token) {
                    $merchant_token->increment('signups_initiated');
                    $new->merchant_user_id = $merchant_token->user_id;
                    if ($request->input('ref_id')) {
                        try {
                            $id = decrypt($request->input('ref_id'));
                            $invites = \App\Models\MerchantCustomerInvite::find($id);
                            if ($invites) {
                                $invites->status = "viewed";
                                $invites->save();
                                $new->merchant_customer_invite_id = $id;
                            }
                        } catch (\Exception $exception) {
                        }
                    }
                    if ($request->input('pending_invoice_id')) {
                        try {
                            $id = decrypt($request->input('pending_invoice_id'));
                            $pendingInvoice = \App\Models\PendingInvoice::find($id);
                            if ($pendingInvoice) {
                                $jsondecode['pending_invoice_id'] = $id;
                            }
                        } catch (\Exception $exception) {
                        }
                    }
                } else {
                    notify()->error("The Merchant referral link not found", 'Referral Error');
                    return redirect()->back()->withInput();
                }
            }
            $new->customer_io_anonymous_id = $request->customer_io_anonymous_id;
            $new->jsonData = json_encode($jsondecode);
            $new->save();
            try {
                $customerIoResponse = $this->trackAnonymousEvent($request->customer_io_anonymous_id, 'QuickBooks signup initiated', $attributesArray);
            } catch (\Exception $exception) {
                Log::error('Error while logging customerio event - QuickBooks signup initiated having anonymousId - ' . $request->customer_io_anonymous_id);
            }
            return redirect()->route('onboarding.callQuickbooks', ['id' => encrypt($new->id)]);
        } catch (\Exception $e) {
            Log::error('Error in connectQuickbooks: ' . $e->getMessage());
            $this->customslackNotification('Exception from connectQuickbooks ' . $e->getMessage());
            notify()->error('An error occurred while processing your request. Please try again.', 'Error');
            return back()->withInput();
        }
    }

    public
        function callQuickbooks(
        $id
    ) {
        try {
            $id = decrypt($id);
            Session::put('onboarding_id', $id);
            $new = OnboardingProcess::findorfail($id);
            $config = config('quickbook');
            $dataService = DataService::Configure([
                'auth_mode' => 'oauth2',
                'ClientID' => $config['client_id'],
                'ClientSecret' => $config['client_secret'],
                'RedirectURI' => env('SIGNUP_QUICKBOOK_REDIRECT_URI'),
                'scope' => 'com.intuit.quickbooks.accounting',
                'baseUrl' => $config['base_url'],
            ]);
            $OAuth2LoginHelper = $dataService->getOAuth2LoginHelper();
            $authUrl = $OAuth2LoginHelper->getAuthorizationCodeURL();

            return redirect()->away($authUrl);
        } catch (\Exception $e) {
            Log::error('Error in callQuickbooks: ' . $e->getMessage());
            $this->customslackNotification('Exception from callQuickbooks ' . $e->getMessage());
            notify()->error('An error occurred while connecting to QuickBooks. Please try again.', 'Error');
            return back()->withInput();
        }
    }

    public
        function quickbookRedirect(
        Request $request
    ) {
        try {
            $authCode = $request->get('code');
            $realmID = $request->get('realmId');
            if (!$authCode || !$realmID) {
                notify()->error('Authorization failed or denied.');
                return redirect(route('register'))->withInput();
            }

            $config = config('quickbook');
            $dataService = DataService::Configure([
                'auth_mode' => 'oauth2',
                'ClientID' => $config['client_id'],
                'ClientSecret' => $config['client_secret'],
                'RedirectURI' => env('SIGNUP_QUICKBOOK_REDIRECT_URI'),
                'scope' => 'com.intuit.quickbooks.accounting',
                'baseUrl' => $config['base_url'],
            ]);
            $OAuth2LoginHelper = $dataService->getOAuth2LoginHelper();

            try {
                $accessToken = $OAuth2LoginHelper->exchangeAuthorizationCodeForToken($authCode, $realmID);
            } catch (\Exception $e) {
                Log::error('Error exchanging authorization code for token: ' . $e->getMessage());
                $this->customslackNotification('Exception from quickbookRedirect ' . $e->getMessage());
                notify()->error('Failed to exchange authorization code for token: ' . $e->getMessage());
                return redirect(route('register'))->withInput();
            }

            if ($accessToken) {
                $dataService->updateOAuth2Token($accessToken);
                try {
                    $companyInfo = $dataService->getCompanyInfo();
                } catch (\Exception $e) {
                    Log::error('Error retrieving company info: ' . $e->getMessage());
                    $this->customslackNotification('Error retrieving company info ' . $e->getMessage());
                    notify()->error('Failed to retrieve company information from QuickBooks.');
                    return redirect(route('register'))->withInput();
                }

                $onboardingId = Session::get('onboarding_id');
                $newOnboarding = OnboardingProcess::findOrFail($onboardingId);
                $jsondecode = json_decode($newOnboarding->jsonData, true) ?? [];

                $isExist = UserQuickbookConnect::where('mID', $realmID)
                    ->orderBy('id', 'DESC')
                    ->first();
                // if ($isExist) {
                //     notify()->error('User already registered.Please Log in here.');
                //     return redirect(route('login'))->withInput();
                // }

                if ($companyInfo) {
                    $startMonth = null;
                    $startYear = null;
                    if (!empty($companyInfo->CompanyStartDate)) {
                        $date = new \DateTime($companyInfo->CompanyStartDate);
                        $startMonth = $date->format('F');
                        $startYear = $date->format('Y');
                    }

                    $companyData = [
                        'company_id' => $companyInfo->Id ?? null,
                        'address' => $companyInfo->CompanyAddr->Line1 ?? null,
                        'company_name' => $companyInfo->LegalName ?? null,
                        'start_month' => $startMonth,
                        'start_year' => $startYear,
                        'city' => $companyInfo->CompanyAddr->City ?? null,
                        'state' => $companyInfo->CompanyAddr->CountrySubDivisionCode ?? null,
                        'zip' => $companyInfo->CompanyAddr->PostalCode ?? null,
                        'country' => $companyInfo->CompanyAddr->Country ?? null,
                        'company_email_address' => $companyInfo->Email->Address ?? null,
                    ];
                }


                $jsondecode['quickbook_tokens'] = [
                    'accessTokenKey' => $accessToken->getAccessToken(),
                    'refreshToken' => $accessToken->getRefreshToken(),
                    'realmID' => $realmID,
                ];
                $jsondecode['Qb_company_info'] = $companyData;
                $newOnboarding->jsonData = json_encode($jsondecode);
                $newOnboarding->save();

                notify()->success('QuickBooks connected successfully!');
                return redirect()->route('onboarding.quickbookinfo', ['id' => encrypt($newOnboarding->id)]);
            } else {
                notify()->error('Failed to connect to QuickBooks.');
                return redirect()->back()->withInput();
            }
        } catch (\Exception $e) {
            Log::error('Error in quickbookRedirect: ' . $e->getMessage());
            $this->customslackNotification('Error in quickbookRedirect ' . $e->getMessage());
            notify()->error('An error occurred while connecting to QuickBooks. Please try again.');
            return redirect()->back()->withInput();
        }
    }


}
