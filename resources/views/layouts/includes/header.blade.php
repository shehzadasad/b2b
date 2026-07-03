<!DOCTYPE html>
<html lang="en">
<head>

    <title>{{env('APP_NAME')}}</title>

<!-- Favicons -->
<link rel="apple-touch-icon" href="{{url('assets/img/favicon/favicon.ico')}}" sizes="180x180">
<link rel="icon" href="{{url('assets/img/favicon/favicon.ico')}}" sizes="32x32" type="image/png">
<link rel="icon" href="{{url('assets/img/favicon/favicon.ico')}}" sizes="16x16" type="image/png">

<link rel="mask-icon" href="{{url('assets/img/favicon/favicon.ico')}}" color="#563d7c">
<link rel="icon" href="{{url('assets/img/favicon/favicon.ico')}}">
<meta name="msapplication-config" content="{{url('assets/img/favicon/favicon.ico')}}">
<meta name="theme-color" content="#563d7c">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">

<!-- Apex Charts -->
<link type="text/css" href="{{url('/vendor/apexcharts/apexcharts.css')}}" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-+0n0xVW2eSR5OomGNYDnhzAbDsOXxcvSN1TPprVMTNDbiYZCxYbOOl7+AMvyTG2x" crossorigin="anonymous">
<!-- Datepicker -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/vanillajs-datepicker@1.1.4/dist/css/datepicker.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/vanillajs-datepicker@1.1.4/dist/css/datepicker-bs4.min.css">

<!-- Fontawesome -->
<link type="text/css" href="{{url('/vendor/fontawesome-free/css/all.min.css')}}" rel="stylesheet">

<!-- Datatables -->
<link type="text/css" href="https://cdn.datatables.net/2.0.1/css/dataTables.dataTables.min.css" rel="stylesheet">


<!-- Sweet Alert -->
<link type="text/css" href="{{url('/vendor/sweetalert2/sweetalert2.min.css')}}" rel="stylesheet">

<!-- Notyf -->
<link type="text/css" href="{{url('/vendor/notyf/notyf.min.css')}}" rel="stylesheet">

    @notifyCss

    @stack('css')
<!-- Volt CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])


    @livewireStyles



<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
</head>
