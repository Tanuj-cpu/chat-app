<section>

    <div class="mb-4">
        <h4 class="mb-1">Profile Information</h4>
        <p class="text-muted mb-0">
            Update your account's profile information and email address.
        </p>
    </div>

    <!-- Verification Form -->
    <form id="send-verification"
          method="POST"
          action="{{ route('verification.send') }}">
        @csrf
    </form>

    <!-- Update Profile -->
    <form method="POST"
          action="{{ route('profile.update') }}">

        @csrf
        @method('PATCH')

        <!-- Name -->
        <div class="mb-3">
            <label for="name" class="form-label">
                Name
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $user->name) }}"
                class="form-control @error('name') is-invalid @enderror"
                required
                autofocus
                autocomplete="name">

            @error('name')
                <div class="invalid-feedback">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label">
                Email Address
            </label>

            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email', $user->email) }}"
                class="form-control @error('email') is-invalid @enderror"
                required
                autocomplete="username">

            @error('email')
                <div class="invalid-feedback">
                    {{ $message }}
                </div>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())

                <div class="alert alert-warning mt-3 mb-0">

                    <strong>Your email address is unverified.</strong>

                    <div class="mt-2">
                        <button
                            type="submit"
                            form="send-verification"
                            class="btn btn-link p-0">

                            Click here to re-send the verification email.

                        </button>
                    </div>

                </div>

                @if (session('status') === 'verification-link-sent')

                    <div class="alert alert-success mt-3">
                        A new verification link has been sent to your email address.
                    </div>

                @endif

            @endif

        </div>

        <div class="d-flex align-items-center gap-3">

            <button type="submit"
                    class="btn btn-primary">
                <i class="bi bi-check-circle me-2"></i>
                Save Changes
            </button>

            @if (session('status') === 'profile-updated')

                <span class="text-success fw-semibold">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Saved Successfully.
                </span>

            @endif

        </div>

    </form>

</section>