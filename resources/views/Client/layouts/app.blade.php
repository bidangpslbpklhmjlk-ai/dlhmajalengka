<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dinas Lingkungan Hidup')</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/header-search.css') }}">
    @stack('styles')
</head>
<body>

    {{-- Elemen yang harus berada SEBELUM header (contoh: latar hero di beranda) --}}
    @yield('pre-header')

    @include('Client.partials.header')
    @include('Client.partials.mobile-drawer')

    @yield('content')

    @include('Client.partials.footer')

    <script src="{{ asset('js/dashboard.js') }}"></script>
    @stack('scripts')
</body>
</html>
