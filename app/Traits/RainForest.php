<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait RainForest
{

    public function rain_forest_base_url()
    {
        return env('RAINFOREST_URL', 'https://api.sandbox.rainforestpay.com/v1/');
    }

    public function rain_forest_headers()
    {
        return [
            'Rainforest-Api-Version' => '2024-10-16',
            'accept' => 'application/json',
            'authorization' => 'Bearer ' . env('RAINFOREST_API_KEY'),
            'content-type' => 'application/json',
        ];
    }


    public function rain_forest_create_merchant($company, $user)
    {
        try {
            $client = new \GuzzleHttp\Client();

            $rand = rand(2, 333333);
            $payload = [
                'name' => $company->company_name ?? '',
                'legal_name' => $company->company_name ?? '',
                //                'merchant_type' => $company->industry_type ?? '',
                'email' => $user->email ?? '',
                'phone_number' => $user->phone_number ?? '',
                'average_monthly_volume' => $company->avg_monthly_spend * 100 ?? '',
                'address' => [
                    'address_line_1' => $company->addressSingle->short_address,
                    'city' => $company->addressSingle->city,
                    'state' => $company->addressSingle->state,
                    'postal_code' => $company->addressSingle->zip,
                    //                    'country' => $company->addressSingle->country,
                ],
                'billing_contact' => [
                    'address_line_1' => $company->addressSingle->short_address,
                    'city' => $company->addressSingle->city,
                    'state' => $company->addressSingle->state,
                    'postal_code' => $company->addressSingle->zip,
                    //                    'country' => $company->addressSingle->country,
                ],
                'tax_id_last_4' => lastFourDigits($company->tax_id) ?? null,
                'owner_1' => [
                    'first_name' => $user->first_name ?? '',
                    'last_name' => $user->last_name ?? '',
                    'email' => $user->email ?? '',
                    'phone_number' => $user->phone_number ?? '',
                    'address_line_1' => $company->addressSingle->short_address,
                    'city' => $company->addressSingle->city,
                    'state' => $company->addressSingle->state,
                    'postal_code' => $company->addressSingle->zip,
                    //                    'country' => $company->addressSingle->country,
                ]
            ];

            $response = $client->request('POST', $this->rain_forest_base_url() . 'merchants', [
                'body' => json_encode($payload),
                'headers' => $this->rain_forest_headers(),
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }

    }

    public function rain_forest_session($merchant_id)
    {
        try {

            $client = new \GuzzleHttp\Client();

            $response = $client->request('POST', $this->rain_forest_base_url() . 'sessions', [
                'body' => '{
                    "statements":
                        [
                            {"permissions":["group#merchant_onboarding_component"],
                            "constraints":
                                {
                                "merchant": {
                                    "merchant_id": "' . $merchant_id . '"
                                    }
                                }
                           }
                       ],
                    "ttl":3600
                }',
                'headers' => $this->rain_forest_headers(),
            ]);

            // Check if the response status code is in the 200-299 range
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                // Decode the JSON response
                $responseData = json_decode($response->getBody()->getContents());
                //                $this->session_key = $responseData->data->session_key;
                return $responseData;
            } else {
                // Handle non-successful status codes
                return $response->getBody()->getContents();
            }


        } catch (\Exception $e) {
            // Catch general errors
            return $e->getMessage();
        }

    }

    public function rain_forest_payin_session($merchant_id)
    {
        try {

            $client = new \GuzzleHttp\Client();

            $response = $client->request('POST', $this->rain_forest_base_url() . 'sessions', [
                'body' => '{
                    "statements":
                        [
                            {
                             "permissions":["group#payment_component"],
                             "constraints": {
                                    "merchant": {
                                        "merchant_id": "' . $merchant_id . '"
                                    }
                                }
                           }
                       ],
                    "ttl":3600
                }',
                'headers' => $this->rain_forest_headers(),
            ]);

            // Check if the response status code is in the 200-299 range
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                // Decode the JSON response
                $responseData = json_decode($response->getBody()->getContents());
                //                $this->session_key = $responseData->data->session_key;
                return $responseData;
            } else {
                // Handle non-successful status codes
                return $response->getBody()->getContents();
            }
        } catch (\Exception $e) {
            // Catch general errors
            return $e->getMessage();
        }
    }

    public function rain_forest_payin_receipt_session($payin_id)
    {
        try {

            $client = new \GuzzleHttp\Client();

            $response = $client->request('POST', $this->rain_forest_base_url() . 'sessions', [
                'body' => '{
                    "statements":
                        [
                            {"permissions":["group#payin_receipt_component"],
                            "constraints":
                                {
                                 "payin": {
                                            "payin_id": "' . $payin_id . '"
                                        }
                                }
                           }
                       ],
                    "ttl":3600
                }',
                'headers' => $this->rain_forest_headers(),
            ]);

            // Check if the response status code is in the 200-299 range
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                // Decode the JSON response
                $responseData = json_decode($response->getBody()->getContents());
                //                $this->session_key = $responseData->data->session_key;
                return $responseData;
            } else {
                // Handle non-successful status codes
                return $response->getBody()->getContents();
            }
        } catch (\Exception $e) {
            // Catch general errors
            return $e->getMessage();
        }
    }
    public function rain_forest_payin_reports_session()
    {
        try {

            $client = new \GuzzleHttp\Client();

            $response = $client->request('POST', $this->rain_forest_base_url() . 'sessions', [
                'body' => '{
                    "statements":
                        [
                            {"permissions":["group#payment_report_component"],
                            "constraints":
                                {

                                }
                           }
                       ],
                    "ttl":3600
                }',
                'headers' => $this->rain_forest_headers(),
            ]);

            // Check if the response status code is in the 200-299 range
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                // Decode the JSON response
                $responseData = json_decode($response->getBody()->getContents());
                //                $this->session_key = $responseData->data->session_key;
                return $responseData;
            } else {
                // Handle non-successful status codes
                return $response->getBody()->getContents();
            }
        } catch (\Exception $e) {
            // Catch general errors
            return $e->getMessage();
        }
    }


    public function rain_forest_get_merchant($merchant_id)
    {
        try {
            $client = new \GuzzleHttp\Client();

            $response = $client->request('GET', $this->rain_forest_base_url() . 'merchants/' . $merchant_id, [
                'headers' => $this->rain_forest_headers(),
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }

    }


    public function rain_forest_status_simulate($merchant_id, $applocation_id, $status = "COMPLETED")
    {
        $simulate = array(
            'PROCESSING',
            'COMPLETED',
            'DECLINED',
            'NEEDS_INFORMATION'

        );
        try {
            $client = new \GuzzleHttp\Client();
            $payload = [
                'status' => "$simulate[1]"
                //                'underwriting_review_types' => [$status]
            ];

            $response = $client->request('POST', $this->rain_forest_base_url() . 'merchants/' . $merchant_id . '/applications/' . $applocation_id . '/simulate', [
                'body' => json_encode($payload),
                'headers' => $this->rain_forest_headers(),
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return json_decode($response);
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }

    }

    public function rain_forest_get_all_billing_profiles()
    {
        try {
            $client = new \GuzzleHttp\Client();

            $response = $client->request('GET', $this->rain_forest_base_url() . 'billing_profiles', [
                'headers' => $this->rain_forest_headers(),
            ]);


            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }

    }

    public function rain_for∂est_get_billing_profile($billing_profile_id)
    {
        try {
            $client = new \GuzzleHttp\Client();

            $response = $client->request('GET', $this->rain_forest_base_url() . 'billing_profiles/' . $billing_profile_id, [
                'headers' => $this->rain_forest_headers(),
            ]);


            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }

    }

    public function rain_forest_switch_subscription($merchantId, $billingprofileId)
    {

        try {
            $client = new \GuzzleHttp\Client();

            $response = $client->request('POST', $this->rain_forest_base_url() . 'merchants/' . $merchantId . '/update_billing_profile', [
                'body' => '{"billing_profile_id":"' . $billingprofileId . '"}',
                'headers' => $this->rain_forest_headers(),
            ]);
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }


    }


    public function rain_forest_create_payin_config($merchantId, $amount, $uuid, $currencyCode = "USD")
    {

        try {
            $client = new \GuzzleHttp\Client();

            $payload = [
                'merchant_id' => $merchantId,
                'amount' => round($amount * 100),
                'currency_code' => $currencyCode,
                'idempotency_key' => $uuid
            ];

            $response = $client->request('POST', $this->rain_forest_base_url() . 'payin_configs', [
                'body' => json_encode($payload),
                'headers' => $this->rain_forest_headers(),
            ]);
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }

    }

    public function rain_forst_simulate_payin($merchant_id, $session_id)
    {
        try {
            $client = new \GuzzleHttp\Client();

            $response = $client->request('POST', $this->rain_forest_base_url() . 'merchants/' . $merchant_id . '/simulate_deposit', [
                'headers' => [
                    'accept' => 'application/json',
                    'authorization' => 'Bearer ' . $session_id,
                ],
            ]);
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            error_log('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                error_log('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            error_log('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }
    }

    public function getDepositTRT($deposit_id)
    {
        try {
            $client = new \GuzzleHttp\Client();

            $response = $client->request('GET', $this->rain_forest_base_url() .'deposits/'.$deposit_id.'/activity', [
                'headers' => $this->rain_forest_headers(),
            ]);
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $responseData = json_decode($response->getBody()->getContents());
                return $responseData;
            } else {
                return $response;
            }

        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log request exception
            Log::info('RequestException: ' . $e->getMessage());
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                Log::info('Response: ' . $responseBody);
                return $responseBody;
            }
            return $e->getMessage();
        } catch (\Exception $e) {
            // Log general exceptions
            Log::info('Exception: ' . $e->getMessage());
            return $e->getMessage();
        }
    }


}
