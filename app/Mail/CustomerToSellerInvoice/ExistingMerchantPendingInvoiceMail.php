<?php

namespace App\Mail\CustomerToSellerInvoice;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExistingMerchantPendingInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */

    public $logData=true;
    public $invoice;
    public $link;
    public $total;
    public function __construct($invoice,$link,$total,$log=true)
    {
        $this->invoice = $invoice;
        $this->link = $link;
        $this->logData = $log;
        $this->total = $total;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You have new pending invoice at  '. config('app.name'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mails.customer_to_seller_invoice.existing_merchant_pending_invoice',
        );
    }

    public function build(): self
    {
        // Log the email information in the database
        $this->logEmail();

        // Return the Mailable instance itself
        return $this;

    }
    protected function logEmail(): void
    {
        if ($this->logData) {
            EmailLog::create([
                'recipient_email' => $this->invoice->merchant->email,
                'subject' => 'New Pending Invoice created at ' . config('app.name'),
                'content' => view('mails.customer_to_seller_invoice.existing_merchant_pending_invoice', ['link' => $this->link])->render(),
                'link' => $this->link,
                'total'=>$this->total
            ]);
        }
    }
    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
