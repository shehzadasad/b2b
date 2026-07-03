<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;


trait CustomerIo
{

    public function createCompany($business,$type)
    {
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));
        
            $attributes = array(
                "company_id" => $business->id,
                "name" => $business->company_name,
                "created_at" => $business->created_at->timestamp,
                "website" => @$business->website,
                "industry_type" => @$business->industry_type,
                "start_month" => $business->start_month,
                "start_year" => $business->start_year,
                "tax_id" => @$business->tax_id,
                "annual_revenue" => $business->annual_revenue,
                "avg_monthly_spend" => $business->avg_monthly_spend,
                "short_address" => @$business->addressSingle->short_address,
                "address" => @$business->addressSingle->address,
                "city" => @$business->addressSingle->city,
                "state" => @$business->addressSingle->state,
                "zip" => @$business->addressSingle->zip,
                "country" => @$business->addressSingle->country,
                "type"=>@$type
            );

            // Remove null values
            $attributes = array_filter($attributes, function($value) {
                return $value !== null;
            });


            $data = array(
                "type" => "object",
                "identifiers" => array(
                    "object_type_id" => "1", // 1 is for company type
                    "object_id" => $business->company_name
                ),
                "action" => "identify",
                "attributes" => $attributes
            );

            $jsonData = json_encode($data);


            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            Log::info('customer io response while creating/updating company - '.$response);

            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);


            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function updateCompany($companyId,$attributesArray){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $attributes = array(

            );

            // Remove null values
            $attributes = array_filter($attributes, function($value) {
                return $value !== null;
            });


            $data = array(
                "type" => "object",
                "identifiers" => array(
                    "object_type_id" => "1", // 1 is for company type
                    "object_id" => $companyId
                ),
                "action" => "identify",
                "attributes" => $attributesArray
            );

            $jsonData = json_encode($data);


            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);


            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function createUser($user,$anonymousId=null,$companyName=null){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $data = array(
                "type" => "person",
                "identifiers" => array(
                    "id" => $user->id
                ),
                "action" => "identify",
                "attributes" => array(
                    "created_at" => $user->created_at->timestamp,
                    "email" => $user->email,
                    "phone_number" => @$user->phone_number,
                    "first_name" => $user->first_name,
                    "last_name" => $user->last_name,
                    "gender" => @$user->gender,
                    "anonymous_id" => @$anonymousId,
                    "company_id" => $user->company_id,
                    "company_name" => @$companyName
                )
            );

            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            Log::info('customer io response while creating/updating user - '.$response);


            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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
    public function createUserPendingOnboarding($user){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $jsondata = json_decode($user->jsonData);

            $data = array(
                "type" => "person",
                "identifiers" => array(
                    "email" => $user->email
                ),
                "action" => "identify",
                "attributes" => array(
                    "created_at" => $user->created_at->timestamp,
                    "email" => $user->email,
                    "phone_number" => @$jsondata->profile_info->full_number,
                    "first_name" => @$jsondata->profile_info->first_name,
                    "last_name" => @$jsondata->profile_info->last_name,
                    "gender" => @$user->gender,
                    "anonymous_id" => $user->customer_io_anonymous_id,
                    "status"=>"pending"
                )
            );

            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function associateToCompany($user,$role,$business){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $data = array(
                "type" => "object",
                "identifiers" => array(
                    "object_type_id" => "1",
                    "object_id" => $business->company_name
                ),
                "action" => "add_relationships",
                "cio_relationships" => array(
                    array(
                        "identifiers" => array(
                            "id" => $user->id // User's ID
                        ),"relationship_attributes" => array(
                            "role" => $role // Add the attribute for the relationship
                        )
                    )
                )
            );


            $jsonData = json_encode($data);
            //dd($jsonData);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            Log::info('customer io response while associating user to company - '.$response);


            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function trackEvent($userId,$event,$attributesArray){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $currentUnixTime = time();

            $data = [
                "type" => "person",
                "identifiers" => [
                    "id" => $userId
                ],
                "action" => 'event',
                "name" => $event,
                "timestamp" => $currentUnixTime
            ];


            // Check if $attributesArray is not empty and not null
            if (!empty($attributesArray)) {
                if ($event === 'pending_invoice_created' && isset($attributesArray['invoice_details'])) {
                    $invoiceDetails = $attributesArray['invoice_details'];
                    unset($attributesArray['invoice_details']); 
                    $attributesArray = array_merge($attributesArray, $invoiceDetails);
                }
                if ($event === 'pending_invoice_created' && isset($attributesArray['json_data'])) {
                    $jsonData = json_decode($attributesArray['json_data'], true);
            
                    if (is_array($jsonData)) {
                        $attributesArray['invoice_description'] = $jsonData['description'] ?? null;
                        $attributesArray['due_date'] = $jsonData['due_date'] ?? null;
                        $attributesArray['discount'] = $jsonData['discount'] ?? [];
                        $attributesArray['tax'] = $jsonData['tax'] ?? [];
                        $attributesArray['total'] = $jsonData['total'] ?? null;
                        $attributesArray['durations'] = $jsonData['durations'] ?? null;
                        $attributesArray['merchant_to_pay_finance_fee_duration'] = $jsonData['merchant_to_pay_finance_fee_duration'] ?? null;
                        $attributesArray['direct_payment_fee_by'] = $jsonData['direct_payment_fee_by'] ?? null;
                        unset($attributesArray['json_data']);
                    }
                }
                $data["attributes"] = $attributesArray;

                // Check if 'anonymousId' exists in $attributesArray
                if (array_key_exists('anonymousId', $attributesArray)) {
                    $anonymousId = $attributesArray['anonymousId'];
                    $association = $this->associateAnonymousIdToUser($anonymousId,$userId);
                }
            }
            $jsonData = json_encode($data);
           
            //dd($jsonData);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function associateAnonymousIdToUser($anonymousId,$userId){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $currentUnixTime = time();

            $data = array(
                "type" => "person",
                "primary" => array(
                    "id" => $userId
                ),
                "secondary" => array(
                    "id" => $anonymousId
                ),
                "action" => "merge"
            );


            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);


            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function trackAnonymousPageEvent($anonymousId,$pageName,$attributesArray=null){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $currentUnixTime = time();


            $data = array(
                "type" => "person",
                "identifiers" => array(
                    "anonymous_id" => $anonymousId
                ),
                "action" => "page",
                "name" => $pageName,
                "timestamp" =>$currentUnixTime
            );

            // Check if $attributesArray is not empty and not null
            if (!empty($attributesArray)) {
                $data["attributes"] = $attributesArray;
            }


            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    public function trackAnonymousEvent($anonymousId,$event,$attributesArray){
        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, "https://track.customer.io/api/v2/entity");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(config('customerio.CUSTOMERIO_SITE_ID') . ':' . config('customerio.CUSTOMERIO_API_KEY'))
            ));

            $currentUnixTime = time();


            $data = [
                "type" => "person",
                "identifiers" => [
                    "anonymous_id" => $anonymousId
                ],
                "action" => 'event',
                "name" => $event,
                "timestamp" => $currentUnixTime
            ];

            // Check if $attributesArray is not empty and not null
            if (!empty($attributesArray)) {
                $data["attributes"] = $attributesArray;
            }



            $jsonData = json_encode($data);
            //dd($jsonData);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 300) {
                // HTTP request was successful
                $response = json_decode($response);
                return $response;
            } else {
                // HTTP request failed
                return "HTTP Error: {$httpCode}";
            }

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

    function generateUniqueId() {
        $randomString = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 9);
        return 'anon_' . $randomString;
    }

}
