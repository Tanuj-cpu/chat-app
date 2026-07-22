<section>

    <div class="mb-4">
        <h4 class="mb-1">
            Update Password
        </h4>

        <p class="text-muted mb-0">
            Ensure your account is using a long, random password to stay secure.
        </p>
    </div>

    <form method="POST" action="{{ route('password.update') }}">

        @csrf
        @method('PUT')

        <!-- Current Password -->
        <div class="mb-3">
            <label for="update_password_current_password" class="form-label">
                Current Password
            </label>

            <input
                type="password"
                id="update_password_current_password"
                name="current_password"
                class="form-control @if($errors->updatePassword->has('current_password')) is-invalid @endif"
                autocomplete="current-password">

            @if ($errors->updatePassword->has('current_password'))
                <div class="invalid-feedback">
                    {{ $errors->updatePassword->first('current_password') }}
                </div>
            @endif
        </div>

        <!-- New Password -->
        <div class="mb-3">
            <label for="update_password_password" class="form-label">
                New Password
            </label>

            <input
                type="password"
                id="update_password_password"
                name="password"
                class="form-control @if($errors->updatePassword->has('password')) is-invalid @endif"
                autocomplete="new-password">

            @if ($errors->updatePassword->has('password'))
                <div class="invalid-feedback">
                    {{ $errors->updatePassword->first('password') }}
                </div>
            @endif
        </div>

        <!-- Confirm Password -->
        <div class="mb-4">
            <label for="update_password_password_confirmation" class="form-label">
                Confirm Password
            </label>

            <input
                type="password"
                id="update_password_password_confirmation"
                name="password_confirmation"
                class="form-control @if($errors->updatePassword->has('password_confirmation')) is-invalid @endif"
                autocomplete="new-password">

            @if ($errors->updatePassword->has('password_confirmation'))
                <div class="invalid-feedback">
                    {{ $errors->updatePassword->first('password_confirmation') }}
                </div>
            @endif
        </div>

        <div class="d-flex align-items-center gap-3">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-shield-lock me-2"></i>
                Save Password
            </button>

            @if (session('status') === 'password-updated')
                <span class="text-success fw-semibold">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Password updated successfully.
                </span>
            @endif

        </div>

    </form>

</section>