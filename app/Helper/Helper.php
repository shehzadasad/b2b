<?php

use App\Models\LoanRepaymentCustomerTransaction;
use App\Models\Company;

if (!function_exists('textInput')) {
    function textInput($label, $name, $required = true, $placeholder = null, $type = "text", $id = null, $value = null, $attributes = [])
    {
        if ($id == null) {
            $id = "form_field_" . time() . '_' . rand(1, 2000);
        }
        if ($value == null) {
            $value = old($name);
        }
        if ($placeholder == null) {
            $placeholder = "Enter " . $label;
        }
        return view('forms.input', compact('id', 'label', 'name', 'placeholder', 'required', 'value', 'type', 'attributes'));
    }
}
if (!function_exists('textInputWithoutlabel')) {
    function textInputWithoutlabel($label, $name, $required = true, $placeholder = null, $type = "text", $id = null, $value = null, $attributes = [])
    {
        $hide_label = true;
        if ($id == null) {
            $id = "form_field_" . time() . '_' . rand(1, 2000);
        }
        if ($value == null) {
            $value = old($name);
        }
        if ($placeholder == null) {
            $placeholder = "Enter " . $label;
        }
        return view('forms.input', compact('id', 'label', 'name', 'placeholder', 'required', 'value', 'type', 'attributes', 'hide_label'));
    }
}
if (!function_exists('currencyInput')) {
    function currencyInput($label, $name, $required = true, $placeholder = null, $type = "text", $id = null, $value = null, $attributes = [])
    {
        if ($id == null) {
            $id = "form_field_" . time() . '_' . rand(1, 2000);
        }
        if ($value == null) {
            $value = old($name);
        }
        if ($placeholder == null) {
            $placeholder = "Enter " . $label;
        }
        $currency = true;
        return view('forms.input', compact('id', 'label', 'name', 'placeholder', 'required', 'value', 'type', 'attributes', 'currency'));
    }
}

if (!function_exists('selectInput')) {
    function selectInput($label, $name, $required = true, $placeholder = null, $options = [], $id = null, $value = null)
    {
        if ($id == null) {
            $id = "form_field_" . time() . '_' . rand(1, 2000);
        }
        if ($value == null) {
            $value = old($name);
        }
        if ($placeholder == null) {
            $placeholder = "Select " . $label;
        }

        // Preprocess options to ensure title case for values
        $processedOptions = [];
        foreach ($options as $optionValue => $optionLabel) {
            $processedOptionValue = ucwords(strtolower($optionValue));
            $processedOptions[$processedOptionValue] = $optionLabel;
        }

        return view('forms.select', compact('id', 'label', 'name', 'placeholder', 'required', 'value', 'processedOptions'));
    }
}
if (!function_exists('selectInputWithOutLabel')) {
    function selectInputWithOutLabel($label, $name, $required = true, $placeholder = null, $options = [], $id = null, $value = null)
    {
        $hide_label = true;
        if ($id == null) {
            $id = "form_field_" . time() . '_' . rand(1, 2000);
        }
        if ($value == null) {
            $value = old($name);
        }
        if ($placeholder == null) {
            $placeholder = "Select " . $label;
        }
        return view('forms.select', compact('id', 'label', 'name', 'placeholder', 'required', 'value', 'options', 'hide_label'));
    }
}

if (!function_exists('generateUniqueKey')) {
    function generateUniqueKey($prefix = "", $length = 50)
    {
        $base = uniqid($prefix, true);
        $timestamp = str_pad(time(), 10, '0', STR_PAD_LEFT);
        $random_part = substr(str_shuffle(str_repeat('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', 25)), 0, $length - strlen($prefix) - strlen($timestamp));
        return $prefix . $timestamp . $random_part;
    }
}

if (!function_exists('getStatusBadge')) {
    function getStatusBadge($status)
    {
        $labelClass = $status ? 'success' : 'danger';
        $statusLabel = $status ? 'Active' : 'Inactive';

        return '<span class="badge bg-' . $labelClass . '">' . $statusLabel . '</span>';
    }
}

if (!function_exists('getSVStatusBadge')) {
    function getSVStatusBadge($statusParam)
    {
        $status = $statusParam;
        $html = '<span style="width: fit-content"';
        $html .= ' class="invoice-status d-flex justify-content-start align-items-center flex-row';
        $class = 'invoice-settled';
        $svg_color = " #2E90FA";
        switch ($status) {
            case 'Open (Not Viewed)':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'Open (Viewed)':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'Payout Processing':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'onboarding':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'Financed':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'Repaid':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'Repaid (overdue)':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'Financed (Net Term)':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'Open (Approved for Terms)':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'Open (Applied for Terms)':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'Open (Verifying Payment)':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'suspended':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'ACCEPTED_BY_CUSTOMER':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'active':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Paid (Net Term)':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Paid':
            case 'PAID':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Selected default':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Subscribed':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Active':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'pending';
            case 'PENDING':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'rejected':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'deactivated':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'canceled':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'Payment Overdue':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'Overdue':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'Required':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'Only one required':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'Completed':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'remaining':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'declined':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'REJECTED';
            case 'Rejected':
                $class = "invoice-rejected";
                $svg_color = "#F04438";
                break;
            case 'Inactive':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'in progress':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'processing':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'Draft':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'needs information':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'in review':
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
            case 'accepted':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Recurring':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'completed':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Settled':
            case 'SETTLED';
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'viewed':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'created':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'Paid (Direct Payment)':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Merchant':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Customer':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            case 'owner':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'Approved':
            case 'APPROVED':
                $class = "invoice-paid";
                $svg_color = "#17B26A";
                break;
            case 'member':
                $class = "invoice-settled";
                $svg_color = "#2E90FA";
                break;
            default:
                $class = "invoice-pending";
                $svg_color = "#EF6820";
                break;
        }
        $html .= ' ' . $class;
        $html .= ' ">';
        $html .= '<svg width="8" height="8" viewBox="0 0 8 8" fill="none"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <circle cx="4" cy="4" r="3"
                                                    fill="';
        $html .= $svg_color;
        $html .= '" /> </svg> <div class="ms-2">';
        $html .= $status;
        $html .= '</div>  </span>';


        return $html;
    }
}

if (!function_exists('generateBreadcrumb')) {
    function generateBreadcrumb($breadcrumbs, $limit)
    {
        // Count the number of breadcrumbs
        $totalBreadcrumbs = count($breadcrumbs);

        // If the limit is less than the total, calculate the starting point
        if ($limit < $totalBreadcrumbs) {
            $start = $totalBreadcrumbs - $limit;
        } else {
            $start = 0;
        }

        $hrefFirstHome = loggedInUser()->login_type === "merchant" ? "merchant.onboarding" : "customer.onboarding";

        // Generate the breadcrumb HTML
        $html = '<div class="w-full gap-2 mt-4 mb-4 d-flex justify-content-md-start justify-content-center align-items-center flex-wrap">
    <a class="breadcrumb-a" href="' . route($hrefFirstHome) . '">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
            <path
                d="M6.66667 14.1668H13.3333M9.18141 2.30345L3.52949 6.69939C3.15168 6.99324 2.96278 7.14017 2.82669 7.32417C2.70614 7.48716 2.61633 7.67078 2.56169 7.866C2.5 8.08639 2.5 8.3257 2.5 8.80433V14.8334C2.5 15.7669 2.5 16.2336 2.68166 16.5901C2.84144 16.9037 3.09641 17.1587 3.41002 17.3185C3.76654 17.5001 4.23325 17.5001 5.16667 17.5001H14.8333C15.7668 17.5001 16.2335 17.5001 16.59 17.3185C16.9036 17.1587 17.1586 16.9037 17.3183 16.5901C17.5 16.2336 17.5 15.7669 17.5 14.8334V8.80433C17.5 8.3257 17.5 8.08639 17.4383 7.866C17.3837 7.67078 17.2939 7.48716 17.1733 7.32417C17.0372 7.14017 16.8483 6.99324 16.4705 6.69939L10.8186 2.30345C10.5258 2.07574 10.3794 1.96189 10.2178 1.91812C10.0752 1.87951 9.92484 1.87951 9.78221 1.91812C9.62057 1.96189 9.47418 2.07574 9.18141 2.30345Z"
                stroke="#667085" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </a>';

        for ($i = $start; $i < $totalBreadcrumbs; $i++) {
            $name = $breadcrumbs[$i]['name'];
            $url = $breadcrumbs[$i]['url'];

            // If it's the last item, don't make it a link
            if ($i == $totalBreadcrumbs - 1) {
                $href = ($url === "#") ? "#" : route($url);
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
        <path d="M6 12L10 8L6 4" stroke="#D0D5DD" stroke-width="1.33333" stroke-linecap="round"
            stroke-linejoin="round" />
    </svg>
    <a href="' . $href . '" class="breadcrumb-item-active breadcrumb-a">' . $name . '
    </a>';
            } else {
                $href = ($url === "#") ? "#" : route($url);
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
        <path d="M6 12L10 8L6 4" stroke="#D0D5DD" stroke-width="1.33333" stroke-linecap="round"
            stroke-linejoin="round" />
    </svg>
    <a href="' . $href . '" class="breadcrumb-item breadcrumb-a">
        ' . $name . '
    </a>';
            }
        }

        $html .= '</div>';

        return $html;
    }
}

if (!function_exists('loggedInUser')) {
    function loggedInUser()
    {
        return auth()->user();
    }
}
if (!function_exists('formatCurrency')) {
    function formatCurrency($value, $return_numeric = false)
    {

        // Remove any non-numeric characters except dot
        $numericValue = preg_replace('/[^0-9.]/', '', $value);
        if ($return_numeric) {
            return $numericValue;
        }
        if ($numericValue) {
            // Format the value as a currency
            $formatter = new NumberFormatter('en_US', NumberFormatter::CURRENCY);
            return $formatter->formatCurrency($numericValue, 'USD');
        } else {
            return '$0';
        }
    }
}

if (!function_exists('numberToMonth')) {
    function numberToMonth($number)
    {
        try {
            if (is_numeric($number)) {
                return date('F', mktime(0, 0, 0, $number, 10, 2024));
            } else {
                return '';
            }
        } catch (\Exception $e) {
            return '';
        }

    }
}

if (!function_exists('pad_number_with_zeros')) {
    /**
     * Pad the given number with zeros if it is less than 4 digits.
     *
     * @param int $number
     * @return string
     */
    function pad_number_with_zeros($number)
    {
        $desired_length = 4;

        $number_str = (string) $number;

        if (strlen($number_str) < $desired_length) {
            return str_pad($number_str, $desired_length, "0", STR_PAD_LEFT);
        }

        return $number_str;
    }
}
if (!function_exists('toMillisecondTimestamp')) {
    /**
     * Convert a date to a timestamp in milliseconds.
     *
     * @param Carbon|string $date
     * @return int
     */
    function toMillisecondTimestamp($date): int
    {
        if (!$date instanceof \Illuminate\Support\Carbon) {
            $date = new \Illuminate\Support\Carbon($date);
        }

        return (int) ($date->timestamp * 1000);
    }
}
function convertMillisecondsToCarbon(int $milliseconds): \Illuminate\Support\Carbon
{
    // Divide milliseconds by 1000 to get seconds
    $seconds = $milliseconds / 1000;

    // Use Carbon's createFromTimestamp method to create a Carbon instance from the seconds
    return \Illuminate\Support\Carbon::createFromTimestamp($seconds);
}

if (!function_exists('centsToDollars')) {
    function centsToDollars($cents, $formateCurrency = true): string
    {
        if ($cents > 0) {
            $number = round($cents / 100, 4);

            if ($formateCurrency) {
                $number = formatCurrency($number);
            }

            return $number;
        } else {
            return '';
        }
    }
}

if (!function_exists('UsDateFormat')) {
    function UsDateFormat($date, $withTime = false)
    {
        if ($withTime) {
            return \Illuminate\Support\Carbon::parse($date)->format('F j, Y h:i a');
        } else {
            return \Illuminate\Support\Carbon::parse($date)->format('F j, Y');
        }
    }
}

if (!function_exists('statusText')) {
    function statusText($status)
    {
        return str_replace('_', ' ', $status);
    }
}

if (!function_exists('getInvoiceStatusBadge')) {
    function getInvoiceStatusBadge($status)
    {
        $labelClass = ($status == 'PAID') ? 'primary' : (($status == 'PENDING') ? 'warning' : (($status == 'SETTLED') ? 'success' : 'primary'));

        $statusLabel = ($status == 'PAID') ? 'Paid' : (($status == 'PENDING') ? 'Pending' : (($status == 'SETTLED') ? 'Settled' : 'Pending'));

        return '<span class="fw-bold text-' . $labelClass . '">' . $statusLabel . '</span>';
    }
}

if (!function_exists('updateUserIntegrationConfig')) {
    function updateUserIntegrationConfig($id, $mainKey, $innerKey, $newValue)
    {
        $company = \App\Models\Company::find($id);
        if (!$company) {
            return false;
        }

        $jsonData = json_decode($company->integration_json, true);

        if (isset($jsonData[$mainKey])) {
            $jsonData[$mainKey][$innerKey] = $newValue;

            $company->integration_json = json_encode($jsonData);
            return $company->save();
        }

        return false;
    }

    if (!function_exists('cleanZipCode')) {
        function cleanZipCode($zipCode)
        {
            // Remove all whitespace from the zip code
            $zipCode = str_replace(' ', '', trim($zipCode));

            // Case 1: If the zip code includes a dash, return the part before the dash
            if (strpos($zipCode, '-') !== false) {
                $parts = explode('-', $zipCode);
                return $parts[0];
            }

            // Case 2: If the zip code has more than 5 characters, return the first 5
            if (strlen($zipCode) > 5) {
                return substr($zipCode, 0, 5);
            }

            // Return the zip code as is
            return $zipCode;
        }
    }
}

if (!function_exists('onboardingArray')) {
    function onboardingArray($withsubs = true)
    {
        if ($withsubs) {
            return array('subscription' => 1, 'plaid' => 1, 'quick_book' => 1, 'odoo' => 1);
        } else {
            return array('plaid' => 1, 'quick_book' => 1, 'odoo' => 1);
        }
    }
}

if (!function_exists('companyOnboarding')) {
    function companyOnboarding($company_id, $withSubscription = true, $checkOnboarding = true)
    {

        if (auth()->user()) {
            if (auth()->user()->allow_user) {
                return true;
            }
        }
        $checkModule = onboardingArray($withSubscription);
        $company = \App\Models\Company::find($company_id);
        if (!$company) {
            return false;
        }

        $return = array(
            'subscription' => true,
            'plaid' => true,
            'quick_book' => true,
            'odoo' => true
        );

        if (is_array($checkModule) && isset($checkModule['subscription'])) {
            if (!$company->activesubscription) {
                $return['subscription'] = false;
            }
        } else {
            unset($return['subscription']);
        }

        if (is_array($checkModule) && isset($checkModule['plaid'])) {
            if (!$company->getPlaid) {
                $return['plaid'] = false;
            }
        } else {
            unset($return['plaid']);
        }

        $quickbook_or_oddo = false;
        if (is_array($checkModule) && isset($checkModule['quick_book'])) {
            if (!$company->getQuickBook) {
                $return['quick_book'] = false;
            } else {
                $quickbook_or_oddo = true;
            }
        } else {
            unset($return['quick_book']);
        }
        if (is_array($checkModule) && isset($checkModule['odoo'])) {
            $isOdooConnected = \App\Models\OdooUserConfiguration::where('company_id', $company_id)->exists();
            if (!$isOdooConnected) {
                $return['odoo'] = false;
            } else {
                $quickbook_or_oddo = true;
            }
        } else {
            unset($return['odoo']);
        }

        $return['quick_book_or_odoo'] = $quickbook_or_oddo;


        if ($checkOnboarding) {
            $is_completed = true;
            foreach ($return as $key => $row) {
                if ($key == "quick_book" || $key == "odoo") {
                    continue;
                }
                if ($row == false) {
                    $is_completed = false;
                    break;
                }
            }
            return $is_completed;
        } else {
            return $return;
        }

    }
}

if (!function_exists('checkCompanySubscription')) {
    function checkCompanySubscription($company_id)
    {
        if (auth()->user()) {
            if (auth()->user()->allow_user) {
                return true;
            }
        }
        $company = \App\Models\Company::find($company_id);
        if (!$company) {
            return false;
        }
        if (!$company->activesubscription) {
            return false;
        }
        return true;
    }
}
// create a helper which will take last four digits:
if (!function_exists('lastFourDigits')) {
    function lastFourDigits($string, $last_diggits = 4)
    {
        return substr($string, -$last_diggits);
    }
}
if (!function_exists('getInvoicePaymentDetail')) {
    function getInvoicePaymentDetail($invoice_id, $is_orginal = false, $is_merchant = false)
    {

        $data['subtotals'] = 0;
        $data['total'] = 0;
        $data['total_tax'] = 0;
        $data['total_oatfi_fee'] = 0;
        $data['total_other_fee'] = 0;
        $data['total_latefee'] = 0;
        $data['total_discount'] = 0;
        $data['total_paid'] = 0;
        $data['rain_forst_customer_fee'] = 0;
        $data['rain_forst_merchant_fee'] = 0;
        $data['total_balance'] = 0;
        $data['product_tax_type'] = '$';
        $data['odoo_invoicee_total'] = 0;
        $data['harvv_additional_fee_customer'] = 0;
        $data['harvv_additional_fee_merchant'] = 0;

        $data['total_fee'] = 0;
        $harvv_additional_fee = 0;

        $invoice = \App\Models\Invoice::find($invoice_id);
        if ($invoice) {

            foreach ($invoice->items as $item) {
                $data['subtotals'] += round($item->price * $item->qty, 2);
            }

            foreach ($invoice->invoice_fee_config as $inv_conf) {
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee'] || ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee'] && $is_merchant)) {
                    $data['total_oatfi_fee'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['fee'] && !$is_merchant) {
                    $data['total_other_fee'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax'] && !$is_merchant) {
                    $data['total_tax'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax']) {

                    $data['product_tax_type'] = $inv_conf->applied_as;

                    $data['total_tax'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount']) {
                    $data['total_discount'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_late_fee'] && !$is_merchant) {
                    $data['total_latefee'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_customer'] && !$is_merchant) {
                    $data['rain_forst_customer_fee'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_merchant'] && $is_merchant) {
                    $data['rain_forst_merchant_fee'] += $inv_conf->amount;
                }

                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_merchant']) {
                    $data['harvv_additional_fee_merchant'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_customer'] && !$is_merchant) {
                    $data['harvv_additional_fee_customer'] += $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_merchant'] && $is_merchant) {
                    $data['harvv_additional_fee_merchant'] += $inv_conf->amount;
                }
            }



            $paidInvoices = LoanRepaymentCustomerTransaction::where('invoice_id', $invoice_id)
                ->get();
            $completed_status = array(
                LoanRepaymentCustomerTransaction::STATUS['completed'],
                LoanRepaymentCustomerTransaction::STATUS['paid'],
                LoanRepaymentCustomerTransaction::STATUS['succeeded'],
                LoanRepaymentCustomerTransaction::STATUS['approved'],
                LoanRepaymentCustomerTransaction::STATUS['processing']
            );

            foreach ($paidInvoices as $paidInvoice) {
                if (in_array(strtolower($paidInvoice->status), $completed_status)) {

                    $data['total_paid'] += $paidInvoice->amount;
                }
            }

            if ($is_orginal) {
                $data['total'] = $data['subtotals'] + $data['total_tax'] - $data['total_discount'];
                $data['total_fee'] = 0;
            } else {

                if ($is_merchant) {
                    $data['total_fee'] = $data['harvv_additional_fee_merchant'] + $data['rain_forst_merchant_fee'] + $data['total_oatfi_fee'];
                    $data['total'] = $data['subtotals'] + $data['total_tax'] - $data['total_discount'] - $data['total_fee'];
                    $data['total_balance'] = $data['total'] - $data['total_paid'];
                } else {
                    $data['total'] = $data['subtotals'] + $data['rain_forst_customer_fee'] + $data['total_tax'] + $data['total_oatfi_fee'] + $data['total_other_fee'] + $data['total_latefee'] + $data['harvv_additional_fee_customer'] - $data['total_discount'];

                    $data['odoo_invoicee_total'] = $data['subtotals'] + $data['total_tax'] + $data['total_other_fee'] - $data['total_discount'];
                    $data['total_balance'] = $data['total'] - $data['total_paid'];
                    $data['total_fee'] = $data['total_oatfi_fee'] + $data['total_other_fee'] + $data['total_latefee'] + $data['harvv_additional_fee_customer'] + $data['rain_forst_customer_fee'];

                }

            }
        }

        return $data;
    }

    if (!function_exists(function: 'getCompanyLogo')) {
        function getCompanyLogo($company_id)
        {
            $data['company_logo'] = url('/assets/img/brand/qp.png');
            $data['accent_color'] = '#FF007A';
            $data['invoice_template'] = null;
            $company = Company::findOrFail($company_id);
            $data['company'] = $company;
            if ($company->invoice_template) {
                $preview_invoice_template_json = null;
                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                    $preview_invoice_template_json = json_decode($company->invoice_template->jsonData);
                    $data['invoice_template'] = $preview_invoice_template_json;
                    if (isset($preview_invoice_template_json->logo_url) && !empty($preview_invoice_template_json->logo_url)) {
                        $data['company_logo'] = $preview_invoice_template_json->logo_url;
                    }

                    if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color)) {
                        $data['accent_color'] = $preview_invoice_template_json->accent_color;
                    }
                }
            } else if (isset($company->company_logo) && !empty($company->company_logo)) {
                $data['company_logo'] = $company->company_logo;
            }

            return $data;
        }
    }


}
if (!function_exists(function: 'rainForstAndOAtfiConnect')) {
    function rainForstAndOAtfiConnect($company_id)
    {
        $company = Company::find($company_id);
        if (!$company) {
            $data = array(
                'rainforest' => false,
                'oatfi' => false,
                'direct_payment' => false
            );
            return $data;
        }
        $data = array(
            'rainforest' => false,
            'oatfi' => false,
            'direct_payment' => false
        );
        $rainforest = \App\Models\UserRainForestConnect::where('company_id', $company->id)->first();
        if ($rainforest) {
            if (strtolower($rainforest->rain_forest_merchant_status) == 'active' && strtolower($rainforest->rain_forest_merchant_application_status) == 'completed') {
                $data['rainforest'] = true;
                $data['direct_payment'] = true;
            }
        }

        $oatfi = \App\Models\UnderWritingStatus::where('company_id', $company->id)
            ->where('creditLimit_cents','>',0)->first();
        if ($oatfi) {
         //   if (isset($oatfi->oatfi_business_id) && !empty($oatfi->oatfi_business_id)) {
                $data['oatfi'] = true;
                $data['direct_payment'] = false;
         //   }
        }
        return $data;

    }
}

function createPendingInvoiceOnCusIO($invoice_id, $type = "pending_invoice")
{

    try {
        $invoice = null;
        if ($type == 'pending_invoice') {
            $invoice = \App\Models\PendingInvoice::find($invoice_id);
        }
        if ($invoice) {
            $merchant = $invoice->merchant;

            $json_data = json_decode($invoice->json_data, true);

            $line_items = $json_data['items'];
            $invoiceDetails = $invoice->toArray();
            try {
                $attributesArray = [
                    'userId' => $invoice->merchant_user_id,
                    'user_email' => $merchant->email,
                    'company_id' => $invoice->merchant_company_id,
                    'company_name' => @$invoice->merchant_company->company_name,
                    'invoice_details' => $invoice->toArray(),
                    'invoice_item_details' => $line_items,
                    'payment_link' => $invoice->payment_link,
                    'customer_emil' => $invoice->customer_email

                ];
                $attributesArray = array_merge($attributesArray, $invoiceDetails);
                unset($attributesArray['invoice_details']);
                return $customerIoResponse = (new class {
                    use \App\Traits\CustomerIo;
                })->trackEvent($invoice->merchant_user_id, 'pending_invoice_created', $attributesArray);
            } catch (\Exception $exception) {
                \Illuminate\Support\Facades\Log::error('pending-invoice id=' . $invoice_id . ' -Error while tracking info in customer.io - ' . $exception->getMessage());
            }
        } else {
            \Illuminate\Support\Facades\Log::error('Error while tracking info in customer.io - pending Invoice not found where id = ' . $invoice_id);
        }
    } catch (\Exception $exception) {
        \Illuminate\Support\Facades\Log::error('pending-invoice id=' . $invoice_id . ' - Error while tracking info in customer.io - ' . $exception->getMessage());
    }

}

function generateUniqueId()
{
    return 'anon_' . substr(str_shuffle(str_repeat('0123456789abcdefghijklmnopqrstuvwxyz', 5)), 0, 9);
}

if (!function_exists('getIpInfo')) {
    function getIpinfo($ip)
    {
        try {
            $ipinfo = \Illuminate\Support\Facades\Cache::remember('ipinfo_' . $ip, 60 * 60 * 24, function () use ($ip) {
                $ipinfo = \Illuminate\Support\Facades\Http::get('https://api.geoapify.com/v1/ipinfo?ip=' . $ip . '&apiKey=cbcf40f228ad46d7a71f2b746cb76bcc')->json();
                return $ipinfo;
            });
            return $ipinfo;
        }catch (\Exception $exception){
            return [];
        }
    }
}
if (!function_exists('generateRandomCodeNumeric')) {
    /**
     * Generate a random numeric code of specified length.
     *
     * @param int $length The desired length of the code (default is 4).
     * @return int|string The generated numeric code.
     * @throws Exception If the length is invalid or random_int fails.
     */
    function generateRandomCodeNumeric($length = 4)
    {
        if ($length < 1) {
            throw new InvalidArgumentException('Length must be at least 1.');
        }

        $min = (int) str_pad('1', $length, '0', STR_PAD_RIGHT);
        $max = (int) str_pad('', $length, '9', STR_PAD_RIGHT);

        return random_int($min, $max);
    }
}



if (!function_exists('popupInvoiceStatusBar')) {
    function popupInvoiceStatusBar($status)
    {

         $commanStatus = [
            'open_not_viewed' => 'Open (Not Viewed)',
            'open_viewed' => 'Open (Viewed)',
            'apply_for_net_terms_or_paid'=>'Apply for Net Terms/Direct Payment',
            'paid_net_term_direct_payment' => 'Paid (Net Term)/Direct Payment',
            'settled' => 'SETTLED',
        ];

         $netTermStatus = [
            'open_not_viewed' => 'Open (Not Viewed)',
            'open_viewed' => 'Open (Viewed)',
            'apply_for_net_terms'=>'Open (Applied for Terms)',
            'paid_net_term' => 'Paid (Net Term)',
            'settled' => 'SETTLED'
         ];
        $directStatus = [
            'open_not_viewed' => 'Open (Not Viewed)',
            'open_viewed' => 'Open (Viewed)',
            'paid_direct_payment' => 'Paid (Direct Payment)',
            'settled' => 'SETTLED',
         ];


        switch ($status) {
            case 'Open (Not Viewed)':
            case 'Open (Viewed)':
                $statusKeys = array_values($commanStatus); // Get values as an indexed array
                $currentIndex = array_search($status, $statusKeys);

                return array(
                    'current_index'=>$currentIndex,
                    'status_keys'=>$statusKeys,
                );
                break;
            case 'Open (Applied for Terms)':
            case 'Paid (Net Term)':
                        $statusKeys = array_values($netTermStatus); // Get values as an indexed array
                        $currentIndex = array_search($status, $statusKeys);

                        return array(
                            'current_index'=>$currentIndex,
                            'status_keys'=>$statusKeys,
                        );
                break;
            case 'Paid (Direct Payment)':
                        $statusKeys = array_values($directStatus); // Get values as an indexed array
                        $currentIndex = array_search($status, $statusKeys);

                        return array(
                            'current_index'=>$currentIndex,
                            'status_keys'=>$statusKeys,
                        );
                break;
            default:
                $statusKeys = array_values($commanStatus); // Get values as an indexed array
                $currentIndex = array_search($status, $statusKeys);

                return array(
                    'current_index'=>$currentIndex,
                    'status_keys'=>$statusKeys,
                );
        }

    }
}
