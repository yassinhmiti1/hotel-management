<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Confirmed</title>
</head>
<body>
    <h2>Your payment has been confirmed!</h2>

    <p>Thank you. We have successfully received your payment.</p>

    <ul>
        <li>Payment number: {{ $payment->id }}</li>
        <li>Amount: {{ $payment->amount }}</li>
        <li>Payment method: {{ $payment->payment_method }}</li>
        <li>Payment date: {{ $payment->payment_date->toDateString() }}</li>
    </ul>

    <p>Best regards,<br>{{ config('app.name') }}</p>
</body>
</html>