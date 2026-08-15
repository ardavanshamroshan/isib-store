<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' | '.config('isib.name') : config('isib.name') }}
</title>

<meta name="application-name" content="{{ config('isib.name') }}">
<meta name="theme-color" content="#00c760">

<link rel="shortcut icon" href="/fav/android-chrome-192x192.png">
<link rel="icon" type="image/png" sizes="192x192" href="/fav/android-chrome-192x192.png">
<link rel="icon" type="image/png" sizes="512x512" href="/fav/android-chrome-512x512.png">
<link rel="apple-touch-icon" href="/fav/android-chrome-192x192.png">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
