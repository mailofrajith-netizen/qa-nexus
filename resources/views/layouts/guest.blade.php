<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · QA Nexus Bank</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('app.asset_version') }}">
</head>
<body class="guest">
<div class="guest-wrap">
    <div class="guest-brand">
        <span class="brand-mark lg">QN</span>
        <h1>QA Nexus Bank</h1>
        <p>A practice banking platform for end-to-end test automation.</p>
    </div>
    <div class="card guest-card">
        @yield('content')
    </div>
</div>
</body>
</html>
