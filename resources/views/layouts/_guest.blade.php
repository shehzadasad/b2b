<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="apple-touch-icon" href="{{ url('assets/img/favicon/favicon.png') }}" sizes="180x180">
    <link rel="icon" href="{{ url('assets/img/favicon/favicon.png') }}" sizes="32x32" type="image/png">
    <link rel="icon" href="{{ url('assets/img/favicon/favicon.png') }}" sizes="16x16" type="image/png">

    <link rel="mask-icon" href="{{ url('assets/img/favicon/favicon.png') }}" color="#563d7c">
    <link rel="icon" href="{{ url('assets/img/favicon/favicon.png') }}">

    <title>Harvv B2B BNPL</title>
    <link type="text/css" href="{{ url('/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link type="text/css" href="{{ url('/vendor/notyf/notyf.min.css') }}" rel="stylesheet">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    {{--    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet"/> --}}

    @notifyCss
    <!-- Scripts -->
    @vite(['resources/css/guest.css', 'resources/js/guest.js'])

    @stack('css')


</head>

<body class="font-sans text-gray-900 antialiased">
    <main class="bg-white">
        <!-- Section -->
        <section class=" pt-0 pt-sm-5 bg-soft d-flex align-items-center">
            <div class="container-fluid px-0">
                {{ $slot ?? '' }}
                @yield('content')
            </div>
        </section>
    </main>


    @stack('js')
    <script src="{{ url('/vendor/notyf/notyf.min.js') }}"></script>
    @include('layouts.includes.alert')

    <x-notify::notify />
    @notifyJs

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var forms = document.querySelectorAll('.needs-validation');
            forms.forEach(function(form) {
                var inputs = form.querySelectorAll('input, textarea, select');

                inputs.forEach(function(input) {
                    input.addEventListener('focus', function() {
                        // Remove the is-invalid class from the input
                        this.classList.remove('is-invalid');

                        // Target the next sibling of the input's parent .form-group which should be the invalid-feedback
                        var formGroup = this.closest('.form-group');
                        if (formGroup) {
                            var feedbackElement = formGroup.nextElementSibling;
                            if (feedbackElement && feedbackElement.classList.contains(
                                    'invalid-feedback')) {
                                feedbackElement.style.display = 'none';
                            }
                        }
                    });
                });
            });
        });
    </script>
</body>

</html>
