<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-campus-name="{{ app(\App\Services\SettingsService::class)->campusName() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#082f2b">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'MutaraBookIt!') }}</title>

        <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><rect width=%22100%22 height=%22100%22 rx=%2224%22 fill=%22%230d7a6f%22/><path d=%22M25 68V32h13l24 26V32h13v36H62L38 42v26z%22 fill=%22white%22/></svg>">

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="min-h-screen bg-[#f5f7f7] font-sans text-slate-900 antialiased">
        @inertia
    </body>
</html>
