<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Stok</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900" x-data="{ open: window.innerWidth >= 1024 }">

    @include('partials.sidebar')
    <div :class="open ? 'lg:pl-64' : ''" class="min-h-screen flex flex-col transition-all duration-200">
        <header class="sticky top-0 z-20 h-14 bg-white border-b border-gray-200 flex items-center gap-4 px-4">            <button @click="open = !open" type="button" class="text-gray-700 text-2xl leading-none"
                    aria-label="Buka/tutup sidebar">&#9776;</button>
            <span class="text-lg font-semibold text-gray-900">@yield('heading')</span>
        </header>

        <main id="konten-utama" class="flex-1 p-4 md:p-6">
            @yield('content')
        </main>
    </div>

    @include('partials.realtime')

</body>
</html>