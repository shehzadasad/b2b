<?php

namespace App\Traits;

use App\Models\UserQuickbookConnect;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use App\Traits\QuickbookConnect;

trait OatfiConnect
{
    use QuickbookConnect;
    private function otafiURL()
    {
        return env("OATFI_URL", "https://api.oatfi.com/v2");
    }

    private function otafiHeader()
    {
        $apiKey = env('OATFI_API_KEY');
        // Base64 encode the API Key
        $encodedApiKey = base64_encode($apiKey . ':');
        return
            [
                'Content-Type: application/json',
                'Authorization: Basic ' . $encodedApiKey
            ];
    }

    public function createBusiness($uuid, $address = null, $business, $user)
    {

        if ($user->is_dummy){
           // (new class {use \App\Traits\SlackNotification; })->customslackNotification('SKIP OATFI BUSINESS CREATION PROCESS FOR DUMMY USER  - ' . json_encode($user));
            return null;
        }
        try {
            $zip = cleanZipCode($address->zip);
            // The JSON data
            $data = [
                "businesses" => [
                    [
                        "streetAddress" => $address->short_address ?? null,
                        "city" => $address->city ?? null,
                        "state" => $address->state ?? null,
                        "postalCode" => $zip,
                        "name" => $business->company_name ?? null,
                        "taxId" => $business->tax_id ?? null,
                        "externalId" => $uuid,
                        "contactFirstName" => $user->first_name ?? null,
                        "contactLastName" => $user->last_name ?? null,
                        "contactEmail" => $user->email,
                        "contactPhoneNumber" => $user->phone_number ?? null,
                        "businessStartDateMonth" => isset($business->start_month) ? numberToMonth($business->start_month) : null,
                        "businessStartDateYear" => $business->start_year ?? null,
                        "businessEntityType" => $business->industry_type ?? null,
                        "metadata" => [
                            "avgMonthlySpend" => formatCurrency($business->avg_monthly_spend * 100, true) ?? null,
                            "annualRevenue" => formatCurrency($business->annual_revenue * 100, true) ?? null,
                        ]
                    ]
                ]
            ];


            // JSON encode the data
            $jsonData = json_encode($data);
            // Initialize cURL
            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/business");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            // Execute the request and capture the response
            $response = curl_exec($ch);

            // Check for cURL errors
            if (curl_errno($ch)) {
                curl_error($ch);
            } else {
                // Handle the response
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                return json_decode($response);
            }

            // Close the cURL session
            curl_close($ch);
        }catch (\Exception $exception) {
            (new class {use \App\Traits\SlackNotification; })->customslackNotification('OATFI BUSINESS CREATION PROCESS FOR  - ' . json_encode($data));
            (new class {use \App\Traits\SlackNotification; })->customslackNotification('OATFI BUSINESS CREATION PROCESS ISSUE - ' . $exception->getMessage());
            return null;
        }
    }

    public function fetchBusiness($businessExternalId)
    {


        // Initialize cURL
        $ch = curl_init();

        // Set cURL options for the GET request
        curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/business/" . $businessExternalId);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Execute the request and capture the response
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            return curl_error($ch);
        } else {
            // Handle the response as needed
            return json_decode($response);
        }

        // Close the cURL session
        curl_close($ch);
    }


    public function updateBusinessOfi($company, $data)
    {

        $otfi_company = $company->oatfi_info;
        $external_id = null;
        if ($otfi_company && !empty($otfi_company->oatfi_business_id)) {
            $external_id = $otfi_company->oatfi_business_id;

            $data['externalId'] = $external_id;


            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/business");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/business");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");


            // Execute the request and capture the response
            $response = curl_exec($ch);
            // Execute the request and capture the response
            $response = curl_exec($ch);

            // Check for cURL errors
            if (curl_errno($ch)) {
                curl_error($ch);
            } else {
                // Handle the response
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                // Check for cURL errors
                if (curl_errno($ch)) {
                    curl_error($ch);
                } else {
                    // Handle the response
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                    return json_decode($response);
                }
            }

            // Close the cURL session
            curl_close($ch);
            // Close the cURL session
            curl_close($ch);
        }
    }

    public function checkUnderwritingStatus($businessExternalId, $reload = false)
    {


        if ($reload) {
            $url = $this->otafiURL() . "/business/" . $businessExternalId . '/underwrite-async/' . env('OATFI_PRODUCT_ID') . '/status';
        } else {
            $url = $this->otafiURL() . "/business/" . $businessExternalId . '/underwrite-async/' . env('OATFI_PRODUCT_ID');
        }


        // Initialize cURL
        $ch = curl_init();

        // Set cURL options for the GET request
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
        // Execute the request and capture the response
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            return curl_error($ch);
        } else {
            // Handle the response as needed
            return json_decode($response);
        }

        // Close the cURL session
        curl_close($ch);
    }
    //    public function createOatfiPaymentMethod($uuid)
    //    public function createOatfiPaymentMethod($uuid)
    //    {
    //
    //
    //        $curl = curl_init();
    //
    //        curl_setopt_array($curl, [
    //            CURLOPT_URL => $this->otafiURL() . "/payment-method",
    //            CURLOPT_RETURNTRANSFER => true,
    //            CURLOPT_ENCODING => "",
    //            CURLOPT_MAXREDIRS => 10,
    //            CURLOPT_TIMEOUT => 30,
    //            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    //            CURLOPT_CUSTOMREQUEST => "POST",
    //            CURLOPT_POSTFIELDS => json_encode([
    //                'transactionType' => 'FUNDING',
    //                'accountType' => 'STRIPE',
    //                'data' => [
    //                    'stripeAccount' => 'acct_1JCLwqBwrcDavfN8',
    //                    'stripeApiKey' => 'pk_test_51JCLwqBwrcDavfN8gbpXOycgigeUWsbXOLFCbRHscf6NzL4CKs52VRyagJTs0GiiaLgAznhJ82GUcgjRXLwDtS5N0074PsZ1CA '
    //                ],
    //                'id' => $uuid,
    ////                'partner' => '6579b7d09d9247ec746c769a',
    //                'alias' => 'Funding',
    //                'source' => 'Funding',
    //                'enabled' => true,
    //                'debitAllowed' => false
    //            ]),
    //            CURLOPT_HTTPHEADER => $this->otafiHeader(),
    //        ]);
    //
    //        $response = curl_exec($curl);
    //        $err = curl_error($curl);
    //
    //        curl_close($curl);
    //
    //        if ($err) {
    //            echo "cURL Error #:" . $err;
    //        } else {
    //            return json_decode($response);
    //        }
    //    }

    public function createOatfiInvoice($id, $invoice, $duration, $oatfiMerchant, $oatfiCustomer)
    {

        //        Payor = End buyer of Qisstpay Client Buyer
        //        Payee = Qisstpay Client Seller


        $data = json_encode($invoice['json_data']);
        try {
            $dueDate = Carbon::now()->addDays($duration)->endOfDay()->format('Y-m-d H:i');

            $amount = $invoice->total_amount;
            $payInvoiceOnDate = Carbon::now()->addDays($duration)->format('Y-m-d');

            $invoiceData = [
                "invoices" => [
                    [
                        "externalId" => $id,
                        "dueDate" => toMillisecondTimestamp($dueDate),
                        "invoiceDate" => toMillisecondTimestamp($invoice->created_at),
                        "amount" => (float) $amount * 100,
                        "description" => @$invoice->description,
                        "invoiceApprovedByPayor" => true,
                        "payorExternalId" => $oatfiCustomer->oatfi_business_id,
                        "payeeExternalId" => $oatfiMerchant->oatfi_business_id,
                        //                        "payInvoiceOnDate" => toMillisecondTimestamp($payInvoiceOnDate)
                    ]
                ]
            ];

            $jsonData = json_encode($invoiceData);

            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/invoice");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);

            return json_decode($response);
        } catch (\Exception $exception) {
            Log::error('OATFI CREATION PROCESS ISSUE - ' . $exception->getMessage());
            return null;
        }
    }

    public function updateOatfiInvoice($id, $invoice, $duration, $oatfiMerchant, $oatfiCustomer)
    {

        //        Payor = End buyer of Qisstpay Client Buyer
        //        Payee = Qisstpay Client Seller


        $data = json_encode($invoice['json_data']);
        try {
            $dueDate = Carbon::now()->addDays($duration)->endOfDay()->format('Y-m-d H:i');

            $amount = $invoice->total_amount;
            $payInvoiceOnDate = Carbon::now()->addDays($duration)->format('Y-m-d');

            $invoiceData = [
                "externalId" => $id,
                "dueDate" => toMillisecondTimestamp($dueDate),
                "invoiceDate" => toMillisecondTimestamp($invoice->created_at),
                "amount" => (float) $amount * 100,
                "description" => @$invoice->description,
                "invoiceApprovedByPayor" => true,
                "payorExternalId" => $oatfiCustomer->oatfi_business_id,
                "payeeExternalId" => $oatfiMerchant->oatfi_business_id,
                //                        "payInvoiceOnDate" => toMillisecondTimestamp($payInvoiceOnDate)

            ];

            $jsonData = json_encode($invoiceData);

            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/invoice");
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);

            return json_decode($response);
        } catch (\Exception $exception) {
            Log::error('OATFI CREATION PROCESS ISSUE - ' . $exception->getMessage());
            return null;
        }
    }
    public function rejectInvoiceOatfi($id)
    {

        //        Payor = End buyer of Qisstpay Client Buyer
        //        Payee = Qisstpay Client Seller

        try {

            $invoiceData = [
                "externalId" => $id,
                "dueDate" => toMillisecondTimestamp(Carbon::now()->subDays(10))
            ];

            $jsonData = json_encode($invoiceData);

            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/invoice");
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);

            return json_decode($response);
        } catch (\Exception $exception) {
            Log::error('OATFI updation PROCESS ISSUE - ' . $exception->getMessage());
            return null;
        }
    }

    public function createOatfiInvoiceHistory($id, $invoice, $oatfiMerchant, $oatfiCustomer, $txn_date)
    {

        //        Payor = End buyer of Qisstpay Client Buyer
        //        Payee = Qisstpay Client Seller
        $data = json_decode($invoice['json_data'], true);
        $description = '';
        try {
            if (isset($data['Line']) && is_array($data['Line']) && isset($data['Line'][0]['Description'])) {
                $description = $data['Line'][0]['Description'];
            }
        } catch (\Exception $exception) {
            Log::error('ERROR - ' . $exception->getMessage());
        }
        try {
            $amount = $invoice['TotalAmt'];

            $invoiceData = [
                "invoices" => [
                    [
                        "externalId" => $id,
                        "dueDate" => toMillisecondTimestamp($data['DueDate']),
                        "paymentDate" => toMillisecondTimestamp($txn_date),
                        "invoiceDate" => toMillisecondTimestamp($data['MetaData']['CreateTime']),
                        "amount" => (int) $amount * 100,
                        "description" => $description,
                        "invoiceApprovedByPayor" => true,
                        "payorExternalId" => $oatfiCustomer,
                        "payeeExternalId" => $oatfiMerchant,
                        //                        "payInvoiceOnDate" => toMillisecondTimestamp($payInvoiceOnDate)
                    ]
                ]
            ];

            $jsonData = json_encode($invoiceData);

            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/invoice");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);
            Log::info('response added - ' . $response . ' for invoice id - ' . $invoice['id']);

            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);

            return json_decode($response);
        } catch (\Exception $exception) {
            Log::error('OATFI CREATION PROCESS ISSUE - ' . $exception->getMessage());
            return null;
        }
    }

    public function getInvoiceByIdOatfi($externalId)
    {


        // Initialize cURL
        $ch = curl_init();

        // Set cURL options for the GET request
        curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/invoice/" . $externalId);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Execute the request and capture the response
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            return curl_error($ch);
        } else {
            // Handle the response as needed
            return json_decode($response);
        }

        // Close the cURL session
        curl_close($ch);
    }

    public function createQuickbookBusiness($uuid, $business, $user)
    {
        // The JSON data
        $data = [
            "businesses" => [
                [
                    "name" => $business->company_name ?? null,
                    "taxId" => $business->tax_id ?? null,
                    "externalId" => $uuid,
                    "contactFirstName" => $user->first_name ?? null,
                    "contactLastName" => $user->last_name ?? null,
                    "contactEmail" => $user->email,
                    "contactPhoneNumber" => $user->phone_number ?? null,
                    "businessStartDateMonth" => isset($business->start_month) ? numberToMonth($business->start_month) : null,
                    "businessStartDateYear" => $business->start_year ?? null,
                    "businessEntityType" => $business->industry_type ?? null,
                    "metadata" => [
                        "avgMonthlySpend" => $business->avg_monthly_spend ?? null,
                        "annualRevenue" => $business->annual_revenue ?? null,
                    ]
                ]
            ]
        ];

        // JSON encode the data
        $jsonData = json_encode($data);
        // Initialize cURL
        $ch = curl_init();

        // Set cURL options
        curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/business");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Execute the request and capture the response
        $response = curl_exec($ch);

        // Check for cURL errors
        if (curl_errno($ch)) {
            curl_error($ch);
        } else {
            // Handle the response
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            return json_decode($response);
        }

        // Close the cURL session
        curl_close($ch);
    }


    public function passSupplementalData($uuid, $invoices)
    {
        $url = $this->otafiURL() . '/business/' . $uuid . '/supplemental-data';
        $data = [
            'source' => 'QUICKBOOKS',
            'data' => $invoices[0]
        ];

        // JSON encode the data
        $jsonData = json_encode($data);

        // Initialize cURL
        $ch = curl_init();

        // Set cURL options for the GET request
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Execute the request and capture the response
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            return curl_error($ch);
        } else {
            // Handle the response as needed
            return json_decode($response);
        }

        // Close the cURL session
        curl_close($ch);
    }


    public function applyforFactoringOatfi($customer)
    {
        try {
            $loandata = [
                "productUUID" => env('OATFI_PRODUCT_ID'),
                "businessExternalId" => $customer->oatfi_business_id,
            ];


            $jsonData = json_encode($loandata);

            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/loan/offer");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);

            return json_decode($response);
        } catch (\Exception $exception) {
            return null;
        }
    }

    public function loanFundingOatfiPDF_($oatfiCustomer, $oatfiInvoice, $amount, $pdfUrl)
    {
        try {

            // Download the PDF file content
            $pdfContent = file_get_contents($pdfUrl);

            // Create a temporary file in memory
            $tempFile = tmpfile();
            fwrite($tempFile, $pdfContent);
            fseek($tempFile, 0);

            // Get the metadata of the temporary file
            $metaDatas = stream_get_meta_data($tempFile);
            $tempFilePath = $metaDatas['uri'];


            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->otafiURL() . "/loan/funding",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode([
                    "productUUID" => env('OATFI_PRODUCT_ID'),
                    "businessExternalId" => $oatfiCustomer->oatfi_business_id,
                    'amount' => $amount * 100,
                    'invoiceExternalId' => $oatfiInvoice->oatfi_id,
                    'invoicePdfFile' => new \CURLFile($tempFilePath, 'application/pdf', 'invoice.pdf')
                ]),
                CURLOPT_HTTPHEADER => array_merge($this->otafiHeader(), [
                    "Content-Type: multipart/form-data"
                ]),
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);
            fclose($tempFile);
            if ($err) {
                echo "cURL Error #:" . $err;
            } else {
                return json_decode($response);
            }
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    public function loanFundingOatfiPDF($oatfiCustomer, $oatfiInvoice, $amount, $pdfUrl)
    {

        try {
            // Create a Guzzle HTTP client instance
            $client = new Client();

            // Download the PDF file content
            $pdfContent = file_get_contents($pdfUrl);

            $dataUrl = 'data:application/pdf;base64,' . $pdfContent;

            $client = new \GuzzleHttp\Client();
            $apiKey = env('OATFI_API_KEY');
            // Base64 encode the API Key
            $encodedApiKey = base64_encode($apiKey . ':');

            $response = $client->request('POST', $this->otafiURL() . '/loan/funding', [
                'multipart' => [
                    [
                        'name' => 'invoicePdfFile',
                        'filename' => 'invoice.pdf',
                        'contents' => $dataUrl,
                        'headers' => [
                            'Content-Type' => 'application/pdf'
                        ]
                    ],
                    [
                        'name' => 'productUUID',
                        'contents' => env('OATFI_PRODUCT_ID')
                    ],
                    [
                        'name' => 'businessExternalId',
                        'contents' => $oatfiCustomer->oatfi_business_id
                    ],
                    [
                        'name' => 'amount',
                        'contents' => $amount * 100
                    ],
                    [
                        'name' => 'invoiceExternalId',
                        'contents' => $oatfiInvoice->oatfi_id
                    ]
                ],
                'headers' => [
                    'accept' => 'application/json',
                    'authorization' => 'Basic ' . $encodedApiKey,
                ]
            ]);

            // Get the response body
            $responseBody = $response->getBody()->getContents();

            // Decode JSON response if applicable
            $data = json_decode($responseBody);
            Log::info('OATFI LOAN RESPONSE - ' . json_encode($data));

            // Check if decoding was successful
            if (json_last_error() === JSON_ERROR_NONE) {
                return $data;
            } else {
                return 'error';
            }

        } catch (RequestException $e) {
            Log::error('Exception during loanFundingOatfiPDF  - '.$e->getMessage());
            return $e->getMessage();
        }



    }


    public function loanFundingOatfi($oatfiCustomer, $oatfiInvoice, $amount)
    {
        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->otafiURL() . "/loan/funding",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode([
                    "productUUID" => env('OATFI_PRODUCT_ID'),
                    "businessExternalId" => $oatfiCustomer->oatfi_business_id,
                    'amount' => $amount * 100,
                    'invoiceExternalId' => $oatfiInvoice->oatfi_id
                ]),
                CURLOPT_HTTPHEADER => $this->otafiHeader(),
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo "cURL Error #:" . $err;
            } else {
                return json_decode($response);
            }
        } catch (\Exception $exception) {
            return null;
        }
    }

    function getLoanOatfi($loan_id)
    {

        try {
            $curl = curl_init();

            curl_setopt_array(
                $curl,
                array(
                    CURLOPT_URL => $this->otafiURL() . '/loan/' . $loan_id,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => $this->otafiHeader(),
                )
            );

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo "cURL Error #:" . $err;
            } else {
                return json_decode($response);
            }
        } catch (\Exception $exception) {
            return null;
        }
    }

    public function getInvoiceBalance($invoice_id)
    {
        try {
            $curl = curl_init();

            curl_setopt_array(
                $curl,
                array(
                    CURLOPT_URL => $this->otafiURL() . '/invoice/' . $invoice_id . '/balance',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => $this->otafiHeader(),
                )
            );

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo "cURL Error #:" . $err;
            } else {
                return json_decode($response);
            }
        } catch (\Exception $exception) {
            return null;
        }
    }

    public function repayment($transferId, $invoice_id, $amount, $businessId)
    {
        try {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $this->otafiURL() . "/payment",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode([
                    'productUUID' => env('OATFI_PRODUCT_ID'),
                    'businessExternalId' => $businessId,
                    'amount' => $amount,
                    'invoiceExternalId' => $invoice_id,
                    'transferId' => $transferId
                ]),
                CURLOPT_HTTPHEADER => $this->otafiHeader(),
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo "cURL Error #:" . $err;
            } else {
                return json_decode($response);
            }
        } catch (\Exception $exception) {
            return null;
        }
    }

    public function addPaymentMethod()
    {
        try {
            $data = [
                "accountType" => "ACH",
                "transactionType" => "REPAYMENT",
                "alias" => "Account for ACH Repayment",
                "source" => "PARTNER",
                "data" => [
                    "accountNumber" => "9810012871500903", // just for ACH
                    "routingNumber" => "084106768", // just for ACH
                ],
                "enabled" => true
            ];


            $jsonData = json_encode($data);

            $ch = curl_init();

            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $this->otafiURL() . "/payment-method");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            dd($response);

            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);

            return json_decode($response);
        } catch (\Exception $exception) {
            return null;
        }
    }

    public function passSupplementalFilesData($uuid, $report_type, $json_response)
    {
        $source = null;
        if ($report_type == 'ProfitAndLoss') {
            $source = 'QUICKBOOKS_PL';
        } else if ($report_type == 'BalanceSheet') {
            $source = 'QUICKBOOKS_BALANCE_SHEET';
        }
        $url = $this->otafiURL() . '/business/' . $uuid . '/supplemental-data';
        $data = [
            'source' => $source,
            'data' => $json_response
        ];

        // JSON encode the data
        $jsonData = json_encode($data);

        // Initialize cURL
        $ch = curl_init();

        // Set cURL options for the GET request
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->otafiHeader());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Execute the request and capture the response
        $response = curl_exec($ch);

        // Check for errors
        if (curl_errno($ch)) {
            return curl_error($ch);
        } else {
            // Handle the response as needed
            return json_decode($response);
        }

        // Close the cURL session
        curl_close($ch);
    }

}
