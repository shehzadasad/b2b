<?php
namespace App\Traits;
trait SlackNotification{
    
    public function customslackNotification($text)
    {
        try {
            
            $url = 'https://hooks.slack.com/services/YOUR/SLACK/WEBHOOK';
            $data = [
                'text' => $text
            ];

            $ch = curl_init($url);

            // Set cURL options
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);

            // Execute the cURL request
            $response = curl_exec($ch);
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            // Check for errors
            if ($response === false) {
                $error = curl_error($ch);
                curl_close($ch);
                return response()->json(['error' => $error], 500);
            }

            // Close cURL resource and return response
            curl_close($ch);

            if ($statusCode >= 200 && $statusCode < 300) {
                return response()->json(['message' => 'Message sent successfully']);
            } else {
                return response()->json(['error' => 'Failed to send message', 'status' => $statusCode], $statusCode);
            }
        } catch (\Exception $exception) {
        }
    }
}
