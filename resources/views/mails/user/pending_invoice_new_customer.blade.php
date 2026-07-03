<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans&display=swap" rel="stylesheet">
    <title>Invitation to Join {{ env('APP_NAME') }}</title>
</head>

<body style="font-family: Plus Jakarta Sans, Arial, sans-serif; background-color: #f8f8f8; padding: 20px;">
    <div
        style="max-width: 600px; margin: 0 auto; background-color: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);">
        <div style="background-color: #007bff; color: #fff; text-align: center; padding: 30px 0;">
            <h1>Join {{ env('APP_NAME') }} Now!</h1>
        </div>
        <div style="padding: 30px;">
            <p>Hello there!</p>
            <p>We'd like to invite you to join {{ env('APP_NAME') }} – a platform where you can accept your pending
                invoice sent by {{ $company->company_name ?? '' }} for {{ formatCurrency($total ?? '') }} and apply for
                net
                terms for payment.</p>
            <p>Ready to get started?</p>
            <p style="text-align: center;">
                <a href="{{ $registerUrl }}"
                    style="display: inline-block; padding: 10px 20px; background-color: #007bff; color: #fff; text-decoration: none; border-radius: 5px;">Register
                    Now</a>
            </p>
            <p>If you have any questions or need assistance, don't hesitate to reach out.</p>
            <p>Best regards,<br>{{ env('APP_NAME') }} Team</p>
        </div>
    </div>
</body>

</html>
