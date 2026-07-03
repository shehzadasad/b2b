<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PDFController extends Controller
{


    public function generatePDFInvoice()
    {


        $is_original = request()->is_original;
        $is_merchant = request()->is_merchant;

        if (isset($is_merchant) && $is_merchant == 1) {
            $is_merchant = true;
        }else{
            $is_merchant = false;
        }

        $data['invoice'] = $invoice = \App\Models\Invoice::where('uuid', request()->uuid)->first();
        $data['oatfi_invoice_terms'] = \App\Models\OatfiInvoiceTermsAndCondition::where('invoice_id',$invoice->id)->orderby('id','desc')->first();

        $data['oatfi_invoice_detail'] = \App\Models\OatfiUserInvoiceDetail::where('invoice_id',$invoice->id)->orderby('id','desc')->first();

        if (isset($is_original) && $is_original == 1) {
            $data['getInvoicePaymentDetail'] = getInvoicePaymentDetail($invoice->id, true,$is_merchant);
        }else{
            $data['getInvoicePaymentDetail'] = getInvoicePaymentDetail($invoice->id,false,$is_merchant);
        }





        if ($invoice->invoice_template_json != null) {
            $invoice_template_json = json_decode($invoice->invoice_template_json);
            $invoice_template_json->table_header_bg_color = $invoice_template_json->accent_color;
        } else {
            $invoice_template_json = json_encode(
                [
                    'accent_color' => '#FF007A',
                    'logo_url' => url('/assets/img/brand/qp.png'),
                    'is_white_label' => false,
                    'table_header_bg_color' => '#FF007A',
                ]
            );

            $invoice_template_json = json_decode($invoice_template_json);
        }
        $data['invoice_template_json'] = $invoice_template_json;


        $pdf = Pdf::loadView('pdf.invoice', $data);
//        return $pdf->stream('invoice.pdf');
        $file_name = $invoice->uuid;
        if ($invoice->harvv_linked_id!=null){
           $file_name = $invoice->harvv_linked_id;
        }

        return $pdf->download($file_name.'.pdf');
    }
}
