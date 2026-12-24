@props(['judul'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}, Panenata</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#isi" class="sr-only z-50 rounded-full bg-white px-6 py-3 font-medium focus:not-sr-only focus:fixed focus:top-4 focus:left-4">Lewati ke isi</a>
    {{ $slot }}
</body>
</html>
