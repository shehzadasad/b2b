<?php

namespace App\Mail;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PendingInvoiceNewCustomer extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    protected $recipientEmail;
    public $registerUrl;
    public $logData=true;
    public $total=0;
    public $company=0;

    /**
     * Create a new message instance.
     */
    public function __construct($recipientEmail, $registerUrl,$total,$company,$logData=true)
    {
        $this->recipientEmail = $recipientEmail;
        $this->registerUrl = $registerUrl;
        $this->logData = $logData;
        $this->total = $total;
        $this->company = $company;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Activate Your Account: Join '. config('app.name') . ' and Explore!',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mails.user.pending_invoice_new_customer',
        );
    }


    /**
     * Build the message.
     */
    public function build(): self
    {
        // Log the email information in the database
        $this->logEmail();

        // Return the Mailable instance itself
        return $this;

    }

    /**
     * Log the email information in the database.
     */
    protected function logEmail(): void
    {
        if ($this->logData) {
            EmailLog::create([
                'recipient_email' => $this->recipientEmail,
                'subject' => 'Activate Your Account: Join ' . config('app.name') . ' and Explore!',
                'content' => view('mails.user.pending_invoice_new_customer', ['registerUrl' => $this->registerUrl])->render(),
                'register_link' => $this->registerUrl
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
