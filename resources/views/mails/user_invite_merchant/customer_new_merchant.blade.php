<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invitation to Join {{ env('APP_NAME') }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8f8f8; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);">
        <div style="background-color: #007bff; color: #fff; text-align: center; padding: 30px 0;">
            <h1>Join {{ env('APP_NAME') }} Now!</h1>
        </div>
        <div style="padding: 30px;">
            <p>Hello {{$invitesObj->first_name??''}}</p>
            <p>We would like to invite you on behalf of a buyer "{{$invitesObj->customer_company->company_name??''}}". Please accept this invitation to register as their seller. This will allow them to send you invoices in future.</p>
            <p>Ready to get started?</p>
            <p style="text-align: center;">
                <a href="{{$link}}" style="display: inline-block; padding: 10px 20px; background-color: #007bff; color: #fff; text-decoration: none; border-radius: 5px;">View Invite</a>
            </p>
            <p>If you have any questions or need assistance, don't hesitate to reach out.</p>
            <p>Best regards,<br>{{ env('APP_NAME') }} Team</p>
        </div>
    </div>
</body>
</html>
