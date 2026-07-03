<!-- Core -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"
    integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous">
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.min.js"
    integrity="sha384-Atwg2Pkwv9vp0ygtn1JAojH0nYbwNJLPhwyoVbhoPwBhjQPR5VtM2+xf0Uwh9KtT" crossorigin="anonymous">
</script>

<!-- Clarity Script -->
<script type="text/javascript">
    (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
    })(window, document, "clarity", "script", "ojmmmp0ggu");
</script>


<!-- Vendor JS -->
<script src="{{ url('/assets/js/on-screen.umd.min.js') }}"></script>

<!-- Slider -->
<script src="{{ url('/assets/js/nouislider.min.js') }}"></script>

<!-- Smooth scroll -->
<script src="{{ url('/assets/js/smooth-scroll.polyfills.min.js') }}"></script>

<!-- Apex Charts -->
<script src="{{ url('/vendor/apexcharts/apexcharts.min.js') }}"></script>

<!-- Charts -->
<script src="{{ url('/assets/js/chartist.min.js') }}"></script>
<script src="{{ url('/assets/js/chartist-plugin-tooltip.min.js') }}"></script>

<!-- Datepicker -->
<script src="https://cdn.jsdelivr.net/npm/vanillajs-datepicker@1.1.4/dist/js/datepicker.min.js"></script>

<!-- Sweet Alerts 2 -->
<script src="{{ url('/assets/js/sweetalert2.all.min.js') }}"></script>

<!-- Datatable -->
<script src="https://cdn.datatables.net/2.0.1/js/dataTables.min.js"></script>


<!-- Moment JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.27.0/moment.min.js"></script>

<!-- Notyf -->
<script src="{{ url('/vendor/notyf/notyf.min.js') }}"></script>

<!-- Simplebar -->
<script src="{{ url('/assets/js/simplebar.min.js') }}"></script>

<!-- Github buttons -->
<script async defer src="https://buttons.github.io/buttons.js"></script>

<!-- Volt JS -->
<script src="{{ url('/assets/js/volt.js') }}"></script>

@include('layouts.includes.alert')

<x-notify::notify />

@notifyJs

<livewire:scripts />

@stack('js')
<div style="border-top: 1px solid#EAECF0;"
    class="w-100 bg-white d-flex justify-content-center justify-content-md-start align-items-center p-3 mb-4 mt-4">
    <div style="color: #667085"
        class="w-100 d-flex justify-content-center justify-content-md-start flex-row align-items-center">
        <span>© 2019-<span class="current-year"></span></span>
        <a class="text-primary fw-normal" href="" target="_blank">
            &nbsp;Harvv
        </a>
    </div>
    {{--        <div class="col-12 col-md-8 col-xl-6 text-center text-lg-start"> --}}
    {{--            <!-- List --> --}}
    {{--            <ul class="list-inline list-group-flush list-group-borderless text-md-end mb-0"> --}}
    {{--                <li class="list-inline-item px-0 px-sm-2"> --}}
    {{--                    <a href="https://test.com/about">About</a> --}}
    {{--                </li> --}}
    {{--                <li class="list-inline-item px-0 px-sm-2"> --}}
    {{--                    <a href="https://test.com/themes">Themes</a> --}}
    {{--                </li> --}}
    {{--                <li class="list-inline-item px-0 px-sm-2"> --}}
    {{--                    <a href="https://test.com/blog">Blog</a> --}}
    {{--                </li> --}}
    {{--                <li class="list-inline-item px-0 px-sm-2"> --}}
    {{--                    <a href="https://test.com/contact">Contact</a> --}}
    {{--                </li> --}}
    {{--            </ul> --}}
    {{--        </div> --}}
</div>

@if(auth()->check())
    @php
        $current_user = auth()->user();
    @endphp
    <script>
        window.intercomSettings = {
            api_base: "https://api-iam.intercom.io",
            app_id: "x0rqrhbo",
            user_id: <?php echo json_encode($current_user->id) ?>, // IMPORTANT: Replace "user.id" with the variable you use to capture the user's ID
            name: <?php echo json_encode($current_user->first_name) ?>, // IMPORTANT: Replace "user.name" with the variable you use to capture the user's name
            email: <?php echo json_encode($current_user->email) ?>, // IMPORTANT: Replace "user.email" with the variable you use to capture the user's email address
            created_at: "<?php echo strtotime($current_user->created_at) ?>", // IMPORTANT: Replace "user.createdAt" with the variable you use to capture the user's sign-up date
        };
    </script>


    <script>
        // We pre-filled your app ID in the widget URL: 'https://widget.intercom.io/widget/x0rqrhbo'
        (function(){var w=window;var ic=w.Intercom;if(typeof ic==="function"){ic('reattach_activator');ic('update',w.intercomSettings);}else{var d=document;var i=function(){i.c(arguments);};i.q=[];i.c=function(args){i.q.push(args);};w.Intercom=i;var l=function(){var s=d.createElement('script');s.type='text/javascript';s.async=true;s.src='https://widget.intercom.io/widget/x0rqrhbo';var x=d.getElementsByTagName('script')[0];x.parentNode.insertBefore(s,x);};if(document.readyState==='complete'){l();}else if(w.attachEvent){w.attachEvent('onload',l);}else{w.addEventListener('load',l,false);}}})();
    </script>
@endif

</html>
