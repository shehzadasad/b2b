<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\MerchantCustomer;
use App\Models\User;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PendingInvoice;
use App\Models\UserQuickbookConnect;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Traits\QuickbookConnect;
use App\Models\MerchantConfiguration;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\QuickbookWebHook;
use GuzzleHttp\Client;
use App\Models\InvoiceOatfiFeeConfiguration;



class QuickBooksController extends Controller
{
  use QuickbookConnect;
  public function QuickBooksWebhook(Request $request)
  {
    $realmId = $request->input('eventNotifications.0.realmId');
    Log::info('webhook recieved for ' . $realmId);
    if ($request->has('eventNotifications')) {

      $entities = $request->input('eventNotifications.0.dataChangeEvent.entities');

      foreach ($entities as $entity) {
        $invoiceId = $entity['id'];
        $name = $entity['name'];
        $operation = $entity['operation'];
        Log::info('webhook for invoice' . $invoiceId);
        if ($name == 'Invoice' && ($operation == 'Create' || $operation == 'Update')) {
          $this->GetQuickbooksInvoiceData($invoiceId, $realmId);
        }
      }
    }
  }

  public function GetQuickbooksInvoiceData($invoiceId, $realmId)
  {
    $quickbooks_invoice_data = $this->fetchInvoiceFromQuickBooksByMid($invoiceId, $realmId);
    Log::info('Create QuickBook Invoice process initiated.', $quickbooks_invoice_data);
    $quickbook_configuration = UserQuickbookConnect::where('mID', $realmId)->first();
    $merchantConfig = MerchantConfiguration::where('company_id', $quickbook_configuration->company_id)->first();

    $payment_option = $merchantConfig->payment_offer;
    switch ($payment_option) {
      case 'both':
        Log::info('both option chosen');
        $third_party_quickbook_db_invoice_id = $this->createInvoiceInQBDB($quickbooks_invoice_data, $realmId);
        break;

      case 'net_terms':
        Log::info('net term option chosen');
        $third_party_quickbook_db_invoice_id = $this->createInvoiceInQBDB($quickbooks_invoice_data, $realmId);
        break;

      case 'direct_payment':
        Log::info('direct payment option chosen');
        $third_party_quickbook_db_invoice_id = $this->createInvoiceInQBDB($quickbooks_invoice_data, $realmId);
        break;

      default:
        Log::info('Invalid or no option chosen');
        break;
    }

    return true;
  }

  public function createUserOrCompany($request, $merchant_user, $realmId)
  {
    /* create customer record in users table */
    $quickbooksInvoiceData = $request['Invoice'];

    $fullName = $quickbooksInvoiceData['CustomerRef']['name'] ?? null;

    $firstName = null;
    $lastName = null;

    if ($fullName) {
      $nameParts = explode(' ', $fullName);
      $firstName = $nameParts[0] ?? null;
      if (count($nameParts) > 1) {
        $lastName = implode(' ', array_slice($nameParts, 1));
      }
    }

    $user = new User();
    $user->first_name = $firstName;
    $user->last_name = $lastName;
    $user->email = $quickbooksInvoiceData['BillEmail']['Address'];
    $user->type = 'customer';
    $user->save();

    Log::info('User created with id - ' . $user->id);

    $company = new Company();
    $companyName = $this->getCustomerByEmail($user->email, $realmId);
    if ($companyName) {
      $company->company_name = $companyName['CompanyName'];
    } else {
      $company->company_name = 'Company Name';
    }

    $company->platform = 'quickbook';
    $company->save();

    Log::info('Company created with id - ' . $company->id);

    $company_user = new CompanyUser();
    $company_user->user_id = $user->id;
    $company_user->company_id = $company->id;
    $company_user->save();

    return $user;
  }


  public function createInvoiceInQBDB($invoicedata, $realmID)
  {
    $user = null;
    $company = null;
    $user2 = null;
    $customer_company = null;
    $invoice_response = null;
    try {
      $quickbook_configuration = UserQuickbookConnect::where('mID', $realmID)->first();
      $merchantConfig = MerchantConfiguration::where('company_id', $quickbook_configuration->company_id)->first();
      $user = User::where('id', $quickbook_configuration->user_id)->first();

      $userEmail = strtolower($user->email);
      $user = User::where('email', $userEmail)->first();
      $new = QuickbookInvoice::where('quickbook_invoice_id', $invoicedata['Invoice']['Id'])->first();
      if (!$new) {
        $new = new QuickbookInvoice();
      }
      $new->quickbook_invoice_id = $invoicedata['Invoice']['Id'];
      $new->doc_number = $invoicedata['Invoice']['DocNumber'];
      $new->txn_date = $invoicedata['Invoice']['TxnDate'];
      $new->created_date = $invoicedata['Invoice']['MetaData']['CreateTime'];
      $new->due_date = $invoicedata['Invoice']['DueDate'];
      $new->TotalAmt = $invoicedata['Invoice']['TotalAmt'];
      $new->currency_ref = $invoicedata['Invoice']['CurrencyRef']['value'];
      $new->customer_ref = $invoicedata['Invoice']['CustomerRef']['name'] ?? null;
      $new->bill_email = $invoicedata['Invoice']['BillEmail']['Address'] ?? null;
      $new->json_data = json_encode($invoicedata);

      if ($user) {
        $new->user_id = $user->id;
        $company = $user->company();
        if ($company) {
          $new->merchant_company_id = $company->id;
          $new->save();
        } else {
          Log::info('No company found for merchant - ' . $user->id);
        }
      }

      /* customer stuff */
      $customerEmail = $invoicedata['Invoice']['BillEmail']['Address'] ?? null;
      $user2 = User::where('email', $customerEmail)->first();
      if ($user2) {
        $customer_company = $user2->company();
        if ($customer_company) {
          $new->customer_company_id = $customer_company->id;
          $new->save();
        }
        /* find association with merchant */
        $association = MerchantCustomer::where('customer_user_id', $user2->id)
          ->where('company_id', $company->id)
          ->where('status', 1)
          ->first();
        if (!$association) {
          $quickbook_webhook = new QuickbookWebHook;
          $quickbook_webhook->model = "App\Models\PendingInvoice";
          $quickbook_webhook->type = "invoice";

          // Initialize the flags
          $is_check_30 = false;
          $is_check_60 = false;
          $is_check_90 = false;
          $financingTerms = json_decode($merchantConfig->financing_terms, true);
          // Check if 30, 60, or 90 are present in the array
          if (array_key_exists('is_check_30_days', $financingTerms) && $financingTerms['is_check_30_days']) {
            $is_check_30 = true;
          }

          if (array_key_exists('is_check_60_days', $financingTerms) && $financingTerms['is_check_60_days']) {
            $is_check_60 = true;
          }

          if (array_key_exists('is_check_90_days', $financingTerms) && $financingTerms['is_check_90_days']) {
            $is_check_90 = true;
          }
          /* create record in pending_invoices */
          $data['durations'] = [
            'is_check_30_days' => $is_check_30,
            'is_check_60_days' => $is_check_60,
            'is_check_90_days' => $is_check_90
          ];
          
          $data['description'] = $invoicedata['Invoice']['PrivateNote'] ?? '';
          $data['memo_field'] = $invoicedata['Invoice']['CustomerMemo']['value'] ?? '';
          $data['due_date'] = $invoicedata['Invoice']['DueDate'];
          $data['type'] = $merchantConfig->payment_offer;

          $total = 0;
          $item_arra = [];
          $total_tax = 0;
          $sub_total = 0;
          $discountAmount = 0.0;
          $lineItemsData = $invoicedata['Invoice']['Line'] ?? [];

          if (sizeof($lineItemsData) > 0) {
            foreach ($lineItemsData as $item) {
              if (isset($item['Id'])) {
                $innerItem = [];
                $innerItem['name'] = $item['SalesItemLineDetail']['ItemRef']['name'] ?? null;
                $innerItem['price'] = $item['SalesItemLineDetail']['UnitPrice'];
                $innerItem['include_tax'] = ($item['SalesItemLineDetail']['TaxCodeRef']['value'] ?? '') == 'TAX' ? 1 : 0;
                $innerItem['qty'] = $item['SalesItemLineDetail']['Qty'] ?? 1;
                $innerItem['quickbook_item_id'] = $item['Id'];
                $innerItem['description'] = $item['Description'];
                $innerItem['sub_total'] = $item['SalesItemLineDetail']['UnitPrice'] * $item['SalesItemLineDetail']['Qty'];

                if ($innerItem['include_tax']) {
                  $innerItem['tax_id'] = $invoicedata['Invoice']['TxnTaxDetail']['TaxLine'][0]['TaxLineDetail']['TaxRateRef']['value'];
                  $innerItem['tax_amount'] = $invoicedata['Invoice']['TxnTaxDetail']['TaxLine'][0]['TaxLineDetail']['TaxPercent'];
                  $innerItem['tax_amount_type'] = '%';
                }

                $item_arra[] = $innerItem;
              } else {
                if ($item['DetailType'] == 'DiscountLineDetail') {
                  if ($item['Amount']) {
                    $innerItem['discount_amount'] = $item['Amount'];
                    $discountAmount = $item['Amount'];
                  }
                }
              }
            }
          }

          $data['items'] = $item_arra;

          $data['tax'] = [
            'type' => '$', /* need to choose */
            'value' => null, // should be tax_amount here - need to consult MU 
            'amount' => $invoicedata['Invoice']['TxnTaxDetail']['TotalTax']
          ];
          $data['discount'] = [
            'type' => '$', /* need to choose */
            'value' => null, // should be tax_amount here - need to consult MU
            'amount' => $discountAmount
          ];
          $data['total'] = $invoicedata['Invoice']['TotalAmt'];
          $data['reference_field'] =  $invoicedata['Invoice']['CustomField'][0]['StringValue'] ?? '';
          if ($merchantConfig->financing_fees > 0) {
            $data['merchant_to_pay_finance_fee_duration'] = $merchantConfig->financing_fees;
          }
          if ($merchantConfig->direct_pay) {
            $data['direct_payment_fee_by'] = $merchantConfig->direct_pay;
          }
          $newInvoice = PendingInvoice::where('quickbook_invoice_id', $invoicedata['Invoice']['Id'])->first();
          if (!$newInvoice) {
            $newInvoice = new PendingInvoice();
          }

          $newInvoice->merchant_user_id = $user->id;
          $newInvoice->merchant_company_id = $company->id;
          $newInvoice->customer_email = $customerEmail;
          $newInvoice->customer_company_id = $customer_company->id;
          $newInvoice->customer_user_id = $user2->id;
          $newInvoice->json_data = json_encode($data);
          $newInvoice->quickbook_invoice_id = $invoicedata['Invoice']['Id'];
          $newInvoice->po_number = $invoicedata['Invoice']['CustomField'][1]['StringValue'] ?? '';
          if ($company->invoice_template) {
            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
              $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
            }
          } else if ($company->company_logo) {
            $data = [
              "logo_url" => $company->company_logo,
              "accent_color" => '#FF007A',
              "is_white_label" => false
            ];
            $newInvoice->invoice_template_json = json_encode($data);
          } else {
            $data = [
              'accent_color' => '#FF007A',
              'logo_url' => url('/assets/img/brand/qp.png'),
              'is_white_label' => false
            ];

            $newInvoice->invoice_template_json = json_encode($data);
          }
          $newInvoice->save();
          $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

          $newInvoice->payment_link = $registerUrl;
          $newInvoice->invoice_origin = 'quick_book';
          $newInvoice->invoice_destination = 'harvv';
          $newInvoice->save();

          $quickbook_webhook->webhook_data = json_encode($invoicedata);
          $quickbook_webhook->model_id = $newInvoice->id;
          $quickbook_webhook->save();
          $invoiceData = [
            "CustomerMemo" => url("invoice/payment/pending" . $newInvoice->uuid)
          ];
          $response = $this->updateInvoiceFields($invoicedata['Invoice']['Id'], $realmID, $invoiceData);
          Log::info('Pending invoice id created with id - ' . $newInvoice->id);
        } else {
          $quickbook_webhook = new QuickbookWebHook;
          $quickbook_webhook->model = "App\Models\Invoice";
          $quickbook_webhook->type = "invoice";
          /* create record in invoices table */
          $invoice = Invoice::where('quickbook_invoice_id', $invoicedata['Invoice']['Id'])->first();
          if (!$invoice) {
            $invoice = new Invoice();
          }
          if ($merchantConfig && isset($merchantConfig->direct_pay)) {
            $invoice->direct_payment_fee_by = $merchantConfig->direct_pay;
          } else {
            $invoice->direct_payment_fee_by = 'merchant';
          }

          $invoice->reference_field =  $invoicedata['Invoice']['CustomField'][0]['StringValue'] ?? '';
          $invoice->po_number =  $invoicedata['Invoice']['CustomField'][1]['StringValue'] ?? '';
          $invoice->merchant_user_id = $user->id;

          $invoice->quickbook_invoice_id = $invoicedata['Invoice']['Id'];

          $invoice->merchant_company_id = $company->id;
          if ($user2) {
            $invoice->customer_company_id = $customer_company->id;
            $invoice->customer_user_id = $user2->id;
          }

          $invoice->description = $invoicedata['Invoice']['PrivateNote'] ?? '';
          $invoice->due_date = $invoicedata['Invoice']['DueDate'];
          $invoice->type = $merchantConfig->payment_offer;

          if ($company->company_logo) {
            /* for custom company logo */
            $data = [
              "logo_url" => $company->company_logo,
              "accent_color" => '#FF007A',
              "is_white_label" => false
            ];
            $invoice->invoice_template_json = json_encode($data);
          } else {
            $data = [
              'accent_color' => '#FF007A',
              'logo_url' => url('/assets/img/brand/qp.png'),
              'is_white_label' => false
            ];

            $invoice->invoice_template_json = json_encode($data);
          }


          // Initialize the flags
          $is_check_30 = false;
          $is_check_60 = false;
          $is_check_90 = false;

          // Decode the JSON to an associative array
          $financingTerms = json_decode($merchantConfig->financing_terms, true);

          // Check if 'is_check_30_days', 'is_check_60_days', and 'is_check_90_days' are set and true
          if (array_key_exists('is_check_30_days', $financingTerms) && $financingTerms['is_check_30_days']) {
            $is_check_30 = true;
          }

          if (array_key_exists('is_check_60_days', $financingTerms) && $financingTerms['is_check_60_days']) {
            $is_check_60 = true;
          }

          if (array_key_exists('is_check_90_days', $financingTerms) && $financingTerms['is_check_90_days']) {
            $is_check_90 = true;
          }

          $invoice->offered_package_json_data = json_encode([
            'is_check_30_days' => $is_check_30,
            'is_check_60_days' => $is_check_60,
            'is_check_90_days' => $is_check_90
          ]);

          $invoice->save();
          $quickbook_webhook->webhook_data = json_encode($invoicedata);
          $quickbook_webhook->model_id = $invoice->id;
          $quickbook_webhook->save();

          $discountAmount = 0.0;
          $lineItemsData = $invoicedata['Invoice']['Line'] ?? [];

          if (sizeof($lineItemsData) > 0) {

            $updatedItemIds = [];
            foreach ($lineItemsData as $item) {
              if (isset($item['Id'])) {
                $updatedItemIds[] = $item['Id'];

                $invoice_item = InvoiceItem::where('invoice_id', $invoice->id)->where('quickbook_item_id', $item['Id'])->first();
                if (!$invoice_item) {
                  $invoice_item = new InvoiceItem();
                }
                $invoice_item->merchant_user_id = $user->id;
                $invoice_item->merchant_company_id = $company->id;
                $invoice_item->customer_user_id = $user2->id;
                $invoice_item->customer_company_id = $customer_company->id;
                $invoice_item->invoice_id = $invoice->id;

                $invoice_item->name = $item['SalesItemLineDetail']['ItemRef']['name'] ?? null;
                $invoice_item->price = $item['SalesItemLineDetail']['UnitPrice'];
                $invoice_item->qty = $item['SalesItemLineDetail']['Qty'] ?? 1;
                $invoice_item->description = $item['Description'];
                $invoice_item->quickbook_item_id = $item['Id'];
                $invoice_item->quickbook_json_response = json_encode($item['SalesItemLineDetail']);
                $invoice_item->is_taxable = ($item['SalesItemLineDetail']['TaxCodeRef']['value'] ?? '') == 'TAX' ? 1 : 0;
                $invoice_item->save();
              } else {
                if ($item['DetailType'] == 'DiscountLineDetail') {
                  if ($item['Amount']) {
                    $invoice->discount_amount = $item['Amount'];
                    $invoice->save();
                  }
                }
              }

              $deleted = InvoiceItem::where('invoice_id', $new->id)
                ->whereNotIn('quickbook_item_id', $updatedItemIds)
                ->delete();
            }
          }

          if ($invoicedata['Invoice']['TxnTaxDetail']['TotalTax'] > 0) {
            $newfeeConfig = InvoiceOatfiFeeConfiguration::where('invoice_id', $invoice->id)->first(); 
            if (!$newfeeConfig) {
              $newfeeConfig = new InvoiceOatfiFeeConfiguration();
            }
            $newfeeConfig->invoice_id = $invoice->id;
            $newfeeConfig->title = 'Product Tax';
            $newfeeConfig->amount = $invoicedata['Invoice']['TxnTaxDetail']['TotalTax'];
            $newfeeConfig->type = InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
            $newfeeConfig->save();
          }

          $invoice->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
          $invoice->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
          if ($merchantConfig->financing_fees > 0) {
            $invoice->merchant_to_pay_finance_fee_duration = $merchantConfig->financing_fees;
          }
          $invoice->save();

          $registerUrl = env('APP_URL') . '/invoice/payment/' . $invoice->uuid;

          $invoice->payment_link = $registerUrl;
          $invoice->invoice_origin = 'quick_book';
          $invoice->invoice_destination = 'harvv';
          $invoice->save();
          $invoiceData = [
            "CustomerMemo" => url("invoice/payment/" . $invoice->uuid)
          ];
          $response = $this->updateInvoiceFields($invoicedata['Invoice']['Id'], $realmID, $invoiceData);
        }
       
      } else {
        $quickbook_webhook = new QuickbookWebHook;
        $quickbook_webhook->model = "App\Models\PendingInvoice";
        $quickbook_webhook->type = "invoice";

        /* create record in pending_invoices */
        // Initialize the flags
        $is_check_30 = false;
        $is_check_60 = false;
        $is_check_90 = false;

        // Decode the JSON to an associative array
        $financingTerms = json_decode($merchantConfig->financing_terms, true);

        // Check if 'is_check_30_days', 'is_check_60_days', and 'is_check_90_days' are set and true
        if (array_key_exists('is_check_30_days', $financingTerms) && $financingTerms['is_check_30_days']) {
          $is_check_30 = true;
        }

        if (array_key_exists('is_check_60_days', $financingTerms) && $financingTerms['is_check_60_days']) {
          $is_check_60 = true;
        }

        if (array_key_exists('is_check_90_days', $financingTerms) && $financingTerms['is_check_90_days']) {
          $is_check_90 = true;
        }
        /* create record in pending_invoices */
        $data['durations'] = [
          'is_check_30_days' => $is_check_30,
          'is_check_60_days' => $is_check_60,
          'is_check_90_days' => $is_check_90
        ];

        $data['description'] = $invoicedata['Invoice']['PrivateNote'] ?? '';
        $data['memo_field'] = $invoicedata['Invoice']['CustomerMemo']['value'] ?? '';
        $data['due_date'] = $invoicedata['Invoice']['DueDate'];
        $data['type'] = $merchantConfig->payment_offer;
        $data['reference_field'] =  $invoicedata['Invoice']['CustomField'][0]['StringValue'] ?? '';
        $total = 0;
        $item_arra = [];
        $total_tax = 0;
        $sub_total = 0;

        $discountAmount = 0.0;
        $lineItemsData = $invoicedata['Invoice']['Line'] ?? [];

        if (sizeof($lineItemsData) > 0) {
          foreach ($lineItemsData as $item) {
            if (isset($item['Id'])) {
              $innerItem = [];
              $innerItem['name'] = $item['SalesItemLineDetail']['ItemRef']['name'] ?? null;
              $innerItem['price'] = $item['SalesItemLineDetail']['UnitPrice'];
              $innerItem['include_tax'] = ($item['SalesItemLineDetail']['TaxCodeRef']['value'] ?? '') == 'TAX' ? 1 : 0;
              $innerItem['qty'] = $item['SalesItemLineDetail']['Qty'] ?? 1;
              $innerItem['quickbook_item_id'] = $item['Id'];
              $innerItem['description'] = $item['Description'];
              $innerItem['sub_total'] = $item['SalesItemLineDetail']['UnitPrice'] * $item['SalesItemLineDetail']['Qty'];

              if ($innerItem['include_tax']) {
                $innerItem['tax_id'] = $invoicedata['Invoice']['TxnTaxDetail']['TaxLine'][0]['TaxLineDetail']['TaxRateRef']['value'];
                $innerItem['tax_amount'] = $invoicedata['Invoice']['TxnTaxDetail']['TaxLine'][0]['TaxLineDetail']['TaxPercent'];
                $innerItem['tax_amount_type'] = '%';
              }

              $item_arra[] = $innerItem;
            } else {
              if ($item['DetailType'] == 'DiscountLineDetail') {
                if ($item['Amount']) {
                  $innerItem['discount_amount'] = $item['Amount'];
                  $discountAmount = $item['Amount'];
                }
              }
            }
          }
        }

        $data['items'] = $item_arra;

        $data['tax'] = [
          'type' => '$', /* need to choose */
          'value' => null, // should be tax_amount here - need to consult MU
          'amount' => $invoicedata['Invoice']['TxnTaxDetail']['TotalTax']
        ];
        $data['discount'] = [
          'type' => '$', /* need to choose */
          'value' => null, // should be tax_amount here - need to consult MU
          'amount' => $discountAmount
        ];
        $data['total'] = $invoicedata['Invoice']['TotalAmt'];

        if ($merchantConfig->financing_fees > 0) {
          $data['merchant_to_pay_finance_fee_duration'] = $merchantConfig->financing_fees;
        }
        if ($merchantConfig->direct_pay) {
          $data['direct_payment_fee_by'] = $merchantConfig->direct_pay;
        }
        $newInvoice = PendingInvoice::where('quickbook_invoice_id', $invoicedata['Invoice']['Id'])->first();
        if (!$newInvoice) {
          $newInvoice = new PendingInvoice();
        }
        $newInvoice->merchant_user_id = $user->id;
        $newInvoice->merchant_company_id = $company->id;
        $newInvoice->customer_email = $customerEmail;
        $newInvoice->customer_user_id = $user2->id;
        $newInvoice->json_data = json_encode($data);
        $newInvoice->quickbook_invoice_id = $invoicedata['Invoice']['Id'];
        $newInvoice->reference_field =  $invoicedata['Invoice']['CustomField'][0]['StringValue'] ?? '';
        if ($company->invoice_template) {
          if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
            $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
          }
        } else if ($company->company_logo) {
          $data = [
            "logo_url" => $company->company_logo,
            "accent_color" => '#FF007A',
            "is_white_label" => false
          ];
          $newInvoice->invoice_template_json = json_encode($data);
        } else {
          $data = [
            'accent_color' => '#FF007A',
            'logo_url' => url('/assets/img/brand/qp.png'),
            'is_white_label' => false
          ];

          $newInvoice->invoice_template_json = json_encode($data);
        }

        $newInvoice->save();
        $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

        $newInvoice->payment_link = $registerUrl;
        $newInvoice->invoice_destination = 'harvv';
        $newInvoice->invoice_origin = 'quick_book';
        $newInvoice->save();

        $quickbook_webhook->webhook_data = json_encode($invoicedata);
        $quickbook_webhook->model_id = $newInvoice->id;
        $quickbook_webhook->save();
        $invoiceData = [
          "CustomerMemo" => url("invoice/payment/" . $newInvoice->uuid)
        ];
        $response = $this->updateInvoiceFields($invoicedata['Invoice']['Id'], $realmID, $invoiceData);

        Log::info('Pending invoice id created with id - ' . $newInvoice->id);
      }
      Log::info('Quickbooks invoice created in quickbooks_invoices table with id - ' . $new->id);

      return $new->id;
    } catch (\Exception $exception) {
      Log::error('Error while insertion in third party quickbooks table ' . $exception->getMessage());
    }
  }


  public function QuickBooksWebhookTesting($mid, $invoice_id)
  {
    if($invoice_id == '4439' && $mid == '9130350875037226'){
      $invoiceData = [
        "CustomerMemo" => "https://b2b.harvv.com/invoice/payment/fc0299d9-09f4-4485-a9a3-15610cb4a3e6"
      ];
      $response = $this->updateInvoiceFields($invoice_id, $mid, $invoiceData);
    }
    $quickbooks_invoice_data = $this->fetchInvoiceFromQuickBooksByMid($invoice_id, $mid);
    dd($quickbooks_invoice_data);
  }

  public function QuickBooksWebhookPayments($pay_id, $action)
{
    if ($action == 'delete') {
        $deleteResponse = $this->deletePayment($pay_id, '274');
       dd($deleteResponse);
    }else if ($action == 'pay') {
      $deleteResponse = $this->createPaymentForInvoice($pay_id);
     dd($deleteResponse);
  }
     else {
        $quickbooks_invoice_data = $this->getPaymentDetails($pay_id, '274'); 
        dd($quickbooks_invoice_data);
    }
}

}