<x-app-layout>

    <x-slot name="header">
        <h2 class="mb-0">
            {{ $user->name }}
        </h2>
    </x-slot>

    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-lg-8">

                <div class="card shadow-sm border-0">

                    <div class="card-body p-5">

                        <div class="text-center">

                            <img
                                src="{{ asset($user->avatar ?? 'assets/images/profile/profile.jpg') }}"
                                alt="{{ $user->name }}"
                                class="rounded-circle mb-3"
                                width="140"
                                height="140"
                                style="object-fit: cover;">

                            <h3 class="mb-1">
                                {{ $user->name }}
                            </h3>

                            <p class="text-muted mb-3">
                                {{ '@' . $user->username }}
                            </p>

                            @if($user->role === 'super_admin')
                                <span class="badge bg-danger">
                                    Super Admin
                                </span>
                            @elseif($user->role === 'admin')
                                <span class="badge bg-warning text-dark">
                                    Admin
                                </span>
                            @else
                                <span class="badge bg-primary">
                                    User
                                </span>
                            @endif

                        </div>

                        <hr>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <strong>Name</strong>
                                <p class="mb-0">{{ $user->name }}</p>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Username</strong>
                                <p class="mb-0">{{ $user->username }}</p>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Email</strong>
                                <p class="mb-0">{{ $user->email }}</p>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Role</strong>
                                <p class="mb-0 text-capitalize">
                                    {{ str_replace('_', ' ', $user->role) }}
                                </p>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Account Type</strong>
                                <p class="mb-0 text-capitalize">
                                    {{ $user->account_type }}
                                </p>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Status</strong>

                                @if($user->is_active)
                                    <span class="badge bg-success">
                                        Active
                                    </span>
                                @else
                                    <span class="badge bg-danger">
                                        Inactive
                                    </span>
                                @endif
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Email Verified</strong>

                                @if($user->email_verified_at)
                                    <span class="badge bg-success">
                                        Verified
                                    </span>
                                @else
                                    <span class="badge bg-secondary">
                                        Not Verified
                                    </span>
                                @endif
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Joined</strong>
                                <p class="mb-0">
                                    {{ format_date($user->created_at) }}
                                </p>
                            </div>

                        </div>

                        <hr>

                        <div class="text-end">

                            <a href="{{ route('dashboard') }}"
                               class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>
                                Back
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>