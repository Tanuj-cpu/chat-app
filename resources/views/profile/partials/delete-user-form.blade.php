<section>

    <div class="mb-4">
        <h4 class="text-danger mb-1">
            Delete Account
        </h4>

        <p class="text-muted mb-0">
            Once your account is deleted, all of its resources and data will be
            permanently deleted. Before deleting your account, please download
            any data or information that you wish to retain.
        </p>
    </div>

    <!-- Delete Button -->
    <button
        type="button"
        class="btn btn-danger"
        data-bs-toggle="modal"
        data-bs-target="#deleteAccountModal">

        <i class="bi bi-trash3 me-2"></i>
        Delete Account

    </button>

    <!-- Delete Account Modal -->
    <div class="modal fade"
         id="deleteAccountModal"
         tabindex="-1"
         aria-labelledby="deleteAccountModalLabel"
         aria-hidden="true">

        <div class="modal-dialog">

            <div class="modal-content">

                <form method="POST"
                      action="{{ route('profile.destroy') }}">

                    @csrf
                    @method('DELETE')

                    <div class="modal-header">

                        <h5 class="modal-title"
                            id="deleteAccountModalLabel">

                            Confirm Account Deletion

                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <p class="text-muted">
                            Are you sure you want to permanently delete your
                            account? This action cannot be undone.

                            <br><br>

                            Please enter your password to confirm.
                        </p>

                        <!-- Password -->
                        <div class="mt-3">

                            <label for="password"
                                   class="form-label">

                                Password

                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @if($errors->userDeletion->has('password')) is-invalid @endif"
                                placeholder="Enter your password">

                            @if($errors->userDeletion->has('password'))
                                <div class="invalid-feedback">
                                    {{ $errors->userDeletion->first('password') }}
                                </div>
                            @endif

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button type="submit"
                                class="btn btn-danger">

                            <i class="bi bi-trash3 me-2"></i>
                            Delete Account

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    @if($errors->userDeletion->isNotEmpty())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new bootstrap.Modal(document.getElementById('deleteAccountModal')).show();
            });
        </script>
    @endif

</section>