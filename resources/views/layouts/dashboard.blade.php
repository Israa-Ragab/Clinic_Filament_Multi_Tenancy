<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
    dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}"
    class="light-style layout-menu-fixed">

@include('partials.header')
<body class="{{ app()->getLocale() == 'ar' ? 'rtl' : '' }}"
    dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
    <div class="layout-wrapper layout-content-navbar {{ app()->getLocale() == 'ar' ? 'layout-menu-rtl' : '' }}">

        <div class="layout-container">

            @include('partials.sidebar')

            <div class="layout-page">

                @include('partials.navbar')
                <div class="content-wrapper">

                    <div class="container-xxl flex-grow-1 container-p-y">
                        @yield('content')
                    </div>

                    @include('partials.footer')

                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>

        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    
    @include('partials.scripts')
</body>
</html>

