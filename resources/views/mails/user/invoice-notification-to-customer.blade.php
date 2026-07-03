<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Invoice Alert!</title>
</head>

<body style="font-family: Plus Jakarta Sans, Arial, sans-serif; background-color: #f8f8f8; padding: 20px;">
    <div
        style="max-width: 600px; margin: 0 auto; background-color: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);">
        <div style="background-color: #007bff; color: #fff; text-align: center; padding: 30px 0;">
            <h1>New Invoice Alert!</h1>
        </div>
        <div style="padding: 30px;">
            <p>Hello {{ $customer->first_name }}</p>
            <p>We would like to inform you on behalf of a seller "{{ $merchant->company()->company_name }}" about an
                invoice created against your email.For more detail please visit below link</p>
            <p><a href="{{$link}}">Invoice Detail</a> </p>
            <p>If you have any questions or need assistance, don't hesitate to reach out.</p>
            <p>Best regards,<br>{{ env('APP_NAME') }} Team</p>
        </div>
    </div>
</body>

</html>
