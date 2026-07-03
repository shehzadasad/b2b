<?php

namespace App\Traits;

trait PlaidConnect
{


    public function generatePlaidLinkToken($user, $unique_id)
    {
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, env('PLAID_URL') . "/link/token/create");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

            $data = array(
                'client_id' => env('PLAID_CLIENT_ID'),
                'secret' => env('PLAID_SECRET'),

                "user" => [
                    "client_user_id" => $unique_id,
                    "phone_number" => $user->phone_number??'',
                    "email_address" => $user->email??''
                ],
                "client_name" => env("APP_NAME"),
                "products" => ["transactions"],
                "country_codes" => array("US"),
                "language" => "en",
                "webhook" => env('PLAID_WEBHOOK', route('api.plaid.webhook')),
                "redirect_uri" => env('PLAID_REDIRECT'),
            );

            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                return curl_error($ch);
            } else {
                return json_decode($response);
            }

            curl_close($ch);
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }

    }

    public function removePlaidItem($accessToken)
    {
        try {
            $data = [
                'client_id' => env('PLAID_CLIENT_ID'),
                'secret' => env('PLAID_SECRET'),
                'access_token' => $accessToken,
            ];

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, env('PLAID_URL') . "/item/remove");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                return curl_error($ch);
            } else {
                return json_decode($response);
            }
            curl_close($ch);
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }

    }

    public function exchangePublicTokenForAccessToken($publicToken)
    {

        try {
            $url = env('PLAID_URL') . '/item/public_token/exchange';

            $headers = [
                'Content-Type: application/json',
            ];

            $data = [
                'client_id' => env('PLAID_CLIENT_ID'),
                'secret' => env('PLAID_SECRET'),
                'public_token' => $publicToken
            ];

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                return curl_error($ch);
            } else {
                return json_decode($response);
            }

            curl_close($ch);
        } catch (\Exception $exception) {

        }
    }

    public function getPlaidAccountInfo($accessToken)
    {
        try {
            $url = env('PLAID_URL') . '/auth/get';

            $headers = [
                'Content-Type: application/json',
            ];

            $data = [
                'client_id' => env('PLAID_CLIENT_ID'),
                'secret' => env('PLAID_SECRET'),
                'access_token' => $accessToken
            ];

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                return curl_error($ch);
            } else {
                return json_decode($response);
            }

            curl_close($ch);
        } catch (\Exception $exception) {

        }
    }

    public function updateWebhookUrlPlaid($accessToken)
    {


        try {
            $url = env('PLAID_URL') . '/item/webhook/update';

            $headers = [
                'Content-Type: application/json',
            ];

            $data = [
                'client_id' => env('PLAID_CLIENT_ID'),
                'secret' => env('PLAID_SECRET'),
                'access_token' => $accessToken,
                "webhook" => env('PLAID_WEBHOOK', route('api.plaid.webhook')),
            ];

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                return curl_error($ch);
            } else {
                return json_decode($response);
            }
            curl_close($ch);
        } catch (\Exception $exception) {

        }


    }
}
