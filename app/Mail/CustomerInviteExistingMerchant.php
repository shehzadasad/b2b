<?php

namespace App\Mail;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerInviteExistingMerchant extends Mailable
{
    use Queueable, SerializesModels;

    public $invitesObj;
    public $link;
    public $logData=true;
    public function __construct($invitesObj,$link,$logData=true)
    {
        $this->invitesObj = $invitesObj;
        $this->link = $link;
        $this->logData = $logData;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Customer Invite to be your customer on '.env('APP_NAME'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mails.user_invite_merchant.customer_existing_merchant');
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
                'recipient_email' => $this->invitesObj->email,
                'subject' =>  'Customer Invite to be your customer on '.env('APP_NAME'),
                'content' => view('mails.user_invite_merchant.customer_new_merchant', ['link' => $this->link])->render(),
                'link' => $this->link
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
