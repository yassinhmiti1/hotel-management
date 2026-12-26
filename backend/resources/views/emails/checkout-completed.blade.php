<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout Completed</title>
</head>
<body>
    <h2>Thank you for your stay!</h2>

    <p>Your checkout has been successfully registered.</p>

    <ul>
        <li>Reservation number: {{ $reservation->id }}</li>
        <li>Check-in: {{ $reservation->check_in->toDateString() }}</li>
        <li>Check-out: {{ $reservation->check_out->toDateString() }}</li>
    </ul>

    <p>We hope you enjoyed your stay.</p>
    <p>Best regards,<br>{{ config('app.name') }}</p>
</body>
</html>