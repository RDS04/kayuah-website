<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'KAYUAH' }} — Dashboard Admin Kayuh</title>
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/kayuh-icon.png') }}">
<link rel="stylesheet" href="{{ asset('css/kayuh.css') }}?v={{ @filemtime(public_path('css/kayuh.css')) ?: 2 }}">
