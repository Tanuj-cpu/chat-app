<x-guest-layout>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">

                <div class="card shadow border-0 rounded-4">
                    <div class="card-body p-4">

                        <div class="text-center mb-4">
                            <i class="bi bi-envelope-check-fill display-4 text-primary"></i>
                            <h3 class="mt-3">Verify Your Email</h3>
                            <p class="text-muted mb-0">
                                Thanks for signing up! Before getting started, please verify your
                                email address by clicking the verification link we just sent to
                                your inbox.
                            </p>
                        </div>

                        @if (session('status') == 'verification-link-sent')
                            <div class="alert alert-success">
                                A new verification link has been sent to the email address you
                                provided during registration.
                            </div>
                        @endif

                        <!-- Resend Verification Email -->
                        <form method="POST"
                              action="{{ route('verification.send') }}"
                              class="mb-3">
                            @csrf

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-envelope-arrow-up me-2"></i>
                                    Resend Verification Email
                                </button>
                            </div>
                        </form>

                        <hr>

                        <!-- Logout -->
                        <form method="POST"
                              action="{{ route('logout') }}">
                            @csrf

                            <div class="d-grid">
                                <button type="submit"
                                        class="btn btn-outline-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>
                                    Log Out
                                </button>
                            </div>
                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>

</x-guest-layout>