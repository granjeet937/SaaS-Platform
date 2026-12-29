<div class="nav-shell position-absolute top-0 start-50 translate-middle-x w-100 px-3 z-3"
    style="max-width: 1450px; margin-top: 16px;">
    <nav class="navbar navbar-expand-lg glass-card rounded-4 px-3 py-2">
        <div class="container-fluid p-0">
            <a class="navbar-brand d-flex align-items-center gap-2 m-0 p-0" href="{{ url('/') }}">
                <img src="{{ asset('image/favicon.png') }}" alt="LMSP"
                    style="width: 46px; height: 46px; object-fit: contain;">
                <div>
                    <strong class="font-head fs-5 d-block lh-1 text-dark">LMSP</strong>
                    <small class="text-secondary fw-semibold d-block"
                        style="font-size: 10px; letter-spacing: 0.1px; margin-top: 2px;">
                        Library Management Platform
                    </small>
                </div>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto fw-bold gap-lg-2">
                    <li class="nav-item"><a class="nav-link px-3 text-dark active" href="/">Home</a></li>
                    <li class="nav-item"><a class="nav-link px-3 text-secondary" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link px-3 text-secondary" href="#how">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link px-3 text-secondary" href="#pricing">Pricing</a></li>
                    <li class="nav-item"><a class="nav-link px-3 text-secondary" href="#contact">Contact</a></li>
                </ul>
                @auth

                    <span class="d-flex align-items-center px-2 small fw-bold text-dark">
                        <i class="fa-solid fa-user-circle text-primary me-2"></i>
                        {{ Auth::user()->name }}
                    </span>

                    <a href="/library-dashboard" class="btn btn-primary fw-bold rounded-3 px-2 py-1">
                        Dashboard
                    </a>
                    <form method="POST" action="{{ route('library.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger fw-bold rounded-3 px-2 py-1 mx-1">
                            Logout
                        </button>
                    </form>
                @else
                    <a href="{{ url('/library-login') }}" class="btn btn-outline-primary fw-bold rounded-3 px-3 mx-1 py-2">
                        Login
                    </a>

                    <a href="{{ url('/library-registration') }}" class="btn btn-main rounded-3 px-3 py-2">
                        Get Started
                        <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                @endauth
            </div>
        </div>
        <button type="button" id="langSingleToggle"
            class="btn btn-sm btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1 fw-semibold notranslate"
            onclick="toggleLanguage()" title="Switch Language" style="font-size: 11px; height: 32px;">
            <span id="langSingleLabel">हिंदी</span>
        </button>
    </nav>
</div>
