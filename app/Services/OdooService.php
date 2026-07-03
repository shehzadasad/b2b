<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use App\Models\OdooDatabaseModels\OdooInvoice;

class OdooService
{
    protected $client;

    public function __construct()
    {
        $this->client = new Client();
    }

    private function authenticate($db, $url, $username, $password)
    {
        $response = $this->client->post($url . '/jsonrpc', [
            'json' => [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => [
                    'service' => 'common',
                    'method' => 'login',
                    'args' => [
                        $db,
                        $username,
                        $password,
                    ],
                ],
                'id' => time(),
            ],
        ]);

        $result = json_decode($response->getBody()->getContents(), true);
        return $result['result'];
    }

    public function call($db, $url, $username, $password, $model, $method, $params)
    {
        $uid = $this->authenticate($db, $url, $username, $password);
        $response = $this->client->post($url . '/jsonrpc', [
            'json' => [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => [
                    'service' => 'object',
                    'method' => 'execute_kw',
                    'args' => [
                        $db,
                        $uid,
                        $password,
                        $model,
                        $method,
                        $params,
                    ],
                ],
                'id' => time(),
            ],
        ]);
        try {
            $responseBody = $response->getBody()->getContents();
            Log::info('Odoo Response - ' . $responseBody);

            $result = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('JSON decode error: ' . json_last_error_msg());
            }

            if (!isset($result['result'])) {
                throw new \Exception('Invalid response structure: ' . $responseBody);
            }

            return $result['result'];
        } catch (\Exception $exception) {
            Log::error('Odoo Exception - ' . $exception->getMessage());
        }
    }

    public function getModelFields($db, $url, $username, $password, $model)
    {
        $method = 'fields_get';
        $params = [[]];

        return $this->call($db, $url, $username, $password, $model, $method, $params);
    }

    public function getFinancialReport($db, $url, $username, $password, $reportType, $dateFrom, $dateTo)
    {
        $model = 'account.financial.report';
        $method = 'get_report_values';

        $params = [
            [
                'report_name' => $reportType,
                'data' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'company_id' => 1,  // Adjust this to your company ID
                    'filter_unfold_all' => true,
                ],
            ],
        ];

        $result = $this->call($db, $url, $username, $password, $model, $method, $params);

        if (!$result) {
            Log::error("Failed to fetch $reportType report. Result is empty.");
            return null;
        }

        if (!is_array($result)) {
            Log::error("Unexpected result type for $reportType report: " . gettype($result));
            return null;
        }

        Log::info("Raw result for $reportType report: " . json_encode($result));

        if (!isset($result['report_name']) || !isset($result['lines'])) {
            Log::error("Missing expected keys in $reportType report result.");
            return null;
        }

        return $this->formatReportData($result);
    }

    private function formatReportData($reportData)
    {
        $formattedData = [
            'report_name' => $reportData['report_name'] ?? '',
            'date_from' => $reportData['data']['date_from'] ?? '',
            'date_to' => $reportData['data']['date_to'] ?? '',
            'lines' => [],
        ];

        if (!isset($reportData['lines']) || !is_array($reportData['lines'])) {
            Log::error("Missing or invalid 'lines' in report data.");
            return $formattedData;
        }

        foreach ($reportData['lines'] as $line) {
            $formattedLine = [
                'id' => $line['id'] ?? '',
                'name' => $line['name'] ?? '',
                'level' => $line['level'] ?? 0,
                'columns' => [],
            ];

            if (isset($line['columns']) && is_array($line['columns'])) {
                foreach ($line['columns'] as $column) {
                    $formattedLine['columns'][] = [
                        'name' => $column['name'] ?? '',
                        'value' => $column['no_format'] ?? 0,
                    ];
                }
            } else {
                Log::warning("Missing or invalid 'columns' for line: " . json_encode($line));
            }

            $formattedData['lines'][] = $formattedLine;
        }

        return $formattedData;
    }

    public function getInventory($db, $url, $username, $password)
    {
        try {
            $inventory = $this->call($db, $url, $username, $password, 'stock.quant', 'search_read', [
                [], // Domain (optional, add filters as needed)
                ['product_id', 'location_id', 'quantity'] // Fields to retrieve
            ]);

            // Fetch product details for each stock quantity
            if ($inventory) {
                foreach ($inventory as &$item) {
                    $item['product_details'] = $this->getProductDetails($db, $url, $username, $password, $item['product_id'][0]);
                }
            }

            return $inventory;
        } catch (Exception $e) {
            Log::error('Exception while pulling odoo inventory - ' . $e->getMessage());
            return null;
        }
    }

    public function getPayments($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'account.payment';
        $method = 'search_read';
        $params = [
            [['state', '=', 'posted']],
            ['name', 'date', 'amount', 'payment_type', 'partner_id', 'journal_id'],
            $offset,
            $limit
        ];

        Log::info("Attempting to list available payments");

        try {
            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result === null) {
                Log::error("Failed to list available payments. Result is null.");
                return null;
            }

            Log::info("Available payments: " . json_encode($result));

            return $result;
        } catch (\Exception $e) {
            Log::error("Exception while fetching payments - " . $e->getMessage());
            return null;
        }
    }

    public function getJournals($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'account.journal';
        $method = 'search_read';
        $params = [
            [], // Domain to filter journals if needed
            [], // Fields to retrieve
            $offset,
            $limit
        ];

        Log::info("Attempting to retrieve journals");

        try {
            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result === null) {
                Log::error("Failed to retrieve journals. Result is null.");
                return null;
            }

            Log::info("Retrieved journals: " . json_encode($result));

            return $result;
        } catch (\Exception $e) {
            Log::error("Exception while fetching journals - " . $e->getMessage());
            return null;
        }
    }

    public function getPaymentTerms($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'account.payment.term';
        $method = 'search_read';
        $params = [
            [], // No filters, retrieve all payment terms
            [], // Fields to retrieve
            $offset,
            $limit
        ];

        try {
            $paymentTerms = $this->call($db, $url, $username, $password, $model, $method, $params);
            return $paymentTerms;
        } catch (\Exception $e) {
            Log::error('Exception while getting payment terms - ' . $e->getMessage());
            return null;
        }
    }

    public function getInvoices($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $invoices = $this->call($db, $url, $username, $password, 'account.move', 'search_read', [
            [['move_type', '=', 'out_invoice']], // Adjust the domain if necessary
            [
                'name',
                'partner_id',
                'amount_total',
                'state',
                'invoice_date',
                'invoice_origin',
                'currency_id',
                'invoice_payment_term_id',
                'payment_state',
                'invoice_user_id',
                'company_id',
                'create_date',
                'write_date',
                'invoice_line_ids',
                'invoice_date_due',
                'narration'
            ],
            $offset,
            $limit
        ]);
        if ($invoices === null) {
            Log::error("Failed to list available invoices. Result is null.");
            return null;
        }

        // Fetch details of the line items
        foreach ($invoices as &$invoice) {
            Log::info('Invoice pull.');
            $partner_id = $invoice['partner_id'][0];
            $partnerDetails = $this->getPartnerDetails($db, $url, $username, $password, $partner_id);

            if ($partnerDetails) {
                Log::info('partner details' . json_encode($partnerDetails));
                $invoice['partner_name'] = $partnerDetails['name'];
                $invoice['partner_email'] = $partnerDetails['email'];
            } else {
                $invoice['partner_name'] = $invoice['partner_id'][1];
                $invoice['partner_email'] = @$invoice['invoice_user_id'][1];
            }

            if (!empty($invoice['invoice_line_ids'])) {
                $invoice['line_items'] = $this->getLineItems($db, $url, $username, $password, $invoice['invoice_line_ids']);
            }
        }
        return $invoices;
    }

    public function getInvoice($db, $url, $username, $password, $invoiceId)
    {
        $model = 'account.move';  // Odoo model for invoices
        $method = 'search_read';  // Method to search and read records

        // Define the search criteria and the fields to retrieve
        $params = [
            [['id', '=', $invoiceId]], // Add criteria to search the invoice by ID
            [] // Fields to retrieve (empty array will return all fields)
        ];

        try {
            // Call the Odoo API to fetch the invoice details
            $invoice = $this->call($db, $url, $username, $password, $model, $method, $params);
            return $invoice;
        } catch (\Exception $e) {
            // Log the exception in case of an error
            Log::error('Exception while getting invoice - ' . $e->getMessage());
            return null;
        }
    }


    public function getLineItems($db, $url, $username, $password, $line_ids)
    {
        $line_items = $this->call($db, $url, $username, $password, 'account.move.line', 'search_read', [
            [['id', 'in', $line_ids]],
            ['id', 'name', 'quantity', 'price_unit', 'price_total', 'account_id', 'product_id', 'tax_ids']
        ]);

        if ($line_items === null) {
            Log::error("Failed to list available line items. Result is null.");
            return null;
        }

        // Fetch tax details for each line item
        foreach ($line_items as &$line_item) {
            if (!empty($line_item['tax_ids'])) {
                $line_item['tax_details'] = $this->getTaxes($db, $url, $username, $password, $line_item['tax_ids']);
                //dd('1',$line_item);
            }

            if (!empty($line_item['product_id'])) {
                $line_item['product_details'] = $this->getProductDetails($db, $url, $username, $password, $line_item['product_id'][0]);
            }

            if (!empty($line_item['account_id'])) {
                $line_item['account_details'] = $this->getAccountDetails($db, $url, $username, $password, $line_item['account_id'][0]);
            }
        }
        return $line_items;
    }

    public function getTaxes($db, $url, $username, $password, $tax_ids)
    {
        // Fetch tax details
        return $this->call($db, $url, $username, $password, 'account.tax', 'search_read', [
            [['id', 'in', $tax_ids]],
            []
        ]);
    }

    public function getAllTaxes($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'account.tax';
        $method = 'search_read';
        $params = [
            [], // Domain to filter taxes if needed
            ['id', 'name', 'amount', 'amount_type'], // Fields to retrieve
            $offset,
            $limit
        ];

        Log::info("Attempting to retrieve taxes");

        try {
            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result === null) {
                Log::error("Failed to retrieve taxes. Result is null.");
                return null;
            }

            Log::info("Retrieved taxes: " . json_encode($result));

            return $result;
        } catch (\Exception $e) {
            Log::error("Exception while fetching taxes - " . $e->getMessage());
            return null;
        }
    }


    public function getProductDetails($db, $url, $username, $password, $product_id)
    {
        // Fetch product details
        return $this->call($db, $url, $username, $password, 'product.product', 'read', [
            [$product_id],
            ['name', 'description', 'list_price', 'default_code', 'categ_id'] // Adjust fields as per your requirement
        ]);
    }

    public function getAccountDetails($db, $url, $username, $password, $account_id)
    {
        // Fetch account details
        return $this->call($db, $url, $username, $password, 'account.account', 'read', [
            [$account_id],
            ['code', 'name'] // Adjust fields as per your requirement
        ]);
    }

    public function listReports($db, $url, $username, $password)
    {
        $model = 'account.financial.report';
        $method = 'search_read';
        $params = [
            [],
            ['name', 'type', 'report_name']
        ];

        Log::info("Attempting to list available financial reports");

        $result = $this->call($db, $url, $username, $password, $model, $method, $params);

        if ($result === null) {
            Log::error("Failed to list available reports. Result is null.");
            return null;
        }

        Log::info("Available reports: " . json_encode($result));

        return $result;
    }

    public function getCustomers($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {

        // Search for customers
        $customerIds = $this->call($db, $url, $username, $password, 'res.partner', 'search', [
            [['customer_rank', '>', 0]],
            $offset,
            $limit
        ]);

        if (empty($customerIds)) {
            return [];
        }

        // Retrieve customer details
        $customers = $this->call($db, $url, $username, $password, 'res.partner', 'read', [
            $customerIds,
            []
        ]);

        return $customers;
    }

    public function createCustomer($db, $url, $username, $password, $customerData)
    {
        $model = 'res.partner';
        $method = 'create';

        $params = [
            [
                'name' => $customerData['name'],
                'email' => $customerData['email'],
                'phone' => $customerData['phone'],
                'company_type' => 'company', // or 'person' if it's an individual
                'customer_rank' => 1, // This makes the record a customer
                // Add other fields as necessary
            ]
        ];

        try {
            $customerId = $this->call($db, $url, $username, $password, $model, $method, $params);
            Log::info('Created odoo customer with ID: ' . $customerId . ' for username ' . $username . ' having company url ' . $url);
            return $customerId;
        } catch (\Exception $e) {
            Log::error('Exception while creating customer - ' . $e->getMessage());
            return null;
        }
    }

    public function getVendors($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        // Search for vendors
        $vendorIds = $this->call($db, $url, $username, $password, 'res.partner', 'search', [
            [['is_company', '=', true], ['supplier_rank', '>', 0]],
            $offset,
            $limit
        ]);

        if (empty($vendorIds)) {
            return [];
        }

        // Retrieve vendor details
        $vendors = $this->call($db, $url, $username, $password, 'res.partner', 'read', [
            $vendorIds,
            []
        ]);

        return $vendors;
    }

    public function getAllProducts($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        try {
            // Fetch all products
            $products = $this->call($db, $url, $username, $password, 'product.product', 'search_read', [
                [], // Domain (optional: add filters if needed)
                [], // Fields to retrieve
                $offset,
                $limit
            ]);

            if ($products === null) {
                Log::error("Failed to retrieve products. Result is null.");
                return null;
            }

            // Optionally, you can process the products further here if needed

            return $products;
        } catch (\Exception $e) {
            Log::error("Exception while fetching products - " . $e->getMessage());
            return null;
        }
    }

    public function getDiscounts($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'product.pricelist.item';
        $method = 'search_read';
        $params = [
            [['compute_price', '!=', 'fixed']], // This will get items with percentage discounts
            [
                'pricelist_id',
                'product_tmpl_id',
                'product_id',
                'compute_price',
                'fixed_price',
                'percent_price',
                'date_start',
                'date_end',
                'min_quantity',
                'applied_on',
            ],
            $offset,
            $limit
        ];

        try {
            Log::info("Attempting to retrieve discounts (pricelist items)");

            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result === null) {
                Log::error("Failed to retrieve discounts. Result is null.");
                return null;
            }

            // Process the results to make them more readable
            $processedDiscounts = [];
            foreach ($result as $item) {
                $discount = [
                    'id' => $item['id'],
                    'pricelist' => $item['pricelist_id'][1],
                    'product_template' => $item['product_tmpl_id'] ? $item['product_tmpl_id'][1] : null,
                    'product' => $item['product_id'] ? $item['product_id'][1] : null,
                    'discount_type' => $item['compute_price'],
                    'fixed_price' => $item['fixed_price'],
                    'percent_discount' => $item['percent_price'],
                    'start_date' => $item['date_start'],
                    'end_date' => $item['date_end'],
                    'min_quantity' => $item['min_quantity'],
                    'applied_on' => $item['applied_on'],
                ];
                $processedDiscounts[] = $discount;
            }

            Log::info("Retrieved " . count($processedDiscounts) . " discounts");

            return $processedDiscounts;
        } catch (\Exception $e) {
            Log::error("Exception while fetching discounts - " . $e->getMessage());
            return null;
        }
    }

    public function getAccounts($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'account.account';
        $method = 'search_read';
        $params = [
            [], // No filters, retrieve all accounts
            [], // Fields to retrieve
            $offset,
            $limit
        ];

        try {
            $accounts = $this->call($db, $url, $username, $password, $model, $method, $params);
            return $accounts;
        } catch (\Exception $e) {
            Log::error('Exception while getting accounts - ' . $e->getMessage());
            return null;
        }
    }

    /*public function createInvoice($db, $url, $username, $password, $invoiceData)
    {
        $model = 'account.move';
        $createMethod = 'create';
        $writeMethod = 'write';

        // Prepare all invoice lines
        $invoiceLines = [];
        foreach ($invoiceData['invoice_lines'] as $line) {
            $invoiceLines[] = [
                0, 0, [
                    'product_id' => $line['product_id'],
                    'name' => $line['name'],
                    'quantity' => floatval($line['quantity']),
                    'price_unit' => floatval($line['price_unit']),
                    'account_id' => $line['account_id'],
                    'display_type' => 'product',
                ]
            ];
        }

        try {
            // Create invoice with all line items at once
            $params = [
                [
                    'move_type' => 'out_invoice',
                    'partner_id' => $invoiceData['partner_id'],
                    'invoice_date' => $invoiceData['invoice_date'],
                    'invoice_date_due' => $invoiceData['invoice_date_due'],
                    'invoice_line_ids' => $invoiceLines,
                    //'journal_id' => $invoiceData['journal_id']
                ]
            ];

            dd('paramss',$params);


            Log::info('Creating invoice with params:', $params);
            $invoiceId = $this->call($db, $url, $username, $password, $model, $createMethod, $params);
            Log::info('Invoice created with ID:', ['invoice_id' => $invoiceId]);

            // Fetch and log the final invoice details
            $readMethod = 'read';
            $readFields = ['id', 'name', 'invoice_line_ids', 'amount_total'];
            $readParams = [$invoiceId, $readFields];
            $invoiceDetails = $this->call($db, $url, $username, $password, $model, $readMethod, $readParams);
            Log::info('Final Invoice Details:', $invoiceDetails);

            // Fetch details of each line item
            if (!empty($invoiceDetails[0]['invoice_line_ids'])) {
                $lineModel = 'account.move.line';
                $lineFields = ['id', 'product_id', 'name', 'quantity', 'price_unit', 'account_id'];
                $lineParams = [$invoiceDetails[0]['invoice_line_ids'], $lineFields];
                $lineDetails = $this->call($db, $url, $username, $password, $lineModel, $readMethod, $lineParams);
                Log::info('Line Item Details:', $lineDetails);
            }

            return $invoiceId;
        } catch (\Exception $e) {
            Log::error('Exception while creating invoice in Odoo system - ' . $e->getMessage());
            return null;
        }
    }*/

    public function createInvoice($db, $url, $username, $password, $invoiceData)
    {
        Log::info('Request for creating invoice in Odoo - ' . json_encode($invoiceData));
        $model = 'account.move';
        $method = 'create';

        // Construct the invoice line items
        $invoiceLines = [];
        foreach ($invoiceData['invoice_lines'] as $key => $line) {
            if (isset($line['tax_id'])) {
                $invoiceLines[] = [
                    0,
                    0,
                    [
                        'product_id' => $line['product_id'],
                        'name' => $line['name'],
                        'quantity' => floatval($line['quantity']),
                        'price_unit' => floatval($line['price_unit']),
                        'account_id' => $line['account_id'],
                        'tax_ids' => [[4, $line['tax_id'], 0]]
                    ]
                ];
            } else {
                $invoiceLines[] = [
                    0,
                    0,
                    [
                        'product_id' => $line['product_id'],
                        'name' => $line['name'],
                        'quantity' => floatval($line['quantity']),
                        'price_unit' => floatval($line['price_unit']),
                        'account_id' => $line['account_id'],
                    ]
                ];
            }
        }

        if (!empty($invoiceData['financing_term_options']) && !empty($invoiceData['financing_term_options'][0][2])) {
            $daysValue = $invoiceData['financing_term_options'][0][2][0];
            $termId = $this->call(
                $db, 
                $url, 
                $username, 
                $password, 
                'payment.term.option', 
                'search', 
                [[['days', '=', $daysValue]]]
            );
            
            if ($termId) {
                $invoiceData['financing_term_options'] = [[6, 0, $termId]];
            }
        }

        // Prepare the invoice data structure
        $params = [
            [
                'move_type' => 'out_invoice', // or 'in_invoice' for vendor bills
                'partner_id' => $invoiceData['partner_id'], // Customer/Vendor ID
                'invoice_date' => $invoiceData['invoice_date'],
                'invoice_date_due' => $invoiceData['invoice_date_due'],
                'name' => $invoiceData['invoice_number'],
                'invoice_line_ids' => $invoiceLines,
                'journal_id' => $invoiceData['journal_id'],
                'payment_reference' => $invoiceData['payment_ref'],
                'invoice_origin' => $invoiceData['salesOrderId'] ?? null,
                'ref' => $invoiceData['salesOrderId'] ?? null
            ]
        ];

        // Additional optional fields
        if (!empty($invoiceData['selected_payment_term'])) {
            $params[0]['selected_payment_term'] = $invoiceData['selected_payment_term'];
        }

        if (!empty($invoiceData['payment_option'])) {
            $params[0]['payment_option'] = $invoiceData['payment_option'];
        }

        if (!empty($invoiceData['direct_payment_fee_by'])) {
            $params[0]['direct_payment_fee_by'] = $invoiceData['direct_payment_fee_by'];
        }

        if (!empty($invoiceData['financing_term_options'])) {
            $params[0]['financing_term_options'] = $invoiceData['financing_term_options'];
        }

        try {
            Log::info('Invoice creation params:', $params);

            // Create the invoice in Odoo
            $invoiceId = $this->call($db, $url, $username, $password, $model, $method, $params);
            Log::info('Odoo API Response:', ['invoice_id' => $invoiceId]);

            // Link the invoice to the sales order, if salesOrderId is provided
            if ($invoiceId && !empty($invoiceData['salesOrderId'])) {

                $saleOrderModel = 'sale.order';
                $domain = [['id', '=', $invoiceData['salesOrderId']]];
                $fields = ['order_line', 'partner_id', 'state'];
                $salesOrder = $this->call($db, $url, $username, $password, $saleOrderModel, 'search_read', 
                    [$domain, $fields]);


                Log::info('Sales order read response: ' . json_encode($salesOrder));

                if($salesOrder){
                    $this->call($db, $url, $username, $password, $saleOrderModel, 'write', [
                        [$invoiceData['salesOrderId']],
                        [
                            'invoice_ids' => [[4, $invoiceId, 0]], // Link the invoice to the sales order
                            //'state' => 'sale' // Optional: update the sales order state if required
                        ]
                    ]);
                    Log::info('Linked invoice to sales order successfully.');
                }
                
            }

            return $invoiceId;
        } catch (\Exception $e) {
            Log::error('Exception while creating invoice in Odoo system - ' . $e->getMessage());
            return null;
        }
    }


    public function linkSaleOrderToInvoice($db, $url, $username, $password, $invoiceId,$saleOrderId){
        // First get the sales order details
        $saleOrderModel = 'sale.order';
        $domain = [['id', '=', $saleOrderId]];
        $fields = ['order_line', 'partner_id', 'state'];

        $salesOrder = $this->call($db, $url, $username, $password, $saleOrderModel, 'search_read', 
            [$domain, $fields]);
        
        // Update the invoice with sales order information
        $moveModel = 'account.move';
        $this->call($db, $url, $username, $password, $moveModel, 'write', [
            [$invoiceId],
            [
                'ref' => $saleOrderId,
                'invoice_line_ids' => [[4, $salesOrder[0]['order_line'][0], 0]]
            ]
        ]);
        
        // Update the sales order
        $this->call($db, $url, $username, $password, $saleOrderModel, 'write', [
            [$saleOrderId],
            [
                'invoice_ids' => [[4, $invoiceId, 0]],
                'invoice_count' => 1
            ]
        ]);

    }
    public function setInvoiceToPosted($db, $url, $username, $password, $invoiceId){
        if ($invoiceId) {
            try {
            $model = 'account.move';
            $postMethod = 'action_post';
            $postParams = [[(int)$invoiceId]]; // Pass the invoice ID
            $this->call($db, $url, $username, $password, $model, $postMethod, $postParams);
            Log::info('Invoice posted successfully having odooID - '.$invoiceId);
            }catch(\Exception $e){
                Log::error('Error while posting invoice - '.$e->getMessage());
            }
        }
    }

    public function createInvoiceInOdooThirdPartyDB($invoice_id, $type = null, $total = null)
    {
        $merchant_user = null;
        $invoice_obj = null;
        $checkForExisting = null;
        Log::info('Process for insertion of new invoice in third party db for odoo started.');

        try {
            $new = null;
            if ($type === 'pending') {
                $invoice_obj = \App\Models\PendingInvoice::where('id', $invoice_id)->first();
                $checkForExisting = OdooInvoice::where('odoo_invoice_id',$invoice_obj->odoo_invoice_id)->where('merchant_company_id',$invoice_obj->merchant_company_id)->first();
                
                if($checkForExisting){
                    $new = $checkForExisting;
                }else{
                    $new = new OdooInvoice();
                }
                $jsonData = json_decode($invoice_obj->json_data, true);

                if ($invoice_obj->customer_user_id != null) {
                    $customer_user = \App\Models\User::where('id', $invoice_obj->customer_user_id)->first();
                    $new->customer_name = $customer_user['first_name'] . ' ' . $customer_user['last_name'];
                }

                $new->customer_email = $invoice_obj->customer_email;

                $new->due_date = $jsonData['due_date'];

                $new->notes = @$jsonData['description'];

                $items = $jsonData['items'] ?? [];

                $transformedItems = array_map(function ($item) {
                    return [
                        'product' => $item['name'],
                        'quantity' => (int) $item['qty'],
                        'price_unit' => (int) $item['price'],
                        'subtotal' => (int) $item['qty'] * (int) $item['price']
                    ];
                }, $items);

                $new->line_items_data = json_encode($transformedItems);
                $new->total_amount = $total;



            } else {
                $invoice_obj = \App\Models\Invoice::where('id', $invoice_id)->first();
                $checkForExisting = OdooInvoice::where('odoo_invoice_id',$invoice_obj->odoo_invoice_id)->where('merchant_company_id',$invoice_obj->merchant_company_id)->first();
                
                if($checkForExisting){
                    $new = $checkForExisting;
                }else{
                    $new = new OdooInvoice();
                }

                $new->total_amount = $invoice_obj->total_amount;

                $new->customer_company_id = $invoice_obj->customer_company_id;
                $new->due_date = $invoice_obj->due_date;
                $new->notes = @$invoice_obj->description;

                if ($invoice_obj->customer_user_id != null) {
                    $customer_user = \App\Models\User::where('id', $invoice_obj->customer_user_id)->first();
                    $new->customer_name = $customer_user['first_name'] . ' ' . $customer_user['last_name'];
                }

                $transformedItems = $invoice_obj->items->map(function ($item) {
                    return [
                        'product' => $item->name,
                        'quantity' => (int) $item->qty,
                        'price_unit' => (int) $item->price,
                        'subtotal' => (int) $item->price * (int) $item->qty
                    ];
                });

                $new->line_items_data = json_encode($transformedItems);
            }

            $merchant_user = \App\Models\User::where('id', $invoice_obj->merchant_user_id)->first();

            $new->merchant_company_id = $invoice_obj->merchant_company_id;
            $new->user_id = $invoice_obj->merchant_user_id;
            $new->odoo_invoice_id = $invoice_obj->odoo_invoice_id;
            $new->currency = 'USD';
            $new->status = 'posted';
            $new->user_email = $merchant_user->email;
            $new->save();

            $action = $checkForExisting ? 'updated' : 'inserted';
            Log::info("{$action} completed in third party odoo db having id - " . $new->id);
            
            return $new->id;
        } catch (\Exception $e) {
            Log::error('Error while inserting in third odoo db - ' . $e->getMessage() . ' having invoice id - ' . $invoice_id);
        }
    }

    public function searchRead($db, $url, $username, $password, $model, $domain, $fields = [])
    {
        $method = 'search_read';
        $args = [
            $domain,
            $fields
        ];
        
        return $this->call($db, $url, $username, $password, $model, $method, [$args]);
    }

    public function updateInvoice($db, $url, $username, $password, $invoiceId, $updateData)
    {
        $invoiceId = (int)$invoiceId;
        $model = 'account.move';
        $method = 'write';

        // If financing_term_options exists in update data, get the correct term ID
        if (isset($updateData['financing_term_options']) && !empty($updateData['financing_term_options'][0][2])) {
            $daysValue = $updateData['financing_term_options'][0][2][0];
            $termId = $this->call(
                $db, 
                $url, 
                $username, 
                $password, 
                'payment.term.option', 
                'search', 
                [[['days', '=', $daysValue]]]
            );
            
            if ($termId) {
                $updateData['financing_term_options'] = [[6, 0, $termId]];
            } else {
                Log::error('Payment term option not found for days: ' . $daysValue);
                return null;
            }
        }

        // Prepare parameters for update
        $params = [
            [$invoiceId],
            $updateData
        ];

        try {
            Log::info('Invoice update params:', $params);

            $isUpdated = $this->call($db, $url, $username, $password, $model, $method, $params);
            Log::info('Odoo API Response:', ['is_updated' => $isUpdated]);

            if ($isUpdated) {
                Log::info('Invoice updated successfully');
            } else {
                Log::warning('Invoice update failed');
            }
            return $isUpdated;
        } catch (\Exception $e) {
            Log::error('Exception while updating invoice in Odoo system - ' . $e->getMessage());
            return null;
        }
    }


    public function updateInvoicePaymentReference($db, $url, $username, $password, $invoiceId, $newReference)
    {
        $model = 'account.move';
        $method = 'write';

        // Prepare the update data to change the payment reference
        $updateData = [
            'payment_reference' => $newReference
        ];

        // Parameters for the API call
        $params = [
            [$invoiceId],  // ID of the invoice to update
            $updateData    // Data to update
        ];

        try {
            Log::info('Updating payment reference for invoice with ID: ' . $invoiceId, $updateData);

            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result) {
                Log::info('Invoice payment reference updated successfully', ['invoice_id' => $invoiceId, 'new_reference' => $newReference]);
                return true;
            } else {
                Log::error('Failed to update invoice payment reference', ['invoice_id' => $invoiceId, 'new_reference' => $newReference]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Exception while updating invoice payment reference in Odoo system - ' . $e->getMessage());
            return false;
        }
    }

    public function updateInvoiceToPaid($db, $url, $username, $password, $invoiceId)
    {
        $model = 'account.move';
        $method = 'write';

        // Prepare the update data to mark the invoice as paid
        $updateData = [
            'payment_state' => 'paid'
        ];

        // Parameters for the API call
        $params = [
            [$invoiceId],  // ID of the invoice to update
            $updateData    // Data to update
        ];

        try {
            Log::info('Marking invoice as paid with ID: ' . $invoiceId, $updateData);

            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result) {
                Log::info('Invoice marked as paid successfully', ['invoice_id' => $invoiceId]);

                return true;
            } else {
                Log::error('Failed to mark invoice as paid', ['invoice_id' => $invoiceId]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Exception while marking invoice as paid in Odoo system - ' . $e->getMessage());
            return false;
        }
    }

    public function getCustomer($db, $url, $username, $password, $customerId)
    {
        $model = 'res.partner';
        $method = 'search_read';

        $params = [
            [['id', '=', $customerId]], // Add criteria to search the customer by ID
            [] // Fields to retrieve
        ];

        try {
            $customer = $this->call($db, $url, $username, $password, $model, $method, $params);
            return $customer;
        } catch (\Exception $e) {
            Log::error('Exception while getting customer - ' . $e->getMessage());
            return null;
        }
    }

    public function getPartnerDetails($db, $url, $username, $password, $partnerId)
    {
        $model = 'res.partner';
        $method = 'read';
        $params = [
            [$partnerId],
            [
                'id',
                'name',
                'email',
                'phone',
                'mobile',
                'street',
                'street2',
                'city',
                'state_id',
                'zip',
                'country_id',
                'vat',
                'company_type',
                'customer_rank',
                'supplier_rank',
                'create_date',
                'write_date'
            ]
        ];

        try {
            $partnerDetails = $this->call($db, $url, $username, $password, $model, $method, $params);

            if (!$partnerDetails) {
                Log::error("Failed to fetch partner details for ID: $partnerId");
                return null;
            }

            // Since 'read' method returns an array of records, we're interested in the first (and only) record
            $partnerDetails = $partnerDetails[0];

            // Fetch state and country names if they exist
            if (!empty($partnerDetails['state_id'])) {
                $partnerDetails['state'] = $this->getStateName($db, $url, $username, $password, $partnerDetails['state_id'][0]);
            }
            if (!empty($partnerDetails['country_id'])) {
                $partnerDetails['country'] = $this->getCountryName($db, $url, $username, $password, $partnerDetails['country_id'][0]);
            }

            Log::info("Retrieved partner details for ID: $partnerId", $partnerDetails);
            return $partnerDetails;
        } catch (\Exception $e) {
            Log::error("Exception while fetching partner details for ID: $partnerId - " . $e->getMessage());
            return null;
        }
    }

    private function getStateName($db, $url, $username, $password, $stateId)
    {
        $stateName = $this->call($db, $url, $username, $password, 'res.country.state', 'read', [[$stateId], ['name']]);
        return $stateName[0]['name'] ?? null;
    }

    private function getCountryName($db, $url, $username, $password, $countryId)
    {
        $countryName = $this->call($db, $url, $username, $password, 'res.country', 'read', [[$countryId], ['name']]);
        return $countryName[0]['name'] ?? null;
    }

    public function getPaymentMethods($db, $url, $username, $password, $offset = 0, $limit = 1000)
    {
        $model = 'account.payment.method';
        $method = 'search_read';
        $params = [
            [], // Domain to filter payment methods if needed
            [], // Fields to retrieve
            $offset,
            $limit
        ];

        Log::info("Attempting to retrieve payment methods");

        try {
            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result === null) {
                Log::error("Failed to retrieve payment methods. Result is null.");
                return null;
            }

            Log::info("Retrieved payment methods: " . json_encode($result));

            return $result;
        } catch (\Exception $e) {
            Log::error("Exception while fetching payment methods - " . $e->getMessage());
            return null;
        }
    }


    public function createPaymentMethod($db, $url, $username, $password, $paymentMethodData)
    {
        $model = 'account.journal';
        $method = 'create';

        // Base params with mandatory fields
        $params = [
            'name' => $paymentMethodData['name'],
            'type' => $paymentMethodData['type'],
            'code' => $paymentMethodData['code'],
        ];

        // Add company_id only if it's provided
        if (!empty($paymentMethodData['company_id'])) {
            $params['company_id'] = $paymentMethodData['company_id'];
        }

        try {
            $paymentMethodId = $this->call($db, $url, $username, $password, $model, $method, [$params]);
            Log::info('Created payment method with ID: ' . $paymentMethodId . ' for username ' . $username . ' having company url ' . $url);
            return $paymentMethodId;
        } catch (\Exception $e) {
            Log::error('Exception while creating payment method - ' . $e->getMessage());
            return null;
        }
    }

    private function getInvoiceReceivableAccount($db, $url, $username, $password, $invoiceId)
    {
        $invoice = $this->call($db, $url, $username, $password, 'account.move', 'read', [[$invoiceId], ['line_ids']]);
        if (empty($invoice)) {
            Log::error('Invoice not found.');
            return null;
        }

        $lines = $this->call($db, $url, $username, $password, 'account.move.line', 'read', [$invoice[0]['line_ids'], ['account_id', 'account_type']]);
        foreach ($lines as $line) {
            if ($line['account_type'] == 'asset_receivable') {
                return $line['account_id'][0];
            }
        }

        Log::error('Receivable account not found in invoice lines.');
        return null;
    }

    public function createPaymentForInvoice($db, $url, $username, $password, $invoiceId, $amount)
    {
        try {
            $receivableAccountId = $this->getInvoiceReceivableAccount($db, $url, $username, $password, $invoiceId);
            if (!$receivableAccountId) {
                return null;
            }


            $invoice = $this->call($db, $url, $username, $password, 'account.move', 'read', [[$invoiceId], ['partner_id', 'currency_id']]);
            if (empty($invoice)) {
                Log::error('Invoice not found.');
                return null;
            }


            $journal = $this->call(
                $db,
                $url,
                $username,
                $password,
                'account.journal',
                'search_read',
                [[['type', '=', 'bank']]],
                ['id'],
                0,
                1
            );
            if (empty($journal)) {
                Log::error('No bank journal found.');
                return null;
            }


            $paymentMethod = $this->call(
                $db,
                $url,
                $username,
                $password,
                'account.payment.method',
                'search_read',
                [[['code', '=', 'manual'], ['payment_type', '=', 'inbound']]],
                ['id'],
                0,
                1
            );
            if (empty($paymentMethod)) {
                Log::error('No suitable payment method found.');
                return null;
            }


            $paymentData = [
                'payment_type' => 'inbound',
                'partner_type' => 'customer',
                'partner_id' => $invoice[0]['partner_id'][0],
                'amount' => $amount,
                'currency_id' => $invoice[0]['currency_id'][0],
                'date' => date('Y-m-d'),
                'journal_id' => $journal[0]['id'],
                'payment_method_id' => $paymentMethod[0]['id'],
                'destination_account_id' => $receivableAccountId,
            ];

            $paymentId = $this->call($db, $url, $username, $password, 'account.payment', 'create', [$paymentData]);

            if ($paymentId) {
                // Post the payment
                $this->call($db, $url, $username, $password, 'account.payment', 'action_post', [[$paymentId]]);

                // Get the created payment
                $payment = $this->call($db, $url, $username, $password, 'account.payment', 'read', [[$paymentId], ['move_id']]);

                if (!empty($payment) && isset($payment[0]['move_id'][0])) {
                    $paymentMoveId = $payment[0]['move_id'][0];

                    // Prepare the reconciliation data
                    $lineIds = $this->call(
                        $db,
                        $url,
                        $username,
                        $password,
                        'account.move.line',
                        'search',
                        [[['move_id', 'in', [$invoiceId, $paymentMoveId]], ['account_id', '=', $receivableAccountId], ['reconciled', '=', false]]]
                    );

                    if (!empty($lineIds)) {
                        // Perform the reconciliation
                        $this->call($db, $url, $username, $password, 'account.move.line', 'reconcile', [$lineIds]);

                        Log::info("Created payment with ID: $paymentId and reconciled with invoice ID: $invoiceId");
                        return $paymentId;
                    } else {
                        Log::error("Failed to find reconcilable move lines.");
                        return null;
                    }
                } else {
                    Log::error("Failed to retrieve payment move ID.");
                    return null;
                }
            } else {
                Log::error("Failed to create payment.");
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Exception while creating payment and reconciling - ' . $e->getMessage());
            return null;
        }
    }



    public function reconcilePaymentWithInvoice($db, $url, $username, $password, $invoiceId, $amount)
    {
        try {
            $paymentId = $this->createPaymentForInvoice($db, $url, $username, $password, $invoiceId, $amount);
            if (!$paymentId) {
                return false;
            }

            $invoice = $this->call($db, $url, $username, $password, 'account.move', 'read', [[$invoiceId], ['line_ids']]);
            $payment = $this->call($db, $url, $username, $password, 'account.payment', 'read', [[$paymentId], ['move_id']]);

            $invoiceLines = $this->call(
                $db,
                $url,
                $username,
                $password,
                'account.move.line',
                'search_read',
                [[['move_id', '=', $invoiceId], ['account_type', '=', 'asset_receivable'], ['reconciled', '=', false]]],
                ['id', 'account_id', 'account_type', 'reconciled'],
                0,
                1
            );

            $paymentLines = $this->call(
                $db,
                $url,
                $username,
                $password,
                'account.move.line',
                'search_read',
                [[['move_id', '=', $payment[0]['move_id'][0]], ['account_type', '=', 'asset_receivable'], ['reconciled', '=', false]]],
                ['id', 'account_id', 'account_type', 'reconciled'],
                0,
                1
            );

            if (empty($invoiceLines) || empty($paymentLines)) {
                Log::error("Could not find matching lines to reconcile.");
                return false;
            }

            $lineToReconcile = [$invoiceLines[0]['id'], $paymentLines[0]['id']];

            $result = $this->call($db, $url, $username, $password, 'account.move.line', 'reconcile', [$lineToReconcile]);

            if ($result) {
                Log::info("Successfully reconciled payment for invoice ID: $invoiceId");
                return true;
            } else {
                Log::error("Failed to reconcile payment with invoice.");
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Exception while reconciling payment - ' . $e->getMessage());
            return false;
        }
    }


    public function reconcilePayment($db, $url, $username, $password, $paymentId, $invoiceId, $amount)
    {
        if (!is_int($paymentId) || !is_int($invoiceId) || !is_numeric($amount)) {
            Log::error('Invalid input parameters for reconciliation.');
            return null;
        }

        try {
            // Fetch the invoice
            $invoice = $this->call($db, $url, $username, $password, 'account.move', 'read', [$invoiceId, ['amount_residual', 'state']]);

            if (empty($invoice) || $invoice[0]['state'] == 'paid') {
                Log::error('Invoice not found or already paid.');
                return null;
            }

            // Fetch the payment
            $payment = $this->call($db, $url, $username, $password, 'account.payment', 'read', [$paymentId, ['amount']]);

            if (empty($payment)) {
                Log::error('Payment not found.');
                return null;
            }

            // Fetch all move lines for the invoice
            $invoiceLines = $this->call($db, $url, $username, $password, 'account.move.line', 'search_read', [
                [['move_id', '=', $invoiceId]],
                ['id', 'account_id', 'debit', 'credit', 'amount_residual']
            ]);

            // Fetch all move lines for the payment
            $paymentLines = $this->call($db, $url, $username, $password, 'account.move.line', 'search_read', [
                [['payment_id', '=', $paymentId]],
                ['id', 'account_id', 'debit', 'credit', 'amount_residual']
            ]);

            // Filter for receivable/payable lines
            $invoiceLineToReconcile = $this->getReceivablePayableLine($invoiceLines);
            $paymentLineToReconcile = $this->getReceivablePayableLine($paymentLines);

            if (!$invoiceLineToReconcile || !$paymentLineToReconcile) {
                Log::error('Could not find matching move lines for reconciliation.');
                return null;
            }

            $this->ensureAccountAllowsReconciliation($db, $url, $username, $password, $invoiceLineToReconcile['account_id'][0]);
            $this->ensureAccountAllowsReconciliation($db, $url, $username, $password, $paymentLineToReconcile['account_id'][0]);


            // Prepare line ids for reconciliation
            $lineIds = [$invoiceLineToReconcile['id'], $paymentLineToReconcile['id']];

            // Perform reconciliation
            $result = $this->call($db, $url, $username, $password, 'account.move.line', 'reconcile', [$lineIds]);

            if ($result) {
                // Check if invoice is fully paid and update its state if necessary
                $updatedInvoice = $this->call($db, $url, $username, $password, 'account.move', 'read', [$invoiceId, ['amount_residual', 'state']]);

                if ($updatedInvoice[0]['amount_residual'] == 0 && $updatedInvoice[0]['state'] != 'paid') {
                    $this->call($db, $url, $username, $password, 'account.move', 'action_post', [[$invoiceId]]);
                }

                Log::info("Reconciled payment ID: $paymentId with invoice ID: $invoiceId for amount: $amount");
                return true;
            } else {
                Log::error("Failed to reconcile payment with invoice.");
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Exception while reconciling payment - ' . $e->getMessage());
            return false;
        }
    }

    private function getReceivablePayableLine($lines)
    {
        foreach ($lines as $line) {
            if ($line['debit'] > 0 || $line['credit'] > 0) {
                return $line;
            }
        }
        return null;
    }

    private function ensureAccountAllowsReconciliation($db, $url, $username, $password, $accountId)
    {
        // Fetch the account
        $account = $this->call($db, $url, $username, $password, 'account.account', 'read', [$accountId, ['reconcile']]);

        if (!$account[0]['reconcile']) {
            // Update the account to allow reconciliation
            $this->call($db, $url, $username, $password, 'account.account', 'write', [[$accountId], ['reconcile' => true]]);
            Log::info("Updated account $accountId to allow reconciliation");
        }
    }


    public function getOdooQuotationInfo($db, $url, $username, $password, $quotationId)
    {
        $model = 'sale.order';
        $method = 'search_read';
        
        $domain = [];
        if ($quotationId !== null) {
            $domain[] = ['id', '=', $quotationId];
        }


        $fields = [
            'id', 
            'name', 
            'partner_id', 
            'date_order',
            'amount_total',
            'state',
            'order_line',
            'payment_term_id',
            'currency_id',
            'journal_id',
            'invoice_status',
            'invoice_count',
            'invoice_ids',
            'picking_ids',
            'delivery_count',
            'amount_untaxed',
            'amount_tax',
            'commitment_date',
            'expected_date',
            'effective_date',
            'user_id',
            'team_id',
            'client_order_ref',
            'origin',
            'signature',
            'signed_by',
            'signed_on',
            'validity_date'
        ];

        $orderLineModel = 'sale.order.line';
        $orderLineFields = [
            'order_id',
            'product_id',
            'name',
            'product_uom_qty',
            'price_unit',
            'tax_id',
            'price_subtotal',
            'price_total',
            'discount',
            'product_template_id',
            'invoice_lines',
            'qty_delivered',            // Delivered quantity
            'qty_invoiced',            // Invoiced quantity
            'qty_to_invoice',          // Quantity to invoice
            'invoice_status',          // Invoice status for this line
            'state',                   // State of the line
            'product_uom',             // Unit of measure
            'customer_lead',           // Delivery Lead Time
            'display_type',            // Display Type (line section or note)
            'sequence',                // Sequence for ordering
            'product_packaging_id'     // Product packaging if any
        ];

        try {
            // Get quotation header
            $quotation = $this->call($db, $url, $username, $password, $model, $method, [$domain, $fields]);
            
            if (!empty($quotation)) {

                $partnerId = $quotation[0]['partner_id'][0];
                $partnerInfo = $this->call(
                    $db, 
                    $url, 
                    $username, 
                    $password, 
                    'res.partner', 
                    'read', 
                    [$partnerId, ['email', 'name']]
                );

                $quotation[0]['customer_email'] = $partnerInfo[0]['email'] ?? null;

                // Get default sales journal
                $journalInfo = $this->call($db, $url, $username, $password, 'account.journal', 'search_read', 
                    [[['type', '=', 'sale']], ['id', 'name', 'default_account_id']], 
                    ['limit' => 1]
                );
                $quotation[0]['default_journal'] = $journalInfo;

                // Get order lines
                $orderLineIds = $quotation[0]['order_line'];
                $orderLineDomain = [['id', 'in', $orderLineIds]];
                $orderLines = $this->call($db, $url, $username, $password, $orderLineModel, $method, [$orderLineDomain, $orderLineFields]);
                
                // Get product and account information
                foreach ($orderLines as &$line) {
                    if (!empty($line['product_id'])) {
                        $productId = $line['product_id'][0];
                        $productInfo = $this->call($db, $url, $username, $password, 'product.product', 'read', 
                            [$productId, ['property_account_income_id', 'categ_id']]
                        );
                        
                        // Get category account info
                        $categId = $productInfo[0]['categ_id'][0];
                        $categoryInfo = $this->call($db, $url, $username, $password, 'product.category', 'read', 
                            [$categId, ['property_account_income_categ_id']]
                        );
                        
                        $line['account_info'] = [
                            'product_account' => $productInfo[0]['property_account_income_id'],
                            'category_account' => $categoryInfo[0]['property_account_income_categ_id']
                        ];
                    }

                    if (!empty($line['tax_id']) && is_array($line['tax_id'])) {
                        $taxId = $line['tax_id'][0]; // Get the single tax ID
                        $taxDetails = $this->call(
                            $db, 
                            $url, 
                            $username, 
                            $password, 
                            'account.tax', 
                            'read', // Using read instead of search_read
                            [$taxId, [
                                'name', 
                                'amount', 
                                'type_tax_use', 
                                'amount_type',
                                'description',
                                'tax_group_id',
                                'invoice_repartition_line_ids',
                                'refund_repartition_line_ids'
                            ]]
                        );
                        
                        $line['tax_details'] = $taxDetails;
                    }
                }

                $quotation[0]['order_line_details'] = $orderLines;
            }

            return $quotation;
        } catch (\Exception $e) {
            Log::error("Exception while fetching quotation details - " . $e->getMessage());
            return null;
        }
    }




    public function confirmQuotation($db, $url, $username, $password, $quotationId)
    {
        // First verify the quotation exists and is accessible
        $model = 'sale.order';
        $method = 'search_read';
        $domain = [
            ['id', '=', $quotationId],
            ['state', 'in', ['draft', 'sent']]
        ];
        $fields = ['id', 'state'];

        // Check existence first
        $quotation = $this->call($db, $url, $username, $password, $model, 'search', [$domain]);
        
        if (empty($quotation)) {
            Log::info("Quotation ID {$quotationId} not found or not in correct state");
            return false;
        }

        // Now proceed with confirmation
        $method = 'action_confirm';
        $result = $this->call($db, $url, $username, $password, $model, $method, [$quotation]);
        
        if ($result) {
            Log::info("Quotation {$quotationId} confirmed successfully");
            return $this->getOdooQuotationInfo($db, $url, $username, $password, $quotationId);
        }

        return $result;
    }

    public function createInvoiceFromSalesOrder($db, $url, $username, $password, $orderId)
    {
        $model = 'sale.order';
    
        // Call the _create_invoices method
        $result = $this->call($db, $url, $username, $password, $model, '_create_invoices', [[$orderId]]);
        
        // Get the created invoice details
        if ($result) {
            $invoiceModel = 'account.move';
            $domain = [
                ['invoice_origin', '=', "SO{$orderId}"],
                ['move_type', '=', 'out_invoice']
            ];
            $fields = ['id', 'name', 'amount_total', 'state'];
            
            $invoice = $this->call($db, $url, $username, $password, $invoiceModel, 'search_read', 
                [$domain, $fields]);
                
            Log::info("Invoice created for SO {$orderId}", $invoice);
            return $invoice[0];
        }
        
        return $result;
    }

    /**
     * Helper method to get invoice information
     */
    public function getInvoiceInfo($db, $url, $username, $password, $invoiceId)
    {
        $model = 'account.move';
        $method = 'search_read';
        
        $domain = [['id', '=', $invoiceId]];

        $fields = [
            'id',
            'name',
            'partner_id',
            'invoice_date',
            'invoice_date_due',
            'amount_total',
            'narration',
            'state',
            'invoice_line_ids',
            'currency_id',
            'journal_id'
        ];
    
        try {
            // Get invoice header
            $invoice = $this->call($db, $url, $username, $password, $model, $method, [$domain, $fields]);
            
            if (!empty($invoice)) {
                // Get partner (customer) details
                $partnerId = $invoice[0]['partner_id'][0];
                $partnerInfo = $this->call(
                    $db, 
                    $url, 
                    $username, 
                    $password, 
                    'res.partner', 
                    'read', 
                    [$partnerId, ['email', 'name']]
                );
                $invoice[0]['customer_email'] = $partnerInfo[0]['email'] ?? null;
    
                // Get default sales journal
                $journalInfo = $this->call(
                    $db, 
                    $url, 
                    $username, 
                    $password, 
                    'account.journal', 
                    'search_read',
                    [[['type', '=', 'sale']], ['id', 'name', 'default_account_id']],
                    ['limit' => 1]
                );
                $invoice[0]['default_journal'] = $journalInfo;
    
                // Get invoice lines
                $invoiceLineIds = $invoice[0]['invoice_line_ids'];
                $invoiceLineFields = [
                    'move_id',
                    'product_id',
                    'name',
                    'quantity',
                    'price_unit',
                    'tax_ids',
                    'price_subtotal',
                    'price_total',
                    'discount',
                    'account_id'
                ];
                
                $invoiceLineDomain = [['id', 'in', $invoiceLineIds]];
                $invoiceLines = $this->call($db, $url, $username, $password, 'account.move.line', $method, [$invoiceLineDomain, $invoiceLineFields]);
    
                // Get product and account information
                foreach ($invoiceLines as &$line) {
                    if (!empty($line['product_id'])) {
                        $productId = $line['product_id'][0];
                        $productInfo = $this->call(
                            $db, 
                            $url, 
                            $username, 
                            $password, 
                            'product.product', 
                            'read',
                            [$productId, ['property_account_income_id', 'categ_id']]
                        );
    
                        // Get category account info
                        $categId = $productInfo[0]['categ_id'][0];
                        $categoryInfo = $this->call(
                            $db, 
                            $url, 
                            $username, 
                            $password, 
                            'product.category', 
                            'read',
                            [$categId, ['property_account_income_categ_id']]
                        );
    
                        $line['account_info'] = [
                            'product_account' => $productInfo[0]['property_account_income_id'],
                            'category_account' => $categoryInfo[0]['property_account_income_categ_id']
                        ];
                    }
    
                    if (!empty($line['tax_ids']) && is_array($line['tax_ids'])) {
                        $taxId = $line['tax_ids'][0];
                        $taxDetails = $this->call(
                            $db,
                            $url,
                            $username,
                            $password,
                            'account.tax',
                            'read',
                            [$taxId, [
                                'name',
                                'amount',
                                'type_tax_use',
                                'amount_type',
                                'description',
                                'tax_group_id'
                            ]]
                        );
                        
                        $line['tax_details'] = $taxDetails;
                    }
                }
    
                $invoice[0]['invoice_line_details'] = $invoiceLines;
            }
    
            return $invoice;
        } catch (\Exception $e) {
            Log::error("Exception while fetching invoice details - " . $e->getMessage());
            return null;
        }
        
    }

    public function getPaymentMethodLines($db, $url, $username, $password, $journalId = null, $offset = 0, $limit = 1000)
    {
        $model = 'account.payment.method.line';
        $method = 'search_read';

        // Define the domain (filter)
        $domain = [];
        if ($journalId !== null) {
            $domain[] = ['journal_id', '=', $journalId];
        }

        // Define the fields you want to retrieve
        $fields = ['id', 'name', 'payment_method_id', 'journal_id'];

        $params = [
            $domain,
            $fields,
            $offset,
            $limit
        ];

        Log::info("Attempting to retrieve payment method lines");

        try {
            $result = $this->call($db, $url, $username, $password, $model, $method, $params);

            if ($result === null) {
                Log::error("Failed to retrieve payment method lines. Result is null.");
                return null;
            }

            Log::info("Retrieved payment method lines: " . json_encode($result));

            return $result;
        } catch (\Exception $e) {
            Log::error("Exception while fetching payment method lines - " . $e->getMessage());
            return null;
        }
    }
}