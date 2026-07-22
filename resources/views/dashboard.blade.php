<x-app-layout>

    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Dashboard</h2>

            <div class="d-flex align-items-center gap-2">
                <!-- Chat: opens the send-notification modal -->
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendNotificationModal">
                    <i class="bi bi-chat-dots me-2"></i>
                    Chat
                </button>
            </div>
        </div>
    </x-slot>

    <div class="container py-5">
        <div class="row">
            <div class="col">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h4>Welcome, {{ auth()->user()->name }}</h4>
                        <p class="text-muted mb-0">You're logged in successfully.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Push Notification Modal -->
    <div class="modal fade" id="sendNotificationModal" tabindex="-1" aria-labelledby="sendNotificationModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="sendNotificationForm">
            <div class="modal-header">
              <h5 class="modal-title" id="sendNotificationModalLabel">Send Push Notification</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

              <div id="notifAlert" class="alert d-none" role="alert"></div>

              <div class="mb-3">
                <label for="user_id" class="form-label">Select User</label>
                <select class="form-select" id="user_id" name="user_id" required>
                  {{-- <option value="">Loading users...</option> --}}
                  <option value="2">Sangam sangamgrintech@gmail.com</option>
                </select>
              </div>

              <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" class="form-control" id="title" name="title" maxlength="255" required>
              </div>

              <div class="mb-3">
                <label for="message" class="form-label">Message</label>
                <textarea class="form-control" id="message" name="message" rows="3" maxlength="1000" required></textarea>
              </div>

            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" id="sendNotifBtn">Send</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <x-slot:scripts>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl   = document.getElementById('sendNotificationModal');
        const userSelect = document.getElementById('user_id');
        const form       = document.getElementById('sendNotificationForm');
        const alertBox   = document.getElementById('notifAlert');
        const sendBtn    = document.getElementById('sendNotifBtn');

        modalEl.addEventListener('show.bs.modal', function () {
            alertBox.classList.add('d-none');
            form.reset();
            userSelect.innerHTML = '<option value="">Loading users...</option>';

            fetch("{{ route('notifications.users') }}")
                .then(res => res.json())
                .then(users => {
                    if (!users.length) {
                        userSelect.innerHTML = '<option value="">No users with FCM token</option>';
                        return;
                    }
                    userSelect.innerHTML = '<option value="">-- Select a user --</option>' +
                        users.map(u => `<option value="${u.id}">${u.name} (${u.email})</option>`).join('');
                })
                .catch(() => {
                    userSelect.innerHTML = '<option value="">Failed to load users</option>';
                });
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            sendBtn.disabled = true;
            sendBtn.textContent = 'Sending...';

            fetch("{{ route('notifications.send') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    user_id: userSelect.value,
                    title: document.getElementById('title').value,
                    message: document.getElementById('message').value,
                }),
            })
            .then(res => res.json().then(data => ({ status: res.status, body: data })))
            .then(({ status, body }) => {
                alertBox.classList.remove('d-none', 'alert-success', 'alert-danger');
                if (status === 200 && body.success) {
                    alertBox.classList.add('alert-success');
                    alertBox.textContent = body.message;
                    form.reset();
                } else {
                    alertBox.classList.add('alert-danger');
                    alertBox.textContent = body.error
                        || (body.errors ? Object.values(body.errors).flat().join(' ') : 'Failed to send notification.');
                }
            })
            .catch(() => {
                alertBox.classList.remove('d-none');
                alertBox.classList.add('alert-danger');
                alertBox.textContent = 'Something went wrong.';
            })
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.textContent = 'Send';
            });
        });
    });
    </script>
    </x-slot:scripts>

</x-app-layout>