<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PendingInvoice;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;

class GenerateUniqueHarvvLinkedIdsForInvoices extends Command
{
    protected $signature = 'app:generate-unique-harvv-linked-ids-for-invoices';
    protected $description = 'This command is used to generate unique linked harvv ids for invoices/pending invoices';

    private function generateInvoiceNumber($companyId, $currentCount)
    {
        $paddedCompanyId = str_pad($companyId, 4, '0', STR_PAD_LEFT);
        $paddedCount = str_pad($currentCount, 4, '0', STR_PAD_LEFT);
        return "H{$paddedCompanyId}-I{$paddedCount}";
    }

    private function getNextInvoiceCount($companyId)
    {
        $maxPendingInvoice = PendingInvoice::where('merchant_company_id', $companyId)
            ->get()
            ->max(function ($invoice) {
                return (int) substr($invoice->harvv_linked_id, -4);
            }) ?? 0;

        // Only consider direct invoices (not linked to pending_invoices) for sequence
        $maxInvoice = Invoice::where('merchant_company_id', $companyId)
            ->whereNull('pending_invoice_id')  // This is the key change
            ->get()
            ->max(function ($invoice) {
                return (int) substr($invoice->harvv_linked_id, -4);
            }) ?? 0;

        return max($maxPendingInvoice, $maxInvoice) + 1;
    }

    private function resetHarvvLinkedIds()
    {
        Log::info('Starting reset of harvv_linked_ids');

        // Reset pending_invoices in chunks
        PendingInvoice::query()
            ->chunk(100, function ($pendingInvoices) {
                foreach ($pendingInvoices as $pending) {
                    $pending->update(['harvv_linked_id' => null]);
                }
            });
        Log::info('Reset completed for pending_invoices table');

        // Reset invoices in chunks
        Invoice::query()
            ->chunk(100, function ($invoices) {
                foreach ($invoices as $invoice) {
                    $invoice->update(['harvv_linked_id' => null]);
                }
            });
        Log::info('Reset completed for invoices table');

        Log::info('Reset process completed successfully');
    }

    public function handle()
    {
        Log::info('Process for generating unique linked harvv ids initiated.');
        //$this->resetHarvvLinkedIds();
        //dd('ok');

        PendingInvoice::orderBy('merchant_company_id')
            ->orderBy('created_at')
            ->chunk(100, function ($pendingInvoices) {
                foreach ($pendingInvoices as $pending) {
                    \DB::transaction(function () use ($pending) {
                        $nextCount = $this->getNextInvoiceCount($pending->merchant_company_id);
                        $uniqueId = $this->generateInvoiceNumber($pending->merchant_company_id, $nextCount);
                        $pending->harvv_linked_id = $uniqueId;
                        Log::info('Pending Invoice Link created - ' . $uniqueId . ' for id - ' . $pending->id);
                        $pending->save();

                        // Update linked invoice immediately
                        if ($linkedInvoice = Invoice::where('pending_invoice_id', $pending->id)->first()) {
                            $linkedInvoice->harvv_linked_id = $uniqueId;
                            $linkedInvoice->save();
                            Log::info('Linked Invoice Link created - ' . $uniqueId . ' for invoice id - ' . $linkedInvoice->id);
                        }
                    });
                }
            });

        // For direct invoices
        Invoice::orderBy('merchant_company_id')
            ->orderBy('created_at')
            ->whereNull('pending_invoice_id')
            ->chunk(100, function ($invoices) {
                foreach ($invoices as $invoice) {
                    \DB::transaction(function () use ($invoice) {
                        $nextCount = $this->getNextInvoiceCount($invoice->merchant_company_id);
                        $uniqueId = $this->generateInvoiceNumber($invoice->merchant_company_id, $nextCount);
                        $invoice->harvv_linked_id = $uniqueId;
                        $invoice->save();
                        Log::info(message: 'Invoice link created - ' . $uniqueId . ' for id - ' . $invoice->id);

                    });
                }
            });

        Log::info('Process for generating unique linked harvv ids completed.');
    }
}
