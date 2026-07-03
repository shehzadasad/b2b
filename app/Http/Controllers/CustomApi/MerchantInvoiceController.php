<?php

namespace App\Http\Controllers\CustomApi;


use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantCustomer;
use App\Models\UnderWritingStatus;
use App\Models\User;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MerchantInvoiceController extends BaseApiController
{
    use OatfiConnect;

    public function createInvoice(Request $request)
    {
        // Validate email
        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|max:255',
            'due_date' => 'required|date',
            'description' => 'required|string',
            'repayment_method' => 'required|string|in:direct-payment,net-terms,both',
            'lead_time'=>'nullable|numeric',
            'lead_time_unit'=>'nullable|string|in:days,months',
            'po_number'=>'nullable|string',
            'direct_payment_fee_by'=>'nullable|string|in:merchant,customer',
            'merchant_pay_net_terms_fee_duration'=>'nullable|numeric',
            'line_items' => 'required|array',
            'line_items.*.name' => 'required|string',
            'line_items.*.unit_price' => 'required|numeric',
            'line_items.*.qty' => 'required|numeric',
            'line_items.*.is_taxable' => 'nullable|boolean',
            'line_items.*.description' => 'nullable|string',
            'tax.value' => 'nullable|numeric',
            'tax.type' => 'nullable|string|in:%,$',
            'discount.value' => 'nullable|numeric',
            'discount.type' => 'nullable|string|in:%,$',
            'net_term_durations' => 'required_if:repayment_method,net-terms|array',
            'net_term_durations.*' => 'required|numeric'

        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400); // Updated to 400 Bad Request for validation errors
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            // Determine the user based on email or UUID
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company){
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $rainforestAndOatfi = rainForstAndOAtfiConnect($session->company_id);
            if (!$rainforestAndOatfi['rainforest'] && !$rainforestAndOatfi['oatfi']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Please enable Direct Payment OR Net-terms',
                ], 404); // Rainforest and Oatfi not connected
            }



               return $this->innerCreateInvoice($request->all(),$session,$company,$user);





        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }
    }

    protected function innerCreateInvoice($request,$session,$customer_company,$customer)
    {
        $merchant_company = $this->getCompany($session->company_id);
        if (!$merchant_company){
            return response()->json([
                'status' => 'error',
                'message' => 'Merchant company not found',
            ], 404); // Company not found
        }
        $merchant = $merchant_company->owner();
        if (!$merchant){
            return response()->json([
                'status' => 'error',
                'message' => 'Merchant not found',
            ], 404); // User not found
        }

        $merchantCustomer = MerchantCustomer::where(array('company_id'=>$session->company_id,'customer_company_id'=>$customer_company->id))->first();

        // start with DB transaactions
        DB::beginTransaction();
        try {

            if (!$merchantCustomer){
                $merchantCustomer = new MerchantCustomer();
                $merchantCustomer->company_id = $session->company_id;
                $merchantCustomer->customer_company_id = $customer_company->id;
                $merchantCustomer->merchant_user_id = $merchant->id;
                $merchantCustomer->customer_user_id = $customer->id;
                $merchantCustomer->save();
            }


            $invoice = new Invoice();
            $invoice->merchant_company_id = $session->company_id;
            $invoice->merchant_user_id = $merchant->id;
            $invoice->customer_company_id = $customer_company->id;
            $invoice->customer_user_id = $customer->id;

            $invoice->description = $request['description'];
            $invoice->due_date = Carbon::parse($request['due_date']);

            $offered_package_json_data = array(
                "is_check_30_days"=>false,
                "is_check_60_days"=>false,
                "is_check_90_days"=>false
            );

            if ($request['repayment_method'] == 'net-terms' || $request['repayment_method'] == 'both') {
                $offered_package_json_data['is_check_30_days'] = in_array(30, $request['net_term_durations']);
                $offered_package_json_data['is_check_60_days'] =  in_array(60, $request['net_term_durations']);
                $offered_package_json_data['is_check_90_days'] =  in_array(90, $request['net_term_durations']);
            }


            $invoice->offered_package_json_data = json_encode($offered_package_json_data);
            $invoice->type = $request['repayment_method'];
            $invoice->po_number = $request['po_number'];
            $invoice->lead_time = $request['lead_time'];
            $invoice->lead_time_unit = $request['lead_time_unit'];
            $invoice->direct_payment_fee_by = $request['direct_payment_fee_by'];
            $invoice->merchant_to_pay_finance_fee_duration = $request['merchant_pay_net_terms_fee_duration'];


            $invoice->customer_status = Invoice::CUSTOMER_STATUS['open_not_viewed'];
            $invoice->merchant_status = Invoice::MERCHANT_STATUS['open_not_viewed'];

            $invoice->save();


            $total_tax = 0;
            $total_with_out_tax = 0;
            if (sizeof($request['line_items']) > 0) {
                foreach ($request['line_items'] as $item) {
                    $invoice_item = new InvoiceItem();
                    $invoice_item->merchant_user_id = $merchant->id;

                    $invoice_item->merchant_company_id = $merchant_company->id;

                    $invoice_item->customer_user_id = $customer->id;
                    $invoice_item->customer_company_id = $customer_company->id;

                    $invoice_item->invoice_id = $invoice->id;

                    $invoice_item->name = $item['name'];
                    $invoice_item->price = $item['unit_price'];
                    $invoice_item->description = $item['description']??'';
                    $invoice_item->is_taxable = $item['is_taxable'] ?? 0;
                    $ptotal = $item['unit_price'] * $item['qty'];
                    $total_with_out_tax = $total_with_out_tax + $ptotal;

                    if ($invoice_item->is_taxable && isset($request['tax']['value'])  && $request['tax']['value'] > 0) {

                        $type = isset($request['tax']['type']) && $request['tax']['type']=="%" ? "%" : "$";


                        if ($type== '$') {
                            //$ptotal = $ptotal + $this->tax_amount;
                            $total_tax = $total_tax + ($request['tax']['value'] * $item['qty']);
                        } else {
                            //$ptotal = $ptotal + ($ptotal * $this->tax_amount / 100);
                            $total_tax = $total_tax + ($ptotal * $request['tax']['value']) / 100;
                        }
                    }


                    $invoice_item->qty = $item['qty'];

                    $invoice_item->save();
                }
            }

            $discount_amount = 0;
            if (isset($request['discount']['value']) && $request['discount']['value'] > 0) {
                $type = isset($request['discount']['type']) && $request['discount']['type']=="%" ? "%" : "$";
                if ($type == '$') {
                    $discount_amount = $request['discount']['value'];
                    $total = $total_with_out_tax - $discount_amount;
                } else {
                    $discount_amount = ($total_with_out_tax * $request['discount']['value']) / 100;
                    $total = $total_with_out_tax - $discount_amount;
                }
            } else {
                $total = $total_with_out_tax;
            }


            $total = $total + $total_tax;
            $invoice->total_amount = round($total, 2);
            if (isset($request['merchant_pay_net_terms_fee_duration']) && $request['merchant_pay_net_terms_fee_duration'] > 0) {
                $invoice->merchant_to_pay_finance_fee_duration = $request['merchant_pay_net_terms_fee_duration'];
            }

            $invoice->save();


            $link = env('APP_URL') . '/invoice/payment/' . $invoice->uuid;
            $invoice->payment_link = $link;
            $invoice->save();

            /*
             * save data in fee configuration
             * */

            if ($total_tax > 0) {
                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                $newfeeConfig->invoice_id = $invoice->id;
                $newfeeConfig->title = 'Product Tax';
                $newfeeConfig->amount = $total_tax;
                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                $newfeeConfig->applied_as = $request['tax']['type']??'%';
                $newfeeConfig->value = $request['tax']['value']??0;

                /* invoice_item_id*/
                $newfeeConfig->save();
            }
            if ($discount_amount > 0) {
                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                $newfeeConfig->invoice_id = $invoice->id;
                $newfeeConfig->title = 'Discount';
                $newfeeConfig->amount = $discount_amount;

                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'];
                $newfeeConfig->applied_as = $request['discount']['type']??'%';
                $newfeeConfig->value = $request['discount']['value']??0;
                $newfeeConfig->save();
            }



            // Commit the transaction
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Invoice created successfully',
                'invoice' => new InvoiceResource($invoice)
            ], 201); // Created
        } catch (\Exception $e) {
            // Rollback the transaction
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create invoice',
                'error' => $e->getMessage()
            ], 500); // Internal Server Error
        }

    }
    public function invoicesList(Request $request)
    {
        $session = $this->getSessionToken($request);

        if ($session) {
            $merchant_company_id = $session->company_id;

            $invoices = Invoice::where('merchant_company_id', $merchant_company_id)
                ->paginate(20);
            $data= $invoices->map(function ($invoice) {
                return new InvoiceResource($invoice);
            });
            $pagination = [
                'total' => $invoices->total(),
                'per_page' => $invoices->perPage(),
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'from' => $invoices->firstItem(),
                'to' => $invoices->lastItem()
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Users found',
                'invoices' => $data,
                'pagination'=>$pagination
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }
    public function getInvoice(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'invoice_id' => 'required|max:255'
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400); // Updated to 400 Bad Request for validation errors
        }
        $session = $this->getSessionToken($request);

        if ($session) {
            $merchant_company_id = $session->company_id;

            $invoice = Invoice::where('merchant_company_id', $merchant_company_id)
                ->where('uuid', $request->invoice_id)
                    ->first();

           if (!$invoice) {
               return response()->json([
                   'status' => 'error',
                   'message' => 'Invoice not found',
               ], 404); // Invoice not found
           }

            return response()->json([
                'status' => 'success',
                'message' => 'Users found',
                'invoice' => new InvoiceResource($invoice),
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

}
