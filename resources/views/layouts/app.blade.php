<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Dynamic SEO Title -->
    <title>@yield('title', 'LMSP | Smart Library Management SaaS Platform')</title>

    <!-- SEO Meta Description -->
    <meta name="description" content="@yield('meta_description', 'LMSP is a Study Library Management SaaS platform designed to simplify and manage modern study library operations.')">

    <!-- SEO Meta Keywords -->
    <meta name="keywords" content="@yield('meta_keywords', 'LMSP, Study Library SaaS, Study Library Management Software, Library Management SaaS, Study Library Software, Library Management System, Online Library Management, Library Administration Software')">

    <meta name="author" content="LMSP">
    <meta name="application-name" content="LMSP">

    <!-- Search Engine Indexing -->
    <meta name="robots" content="@yield('meta_robots', 'index,follow')">

    <!-- Canonical URL -->
    <link rel="canonical" href="@yield('canonical_url', url()->current())">

    <!-- Theme Color -->
    <meta name="theme-color" content="#07162e">

    <!-- Open Graph SEO (Facebook, LinkedIn, WhatsApp) -->
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="LMSP">
    <meta property="og:title" content="@yield('og_title', trim(View::yieldContent('title', 'LMSP | Smart Study Library Management SaaS')))">
    <meta property="og:description" content="@yield('meta_description', 'LMSP is a Study Library Management SaaS platform designed to simplify and manage modern study library operations.')">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">

    @hasSection('meta_image')
        <meta property="og:image" content="@yield('meta_image')">
        <meta name="twitter:image" content="@yield('meta_image')">
    @endif

    <!-- Twitter SEO -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', trim(View::yieldContent('title', 'LMSP | Smart Study Library Management SaaS')))">
    <meta name="twitter:description" content="@yield('meta_description', 'LMSP is a Study Library Management SaaS platform.')">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap"
        rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>

    <!-- Bootstrap 5.3.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <!-- Website Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('image/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">

    <!-- Apple Touch Icon -->
    <link rel="apple-touch-icon" href="{{ asset('image/favicon.png') }}">
    <!-- Custom Global CSS -->
    <style>
        :root {
            --navy: #07162e;
            --blue: #0f7cff;
            --cyan: #35d5ff;
            --ink: #10213d;
            --glass: rgba(255, 255, 255, .75);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 100px;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            color: var(--ink);
            background-color: #f8fbff;
            overflow-x: hidden;
        }

        .font-head {
            font-family: 'Space Grotesk', sans-serif;
        }

        .bg-soft {
            background: linear-gradient(180deg, #f8fbff, #eef7ff);
        }

        .glass-card {
            background: var(--glass);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, .9);
        }

        .logo-box {
            background: linear-gradient(145deg, #0d64dc, #30cfff);
            box-shadow: 0 8px 18px rgba(19, 128, 255, .25);
        }

        .btn-main {
            background: linear-gradient(135deg, #1592ff, #0e66ef);
            color: #fff;
            border: 0;
            font-weight: 700;
            transition: .25s ease;
        }

        .btn-main:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(13, 115, 246, .28);
        }

        .gradient-text {
            background: linear-gradient(90deg, #43dfff, #8ea6ff, #54f6c0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Hero Section */
        .hero-section {
            padding-top: 150px;
            background:
                radial-gradient(circle at 80% 20%, rgba(40, 178, 255, .35), transparent 25%),
                linear-gradient(125deg, #05152f 0%, #082a53 52%, #0b5db8 100%);
        }

        /* Interactive Cards */
        .hover-lift {
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(28, 83, 137, .12) !important;
        }

        /* Scroll Reveal */
        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity .7s ease, transform .7s ease;
        }

        .reveal.show {
            opacity: 1;
            transform: none;
        }

        /* Mobile Optimization */
        @media (max-width: 768px) {
            .hero-section {
                padding-top: 120px;
            }
        }

        /* Accessibility */
        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }

            .reveal {
                opacity: 1;
                transform: none;
            }
        }
    </style>

    <!-- Page Specific Styles -->
    @stack('styles')

    <!-- Additional SEO Meta Tags -->
    @stack('meta')

</head>

<body class="d-flex flex-column min-vh-100 position-relative">

    {{-- Global Navbar --}}
    @include('layouts.header')

    {{-- Page Content --}}
    <main class="flex-grow-1">
        @yield('content')
    </main>

    {{-- Global Footer --}}
    @include('layouts.footer')

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Global Notification System -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // SweetAlert Flash Messages
            const flashMessages = [{
                    icon: 'success',
                    title: @json(session('success')),
                    timer: 3500
                },
                {
                    icon: 'error',
                    title: @json(session('error')),
                    timer: 4000
                },
                {
                    icon: 'warning',
                    title: @json(session('warning')),
                    timer: 4000
                },
                {
                    icon: 'info',
                    title: @json(session('info')),
                    timer: 3500
                }
            ];

            flashMessages.forEach(message => {
                if (message.title) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: message.icon,
                        title: message.title,
                        showConfirmButton: false,
                        timer: message.timer,
                        timerProgressBar: true
                    });
                }
            });

            // Laravel Validation Errors
            const validationErrors = @json($errors->all());

            if (validationErrors.length > 0) {

                const errorList = document.createElement('ul');

                errorList.style.cssText =
                    'margin:0;padding-left:20px;text-align:left;';

                validationErrors.forEach(error => {
                    const li = document.createElement('li');
                    li.textContent = error;
                    errorList.appendChild(li);
                });

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Please check the form.',
                    html: errorList,
                    showConfirmButton: false,
                    timer: 6000,
                    timerProgressBar: true
                });
            }

            // Scroll Reveal Animation
            if ('IntersectionObserver' in window) {

                const observer = new IntersectionObserver((entries) => {

                    entries.forEach(entry => {

                        if (entry.isIntersecting) {
                            entry.target.classList.add('show');
                            observer.unobserve(entry.target);
                        }

                    });

                }, {
                    threshold: 0.1
                });

                document.querySelectorAll('.reveal').forEach(el => {
                    observer.observe(el);
                });

            } else {
                document.querySelectorAll('.reveal').forEach(el => {
                    el.classList.add('show');
                });
            }

        });
    </script>

    <!-- Global Form Double Submit Protection -->
    <script>
        document.addEventListener('submit', function(e) {

            if (e.defaultPrevented) return;

            const form = e.target;

            if (!form || form.tagName !== 'FORM') return;

            // Skip AJAX or special forms when required
            if (form.hasAttribute('data-no-double-submit')) return;

            const method = (form.getAttribute('method') || 'GET').toUpperCase();

            if (method === 'GET') return;

            // Prevent repeated submissions
            if (form.dataset.submitLocked === 'true') {
                e.preventDefault();
                return;
            }

            form.dataset.submitLocked = 'true';

            form.setAttribute('aria-busy', 'true');

            const buttons = form.querySelectorAll(
                'button:not([type]), button[type="submit"], input[type="submit"]'
            );

            buttons.forEach(btn => {

                if (btn.tagName === 'BUTTON') {

                    btn.dataset.oldHtml = btn.innerHTML;

                    btn.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin me-1"></i> Processing...';

                }

                btn.disabled = true;

            });

        });

        // Restore forms when browser restores a page from history
        window.addEventListener('pageshow', function() {

            document.querySelectorAll('form[data-submit-locked="true"]').forEach(form => {

                form.dataset.submitLocked = 'false';

                form.removeAttribute('aria-busy');

                const buttons = form.querySelectorAll(
                    'button:not([type]), button[type="submit"], input[type="submit"]'
                );

                buttons.forEach(btn => {

                    btn.disabled = false;

                    if (btn.dataset.oldHtml) {
                        btn.innerHTML = btn.dataset.oldHtml;
                        delete btn.dataset.oldHtml;
                    }

                });

            });

        });
    </script>

    <!-- Page Specific Scripts -->
    @stack('scripts')

</body>

</html>
