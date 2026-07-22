@if (Route::has('login'))
    <nav class="d-flex align-items-center gap-2">
        @auth
            <a href="{{ url('/dashboard') }}" class="btn btn-primary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-outline-primary">
                Login
            </a>

            @if (Route::has('register'))
                <a href="{{ route('register') }}" class="btn btn-primary">
                    Register
                </a>
            @endif
        @endauth
    </nav>
@endif