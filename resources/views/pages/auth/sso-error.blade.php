<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SSO Gagal — Warung Pojok Oremus</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('assets/favicon-logo.png') }}?v=3">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: #1e293b; font-family: system-ui, sans-serif; }
        main { max-width: 420px; margin: 16px; padding: 32px; background: #fff; border-radius: 12px; text-align: center; }
        h1 { margin: 0 0 12px; font-size: 1.25rem; }
        p { margin: 0 0 24px; line-height: 1.5; }
        a { display: inline-block; padding: 10px 20px; border-radius: 8px; background: #1e293b; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>Login SSO gagal</h1>
        <p>{{ $message }}</p>
        @if ($portalUrl)
            <a href="{{ $portalUrl }}">Kembali ke Portal</a>
        @endif
    </main>
</body>
</html>
