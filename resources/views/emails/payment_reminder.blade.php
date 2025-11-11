<!DOCTYPE html>
<html>

<head>
    <title>Payment Reminder</title>
</head>

<body>
    <h1>Hi, {{ $userName }}</h1>
    <p>This is a reminder that your transaction with the following details is still pending:</p>

    <ul>
        <li><strong>Invoice Number:</strong> {{ $transactionId }}</li>
        <li><strong>Amount:</strong> Rp {{ number_format($amount, 2) }}</li>
        <li><strong>Payment Method:</strong> {{ $paymentMethod }}</li>
    </ul>

    <p>Please complete your payment as soon as possible to avoid cancellation.</p>

    <p>Thank you!</p>
</body>

</html>
