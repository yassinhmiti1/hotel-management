<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservation Confirmed</title>
</head>
<body>
    <h2>Hello! Your reservation is confirmed.</h2>

    <p>Thank you for choosing our hotel. Here are your reservation details:</p>

    <ul>
        <li>Reservation number: {{ $reservation->id }}</li>
        <li>Status: {{ $reservation->status }}</li>
        <li>Check-in: {{ $reservation->check_in->toDateString() }}</li>
        <li>Check-out: {{ $reservation->check_out->toDateString() }}</li>
    </ul>

    <p>We look forward to welcoming you!</p>
    <p>Best regards,<br>{{ config('app.name') }}</p>
</body>
</html>