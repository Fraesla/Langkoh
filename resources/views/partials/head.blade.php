<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#6e0f1f">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="icon" href="{{ asset('img/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('img/icon-192.png') }}">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('css/langkoh.css') }}?v={{ filemtime(public_path('css/langkoh.css')) }}" rel="stylesheet">
