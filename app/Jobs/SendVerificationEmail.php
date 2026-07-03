<?php

namespace App\Jobs;

use App\Mail\API\VerificationEmail;
use App\Models\OnboardingProcess;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendVerificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $rowId;

    /**
     * Create a new job instance.
     */
    public function __construct($rowId)
    {
        $this->rowId = $rowId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $row = OnboardingProcess::find($this->rowId);

        if (!$row || !$row->email) {
            Log::error("Failed to find OnboardingProcess with ID {$this->rowId}, or email/jsonData is missing.");
            return;
        }

        try {
            Mail::to($row->email)->send(new VerificationEmail($row));
            $row->number_email_sends++;
            $row->email_send_at = now();
            $row->save();
        } catch (\Exception $e) {
            Log::error("Error sending verification email for ID {$this->rowId}: " . $e->getMessage());
        }
    }
}
