
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>


    <!-- Volt CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('css')
</head>
<body>
<main class="content">
    <div class="min-vh-100">
        <div class="bg-soft mt-3">
            @yield('content')
            {{ $slot ?? '' }}
        </div>
    </div>
</main>
</body>
</html>
