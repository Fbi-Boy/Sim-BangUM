<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; }
        body { min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; font-family: Poppins, system-ui, sans-serif; color: #1a2238; background: #eef2fd; }
        .guest-card { width: 100%; max-width: 430px; padding: 30px; background: #fff; border: 1px solid #e3e9f7; border-radius: 18px; box-shadow: 0 18px 45px rgba(37,72,180,.1); }
        .guest-brand { display: block; margin-bottom: 20px; font-size: 20px; font-weight: 700; color: #1a2238; text-decoration: none; }
        .guest-brand b { color: #2563eb; }
        h1 { font-size: 19px; margin-bottom: 8px; }
        p { font-size: 13px; line-height: 1.7; color: #5b6785; margin-bottom: 18px; }
        label { display: block; margin: 14px 0 6px; font-size: 12.5px; font-weight: 600; }
        input:not([type=hidden]) { width: 100%; padding: 11px 13px; font: inherit; font-size: 13.5px; color: inherit; background: #f5f8ff; border: 1px solid #dbe3f5; border-radius: 10px; }
        input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.15); }
        small { display: block; margin-top: 6px; font-size: 11.5px; color: #5b6785; }
        button { width: 100%; margin-top: 20px; padding: 12px; font: inherit; font-size: 13.5px; font-weight: 600; color: #fff; background: #2563eb; border: 0; border-radius: 10px; cursor: pointer; }
        button:hover { background: #1d4fd0; }
        button:focus-visible, a:focus-visible { outline: 3px solid rgba(37,99,235,.35); outline-offset: 2px; }
        .guest-link { display: block; margin-top: 16px; text-align: center; font-size: 12.5px; color: #2563eb; }
        .guest-msg { margin-bottom: 14px; padding: 10px 13px; border-radius: 10px; font-size: 12.5px; line-height: 1.6; color: #b91c1c; background: #fdecec; }
        .guest-msg.ok { color: #047857; background: #e4f7ef; }
    </style>
</head>
<body>
    <main class="guest-card">
        <a href="/" class="guest-brand">SIM-<b>BU</b></a>
        @if(session('status'))<div class="guest-msg ok" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="guest-msg" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
        {{ $slot }}
    </main>
</body>
</html>
