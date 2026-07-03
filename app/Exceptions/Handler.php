<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Auth;
use Session;
use Throwable;
use App\Traits\CustomerIo;

class Handler extends ExceptionHandler
{
    use CustomerIo;
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        if (env('SLACK_ERROR',false)) {
            $this->reportable(function (Throwable $e) {

                $user = null;

                if (\auth()->check()) {
                    if (isset(auth()->user()->id)) {
                        $user = auth()->user()->id;
                    }
                }
                /* slack notification */
                $webhookUrl = 'https://hooks.slack.com/services/YOUR/SLACK/WEBHOOK';
                $payload = [
                    'text' => 'Error occurred for user : ' .$user. ' : ' . $e->getMessage(),
                    'attachments' => [
                        [
                            'title' => 'Exception Details',
                            'fields' => [
                                [
                                    'title' => 'File',
                                    'value' => $e->getFile(),
                                    'short' => true,
                                ],
                                [
                                    'title' => 'Line',
                                    'value' => $e->getLine(),
                                    'short' => true,
                                ],
//                            [
//                                'title' => 'Trace',
//                                'value' => '```' . $e->getTraceAsString() . '```',
//                            ],
                            ],
                        ],
                    ],
                ];

                $jsonData = json_encode($payload);

                $ch = curl_init($webhookUrl);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($jsonData)
                ]);

            $response = curl_exec($ch);

                if ($response === false) {
                    // Curl error occurred
                    $errorMessage = curl_error($ch);
                    curl_close($ch);
                    return ['error' => 'Curl error: ' . $errorMessage];
            }
            });
        }
    }
}
