<!DOCTYPE html>
<html>
<head>
    <title>{{ $invoice['title'] ?? 'Invoice' }}</title>
</head>
<body>
    <h1>{{ $invoice['title'] ?? 'Invoice' }}</h1>
    <p>{{ $invoice['body'] ?? 'No content provided.' }}</p>
</body>
</html>
