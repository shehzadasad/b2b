<?php

namespace App\Console\Commands;

use App\Http\Controllers\OdooController;
use App\Models\InvoiceItem;
use App\Models\Invoice;
use App\Models\OdooDatabaseModels\OdooAccount;
use App\Models\OdooDatabaseModels\OdooInvoice;
use App\Models\OdooDatabaseModels\OdooPaymentTerm;
use App\Models\OdooUserConfiguration;
use Illuminate\Console\Command;
use App\Services\OdooService;
use App\Models\User;
use App\Models\OdooDatabaseModels\OdooProduct;
use App\Models\OdooDatabaseModels\OdooCustomer;
use App\Models\OdooDatabaseModels\OdooTax;
use App\Models\OdooDatabaseModels\OdooJournal;
use App\Models\OdooDatabaseModels\OdooPayment;
use App\Models\OdooDatabaseModels\OdooVendor;

use Illuminate\Support\Facades\Log;

class OdooPull extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:odoo-pull {--userId=} {--model=all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to pull odoo data for those who have connected their odoo account with our odoo harvv app';

    protected $odooService;

    public function __construct(OdooService $odooService)
    {
        parent::__construct();
        $this->odooService = $odooService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Log::info('Odoo Pull process initiated.');

        $configureUserId = $this->option('userId');
        $modelOption = $this->option('model');

        $odoo_configuration = $configureUserId 
            ? OdooUserConfiguration::withoutTrashed()->where('user_id', $configureUserId)->get()
            : OdooUserConfiguration::withoutTrashed()->get();

        if ($odoo_configuration->isEmpty()) {
            Log::info('No odoo configuration found to run in odoo pull command.');
            return;
        }

        //dd('odoo objects',$odoo_configuration);

        foreach ($odoo_configuration as $config) {
            $user_email = $config->user_email;
            //$user_email = 'umair.gurchani@qisstpay.com';
            $userExist = User::where('email', $user_email)->first();

            if (!$userExist) {
                Log::info('No user found in our system for email - ' . $config->user_email . ' (cron job failed for this user)');
                return;
            }

            $userId = $userExist->id;
            $config->user_id = $userId;
            $config->company_id = $userExist->company()->id;
            $config->save();

            switch ($modelOption) {
                case 'all':
                    $this->pullInvoices($config, $userId);
                    $this->pullProducts($config, $userId);
                    $this->pullCustomers($config, $userId);
                    $this->pullJournals($config, $userId);
                    $this->pullTaxes($config, $userId);
                    $this->pullAccounts($config, $userId);
                    $this->pullPaymentTerms($config, $userId);
                    $this->pullVendors($config, $userId);
                    $this->pullPayments($config, $userId);
                    //$this->pullDiscounts($config,$userId);
                    break;

                case 'invoices':
                    $this->pullInvoices($config, $userId);
                    break;

                case 'products':
                    $this->pullProducts($config, $userId);
                    break;

                case 'customers':
                    $this->pullCustomers($config, $userId);
                    break;

                case 'journals':
                    $this->pullJournals($config, $userId);
                    break;

                case 'taxes':
                    $this->pullTaxes($config, $userId);
                    break;

                case 'accounts':
                    $this->pullAccounts($config, $userId);
                    break;

                case 'payment_terms':
                    $this->pullPaymentTerms($config, $userId);
                    break;

                case 'vendors':
                    $this->pullVendors($config, $userId);
                    break;

                case 'payments':
                    $this->pullPayments($config, $userId);
                    break;

                case 'discounts':
                    $this->pullDiscounts($config, $userId);
                    break;

                default:
                    Log::info('Invalid model option provided, opting all.');
                    $this->pullInvoices($config, $userId);
                    $this->pullProducts($config, $userId);
                    $this->pullCustomers($config, $userId);
                    $this->pullJournals($config, $userId);
                    $this->pullTaxes($config, $userId);
                    $this->pullAccounts($config, $userId);
                    $this->pullPaymentTerms($config, $userId);
                    $this->pullVendors($config, $userId);
                    $this->pullPayments($config, $userId);
                    //$this->pullDiscounts($config,$userId);
                    break;
            }
        }
    }

    protected function pullDiscounts($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $discounts = $this->odooService->getDiscounts($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);
                //dd('discounts',$discounts);
            } catch (\Exception $e) {
                Log::error('Error pulling discounts: ' . $e->getMessage());
                sleep(5); // Wait before retrying
            }
        }
    }

    protected function pullInvoices($config, $userId)
    {
        $offset = 0;
        $limit = 25;

        while (true) {
            try {
                $invoices = $this->odooService->getInvoices($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);
                if (empty($invoices)) {
                    Log::info('No invoices found for user .' . $userId);
                    break;
                }

                foreach ($invoices as $inv) {
                    $this->processInvoice($inv, $config, $userId);
                }

                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary
            } catch (\Exception $e) {
                Log::error('Error pulling invoices: ' . $e->getMessage());
                $offset += $limit;
                continue;
                //sleep(5);
            }
        }

        Log::info('All invoices pulled successfully for user - ' . $userId);
    }

    protected function processInvoice($inv, $config, $userId)
    {
        try {
            $checkExistingInvoice = OdooInvoice::where('odoo_invoice_id', $inv['id'])
                ->where('merchant_company_id', $config->company_id)
                ->first();

            if (!$checkExistingInvoice) {
                $odoo_invoice = new OdooInvoice();
                $odoo_invoice->user_id = $userId;
                $odoo_invoice->odoo_invoice_id = $inv['id'];
                $odoo_invoice->merchant_company_id = $config->company_id;
                $odoo_invoice->due_date = @$inv['invoice_date_due'];
                $odoo_invoice->currency = @$inv['currency_id'][1];
                $odoo_invoice->customer_name = @$inv['partner_name'];
                $odoo_invoice->customer_email = @$inv['partner_email'];
                $odoo_invoice->status = $inv['state'];
                $odoo_invoice->total_amount = $inv['amount_total'];
                $odoo_invoice->notes = @$inv['narration'];
                $odoo_invoice->line_items_data = json_encode($inv['line_items']);
                $odoo_invoice->json_data = json_encode($inv);
                $odoo_invoice->save();

                Log::info('Invoice inserted in odoo invoice table having odoo id: ' . $inv['id'] . ' and user: ' . $userId);
            } else {
                /* Updating record */
                $checkExistingInvoice->due_date = @$inv['invoice_date_due'];
                $checkExistingInvoice->currency = @$inv['currency_id'][1];
                $checkExistingInvoice->customer_name = @$inv['partner_name'];
                $checkExistingInvoice->customer_email = @$inv['partner_email'];
                $checkExistingInvoice->status = $inv['state'];
                $checkExistingInvoice->total_amount = $inv['amount_total'];
                $checkExistingInvoice->notes = @$inv['narration'];
                $checkExistingInvoice->line_items_data = json_encode($inv['line_items']);
                $checkExistingInvoice->json_data = json_encode($inv);
                $checkExistingInvoice->save();

                Log::info('Data updated for invoice having odoo id: ' . $inv['id'] . ' and system id ' . $checkExistingInvoice['id']);

            }
        } catch (\Exception $e) {
            Log::error('Error processing invoice: ' . $e->getMessage());
        }
    }

    protected function pullProducts($config, $userId)
    {
        $offset = 0;
        $limit = 25;

        while (true) {
            try {
                $products = $this->odooService->getAllProducts($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);

                if (empty($products)) {
                    Log::info('No products found for user .' . $userId);
                    break;
                }

                foreach ($products as $product) {
                    $this->processProduct($product, $config, $userId);
                }

                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary
            } catch (\Exception $e) {
                Log::error('Error pulling products: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }

        Log::info('All products pulled successfully for user - ' . $userId);
    }

    protected function processProduct($product, $config, $userId)
    {
        try {
            $checkExistingProduct = OdooProduct::where('odoo_id', $product['id'])
                ->where('company_id', $config->company_id)
                ->first();

            if (!$checkExistingProduct) {
                $odoo_product = new OdooProduct();
                $odoo_product->user_id = $userId;
                $odoo_product->company_id = $config->company_id;
                $odoo_product->odoo_id = $product['id'];
                $odoo_product->name = $product['display_name'];
                $odoo_product->list_price = $product['list_price'];
                $odoo_product->standard_price = $product['standard_price'];
                $odoo_product->type = $product['type'];

                $description = 'No description available';
                if (!empty($product['description_sale'])) {
                    $description = $product['description_sale'];
                } elseif (!empty($product['description'])) {
                    $description = $product['description'];
                } elseif (!empty($product['description_purchase'])) {
                    $description = $product['description_purchase'];
                } elseif (!empty($product['description_picking'])) {
                    $description = $product['description_picking'];
                }
                $odoo_product->description = $description;
                $odoo_product->json_data = json_encode($product);
                $odoo_product->save();

                Log::info('Product inserted in odoo product table having odoo id: ' . $product['id'] . ' and user: ' . $userId);
            } else {
                /* Updating record */
                $checkExistingProduct->name = $product['display_name'];
                $checkExistingProduct->list_price = $product['list_price'];
                $checkExistingProduct->standard_price = $product['standard_price'];
                $checkExistingProduct->type = $product['type'];

                $description = 'No description available';
                if (!empty($product['description_sale'])) {
                    $description = $product['description_sale'];
                } elseif (!empty($product['description'])) {
                    $description = $product['description'];
                } elseif (!empty($product['description_purchase'])) {
                    $description = $product['description_purchase'];
                } elseif (!empty($product['description_picking'])) {
                    $description = $product['description_picking'];
                }
                $checkExistingProduct->description = $description;
                $checkExistingProduct->json_data = json_encode($product);
                $checkExistingProduct->save();

                Log::info('Data updated for product having odoo id: ' . $product['id'] . ' and system id ' . $checkExistingProduct['id']);
            }
        } catch (\Exception $e) {
            Log::error('Error processing product: ' . $e->getMessage());
        }
    }

    protected function pullCustomers($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                //dd('config',$config);
                $customers = $this->odooService->getCustomers($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);
                if (empty($customers)) {
                    Log::info('No customers found for user .' . $userId);
                    break;
                }
                foreach ($customers as $cus) {
                    $this->processCustomer($cus, $config, $userId);
                }

                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary

            } catch (\Exception $e) {
                Log::error('Error pulling customers: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }

        Log::info('All customers pulled successfully for user - ' . $userId);
    }

    protected function processCustomer($cus, $config, $userId)
    {
        $checkExistingCustomer = OdooCustomer::where('odoo_id', $cus['id'])->where('company_id', $config->company_id)->first();

        if (!$checkExistingCustomer) {
            $new = new OdooCustomer();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $cus['id'];
            $new->name = $cus['name'];
            $new->email = $cus['email'];
            $new->phone = $cus['phone'];
            $new->street = $cus['street'];
            $new->city = $cus['city'];
            $new->country = $cus['country_id'][1] ?? '';
            $new->json_data = json_encode($cus, true);
            $new->save();

            Log::info('Customer inserted in odoo customer table having odoo id: ' . $cus['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */
            $checkExistingCustomer->name = $cus['name'];
            $checkExistingCustomer->email = $cus['email'];
            $checkExistingCustomer->phone = $cus['phone'];
            $checkExistingCustomer->street = $cus['street'];
            $checkExistingCustomer->city = $cus['city'];
            $checkExistingCustomer->country = $cus['country_id'][1] ?? '';
            $checkExistingCustomer->json_data = json_encode($cus, true);
            $checkExistingCustomer->save();

            Log::info('Data updated for customer having odoo id: ' . $cus['id'] . ' and system id ' . $checkExistingCustomer['id']);

        }
    }

    protected function pullJournals($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $journals = $this->odooService->getJournals($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);

                if (empty($journals)) {
                    Log::info('No journals found for user .' . $userId);
                    break;
                }

                foreach ($journals as $jr) {
                    $this->processJournal($jr, $config, $userId);
                }

                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary

            } catch (\Exception $e) {
                Log::error('Error pulling journals: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }

        Log::info('All journals pulled successfully for user - ' . $userId);
    }

    protected function processJournal($jr, $config, $userId)
    {
        $checkExistingJournal = OdooJournal::where('odoo_id', $jr['id'])->where('company_id', $config->company_id)->first();

        if (!$checkExistingJournal) {
            $new = new OdooJournal();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $jr['id'];
            $new->name = $jr['name'];
            $new->code = $jr['code'];
            $new->type = $jr['type'];
            $new->json_data = json_encode($jr, true);
            $new->save();

            Log::info('Journal inserted in odoo journal table having odoo id: ' . $jr['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */
            $checkExistingJournal->name = $jr['name'];
            $checkExistingJournal->code = $jr['code'];
            $checkExistingJournal->type = $jr['type'];
            $checkExistingJournal->json_data = json_encode($jr, true);
            $checkExistingJournal->save();

            Log::info('Data updated for journal having odoo id: ' . $jr['id'] . ' and system id ' . $checkExistingJournal['id']);

        }
    }

    protected function pullTaxes($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $taxes = $this->odooService->getAllTaxes($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);

                if (empty($taxes)) {
                    Log::info('No taxes found for user .' . $userId);
                    break;
                }

                foreach ($taxes as $tx) {
                    $this->processTax($tx, $config, $userId);
                }

                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary

            } catch (\Exception $e) {
                Log::error('Error pulling taxes: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }

        Log::info('All taxes pulled successfully for user - ' . $userId);
    }

    protected function processTax($tx, $config, $userId)
    {
        $checkExistingTax = OdooTax::where('odoo_id', $tx['id'])->where('company_id', $config->company_id)->first();

        if (!$checkExistingTax) {
            $new = new OdooTax();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $tx['id'];
            $new->name = $tx['name'];
            $new->amount = $tx['amount'];
            $new->amount_type = $tx['amount_type'];
            $new->json_data = json_encode($tx, true);
            $new->save();

            Log::info('Tax inserted in odoo tax table having odoo id: ' . $tx['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */

            $checkExistingTax->name = $tx['name'];
            $checkExistingTax->amount = $tx['amount'];
            $checkExistingTax->amount_type = @$tx['amount_type'];
            $checkExistingTax->json_data = json_encode($tx, true);
            $checkExistingTax->save();

            Log::info('Data updated for tax having odoo id: ' . $tx['id'] . ' and system id ' . $checkExistingTax['id']);

        }
    }

    protected function pullAccounts($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $accounts = $this->odooService->getAccounts($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);

                if (empty($accounts)) {
                    Log::info('No accounts found for user .' . $userId);
                    break;
                }

                foreach ($accounts as $acc) {
                    $this->processAccount($acc, $config, $userId);
                }

                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary
            } catch (\Exception $e) {
                Log::error('Error pulling accounts: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }

        Log::info('All accounts pulled successfully for user - ' . $userId);
    }

    protected function processAccount($acc, $config, $userId)
    {
        $checkExistingAccount = OdooAccount::where('odoo_id', $acc['id'])->where('company_id', $config->company_id)->first();
        if (!$checkExistingAccount) {
            $new = new OdooAccount();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $acc['id'];
            $new->name = $acc['name'];
            $new->opening_debit = $acc['opening_debit'];
            $new->opening_credit = $acc['opening_credit'];
            $new->opening_balance = $acc['opening_balance'];
            $new->current_balance = $acc['current_balance'];
            $new->display_name = $acc['display_name'];
            $new->json_data = json_encode($acc, true);
            $new->save();

            Log::info('Account inserted in odoo account table having odoo id: ' . $acc['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */
            $checkExistingAccount->name = $acc['name'];
            $checkExistingAccount->opening_debit = $acc['opening_debit'];
            $checkExistingAccount->opening_credit = $acc['opening_credit'];
            $checkExistingAccount->opening_balance = $acc['opening_balance'];
            $checkExistingAccount->current_balance = $acc['current_balance'];
            $checkExistingAccount->display_name = $acc['display_name'];
            $checkExistingAccount->json_data = json_encode($acc, true);
            $checkExistingAccount->save();

            Log::info('Data updated for account having odoo id: ' . $acc['id'] . ' and system id ' . $checkExistingAccount['id']);
        }
    }

    protected function pullPaymentTerms($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $payment_terms = $this->odooService->getPaymentTerms($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);

                if (empty($payment_terms)) {
                    Log::info('No payment_terms found for user .' . $userId);
                    break;
                }

                foreach ($payment_terms as $pt) {
                    $this->processPaymentTerm($pt, $config, $userId);
                }
                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary
            } catch (\Exception $e) {
                Log::error('Error pulling payment terms: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }
        Log::info('All payment terms pulled successfully for user - ' . $userId);
    }

    protected function processPaymentTerm($pt, $config, $userId)
    {
        $checkExistingPaymentTerm = OdooPaymentTerm::where('odoo_id', $pt['id'])->where('company_id', $config->company_id)->first();

        if (!$checkExistingPaymentTerm) {
            $new = new OdooPaymentTerm();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $pt['id'];
            $new->name = $pt['name'];
            $new->json_data = json_encode($pt, true);
            $new->save();

            Log::info('Payment term inserted in odoo payment term table having odoo id: ' . $pt['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */
            $checkExistingPaymentTerm->name = $pt['name'];
            $checkExistingPaymentTerm->json_data = json_encode($pt, true);
            $checkExistingPaymentTerm->save();

            Log::info('Data updated for payment term having odoo id: ' . $pt['id'] . ' and system id ' . $checkExistingPaymentTerm['id']);

        }
    }

    protected function pullVendors($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $vendors = $this->odooService->getVendors($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);
                if (empty($vendors)) {
                    Log::info('No vendors found for user .' . $userId);
                    break;
                }
                foreach ($vendors as $v) {
                    $this->processVendor($v, $config, $userId);
                }
                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary
            } catch (\Exception $e) {
                Log::error('Error pulling payment terms: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }
        Log::info('All vendors pulled successfully for user - ' . $userId);
    }

    protected function processVendor($v, $config, $userId)
    {
        $checkExistingVendor = OdooVendor::where('odoo_id', $v['id'])->where('company_id', $config->company_id)->first();

        if (!$checkExistingVendor) {
            $new = new OdooVendor();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $v['id'];
            $new->name = $v['name'];
            $new->timezone = $v['tz'];
            $new->email = $v['email'];
            $new->company_type = $v['company_type'];
            $new->json_data = json_encode($v, true);
            $new->save();

            Log::info('Vendor inserted in odoo vendor table having odoo id: ' . $v['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */
            $checkExistingVendor->name = $v['name'];
            $checkExistingVendor->timezone = $v['tz'];
            $checkExistingVendor->email = $v['email'];
            $checkExistingVendor->company_type = $v['company_type'];
            $checkExistingVendor->json_data = json_encode($v, true);
            $checkExistingVendor->save();

            Log::info('Data updated for vendor having odoo id: ' . $v['id'] . ' and system id ' . $checkExistingVendor['id']);
        }
    }

    protected function pullPayments($config, $userId)
    {
        $offset = 0;
        $limit = 25;
        while (true) {
            try {
                $payments = $this->odooService->getPayments($config->db_name, $config->company_url, $config->user_email, $config->api_token, $offset, $limit);
                if (empty($payments)) {
                    Log::info('No payments found for user .' . $userId);
                    break;
                }
                foreach ($payments as $p) {
                    $this->processPayment($p, $config, $userId);
                }
                $offset += $limit;
                sleep(0.5); // Adjust sleep duration if necessary
            } catch (\Exception $e) {
                Log::error('Error pulling payment terms: ' . $e->getMessage());
                $offset += $limit;
                continue;
            }
        }
        Log::info('All payments pulled successfully for user - ' . $userId);
    }

    protected function processPayment($p, $config, $userId)
    {
        $checkExistingPayment = OdooPayment::where('odoo_id', $p['id'])->where('company_id', $config->company_id)->first();

        if (!$checkExistingPayment) {
            $new = new OdooPayment();
            $new->user_id = $userId;
            $new->company_id = $config->company_id;
            $new->odoo_id = $p['id'];
            $new->name = $p['name'];
            $new->date = $p['date'];
            $new->amount = $p['amount'];
            $new->payment_type = $p['payment_type'];
            $new->partner_id = @$p['partner_id'][0];
            $new->journal_id = @$p['journal_id'][0];
            $new->json_data = json_encode($p, true);
            $new->save();

            Log::info('Payment inserted in odoo payment table having odoo id: ' . $p['id'] . ' and user: ' . $userId);
        } else {
            /* updating record */
            $checkExistingPayment->name = $p['name'];
            $checkExistingPayment->date = $p['date'];
            $checkExistingPayment->amount = $p['amount'];
            $checkExistingPayment->payment_type = $p['payment_type'];
            $checkExistingPayment->partner_id = @$p['partner_id'][0];
            $checkExistingPayment->journal_id = @$p['journal_id'][0];
            $checkExistingPayment->json_data = json_encode($p, true);
            $checkExistingPayment->save();

            Log::info('Data updated for payment having odoo id: ' . $p['id'] . ' and system id ' . $checkExistingPayment['id']);
        }
    }
}