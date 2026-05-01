<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Management — Store Room</title>
    <link rel="icon" type="image/png" href="{{ asset('images/franklin-baker-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.0/css/dataTables.dataTables.min.css">
</head>
<body>
<div class="inv-shell">
    @include('partials.sidebar')
    <div class="inv-shell-main">
        <div class="dash-container">
            <main class="dash-content-area">
                <header class="dash-top-bar">
                    <img src="{{ asset('images/franklin-baker-logo.png') }}" alt="Franklin Baker" class="dash-top-bar-logo">
                    <div class="dash-top-bar-title">
                        <h1 class="dash-top-bar-heading">User Management</h1>
                        <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
                    </div>
                    @include('partials.topbar-profile')
                </header>

                @if(session('message'))
                    <div class="alert alert-{{ session('messageType', 'success') === 'danger' ? 'danger' : 'success' }}" id="settings-alert">
                        <i class="fas fa-{{ session('messageType') === 'danger' ? 'exclamation-circle' : 'check-circle' }}"></i>
                        {{ session('message') }}
                    </div>
                @endif

                <div class="settings-content" style="margin-top: 12px;">
                    <div class="settings-pane active">
                        <div style="display: flex; justify-content: flex-end; margin-bottom: 16px;">
                            <button type="button" class="btn btn-primary" id="add-user-btn">
                                <i class="fas fa-user-plus"></i> Add New User
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="settings-table" id="users-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Role</th>
                                        <th>Created On</th>
                                        <th>Created By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($users as $u)
                                        <tr>
                                            <td>{{ $u->id }}</td>
                                            <td>{{ $u->username ?? '—' }}</td>
                                            <td>{{ $u->name }}</td>
                                            <td>
                                                @php
                                                    $roleClass = 'role-store-room-assistant';
                                                    if ($u->role === 'Store Room Supervisor') {
                                                        $roleClass = 'role-store-room-supervisor';
                                                    }
                                                @endphp
                                                <span class="role-badge {{ $roleClass }}">{{ $u->role ?? 'Store Room Assistant' }}</span>
                                            </td>
                                            <td>{{ $u->created_at?->format('M d, Y') ?? '—' }}</td>
                                            <td>{{ $u->created_by ?? '—' }}</td>
                                            <td>
                                                <div class="action-btns">
                                                    <button type="button" class="action-btn edit" title="Edit"
                                                        onclick="editUser({{ $u->id }}, '{{ addslashes($u->username ?? '') }}', '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ addslashes($u->contact_number ?? '') }}', '{{ addslashes($u->address ?? '') }}', '{{ addslashes($u->role ?? 'Store Room Assistant') }}')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    @if($u->id !== auth()->id())
                                                        <button type="button" class="action-btn del" title="Delete" onclick="deleteUser({{ $u->id }})">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal" id="add-user-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New User</h3>
            <button type="button" class="modal-close" data-close="add-user-modal">&times;</button>
        </div>
        <form action="{{ route('settings.users.store') }}" method="post">
            @csrf
            <input type="hidden" name="form_type" value="add">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="new_username">Username</label>
                        <input type="text" id="new_username" name="username" class="form-control" value="{{ old('username') }}" required>
                        @error('username') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="new_name">Full Name</label>
                        <input type="text" id="new_name" name="name" class="form-control" value="{{ old('name') }}" required>
                        @error('name') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="new_email">Email</label>
                        <input type="email" id="new_email" name="email" class="form-control" value="{{ old('email') }}" required>
                        @error('email') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="new_contact_number">Contact Number</label>
                        <input type="text" id="new_contact_number" name="contact_number" class="form-control" value="{{ old('contact_number') }}">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="new_address">Address</label>
                <textarea id="new_address" name="address" class="form-control" rows="3">{{ old('address') }}</textarea>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="new_password">Password</label>
                        <input type="password" id="new_password" name="password" class="form-control" required>
                        @error('password') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                        @include('partials.password-strength-hints', ['prefix' => 'add-user'])
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="new_password_confirmation">Confirm Password</label>
                        <input type="password" id="new_password_confirmation" name="password_confirmation" class="form-control" required>
                        <div class="password-feedback" id="add-user-password-feedback"></div>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="new_role">Role</label>
                <select id="new_role" name="role" class="form-control" required>
                    <option value="Store Room Assistant" {{ old('role') === 'Store Room Assistant' ? 'selected' : '' }}>Store Room Assistant</option>
                    <option value="Store Room Supervisor" {{ old('role') === 'Store Room Supervisor' ? 'selected' : '' }}>Store Room Supervisor</option>
                    <option value="Engineering Supervisor" {{ old('role') === 'Engineering Supervisor' ? 'selected' : '' }}>Engineering Supervisor</option>
                    <option value="Production Supervisor" {{ old('role') === 'Production Supervisor' ? 'selected' : '' }}>Production Supervisor</option>
                    <option value="HR Supervisor" {{ old('role') === 'HR Supervisor' ? 'selected' : '' }}>HR Supervisor</option>
                    <option value="Finance Supervisor" {{ old('role') === 'Finance Supervisor' ? 'selected' : '' }}>Finance Supervisor</option>
                    <option value="Taxation Supervisor" {{ old('role') === 'Taxation Supervisor' ? 'selected' : '' }}>Taxation Supervisor</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close-btn" data-close="add-user-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal" id="edit-user-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit User</h3>
            <button type="button" class="modal-close" data-close="edit-user-modal">&times;</button>
        </div>
        <form action="{{ route('settings.users.update') }}" method="post">
            @csrf
            <input type="hidden" name="user_id" id="edit_user_id" value="{{ old('user_id') }}">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="edit_username">Username</label>
                        <input type="text" id="edit_username" name="username" class="form-control" value="{{ old('username') }}" required>
                        @error('username') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="edit_name">Full Name</label>
                        <input type="text" id="edit_name" name="name" class="form-control" value="{{ old('name') }}" required>
                        @error('name') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email" class="form-control" value="{{ old('email') }}" required>
                        @error('email') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="edit_contact_number">Contact Number</label>
                        <input type="text" id="edit_contact_number" name="contact_number" class="form-control" value="{{ old('contact_number') }}">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label for="edit_address">Address</label>
                <textarea id="edit_address" name="address" class="form-control" rows="3">{{ old('address') }}</textarea>
            </div>
            <div class="form-group">
                <label for="edit_role">Role</label>
                <select id="edit_role" name="role" class="form-control" required>
                    <option value="Store Room Assistant" {{ old('role') === 'Store Room Assistant' ? 'selected' : '' }}>Store Room Assistant</option>
                    <option value="Store Room Supervisor" {{ old('role') === 'Store Room Supervisor' ? 'selected' : '' }}>Store Room Supervisor</option>
                    <option value="Engineering Supervisor" {{ old('role') === 'Engineering Supervisor' ? 'selected' : '' }}>Engineering Supervisor</option>
                    <option value="Production Supervisor" {{ old('role') === 'Production Supervisor' ? 'selected' : '' }}>Production Supervisor</option>
                    <option value="HR Supervisor" {{ old('role') === 'HR Supervisor' ? 'selected' : '' }}>HR Supervisor</option>
                    <option value="Finance Supervisor" {{ old('role') === 'Finance Supervisor' ? 'selected' : '' }}>Finance Supervisor</option>
                    <option value="Taxation Supervisor" {{ old('role') === 'Taxation Supervisor' ? 'selected' : '' }}>Taxation Supervisor</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close-btn" data-close="edit-user-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal" id="delete-user-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Delete User</h3>
            <button type="button" class="modal-close" data-close="delete-user-modal">&times;</button>
        </div>
        <form action="{{ route('settings.users.destroy') }}" method="post">
            @csrf
            <input type="hidden" name="user_id" id="delete_user_id">
            <p>Are you sure you want to delete this user? This action cannot be undone.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close-btn" data-close="delete-user-modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete User</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
<script src="{{ asset('js/password-strength.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var alertEl = document.getElementById('settings-alert');
        if (alertEl) {
            window.setTimeout(function () {
                alertEl.style.opacity = '0';
                window.setTimeout(function () { alertEl.style.display = 'none'; }, 250);
            }, 3500);
        }

        if (document.getElementById('users-table') && typeof $ !== 'undefined' && $.fn.DataTable) {
            $('#users-table').DataTable({ order: [[2, 'asc']], pageLength: 10 });
        }

        function openModal(id) {
            var m = document.getElementById(id);
            if (m) m.classList.add('show');
        }

        function closeModal(id) {
            var m = document.getElementById(id);
            if (m) m.classList.remove('show');
        }

        document.querySelectorAll('[data-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.getAttribute('data-close'));
            });
        });

        var addBtn = document.getElementById('add-user-btn');
        if (addBtn) {
            addBtn.addEventListener('click', function () { openModal('add-user-modal'); });
        }

        window.editUser = function (id, username, name, email, contact_number, address, role) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username || '';
            document.getElementById('edit_name').value = name || '';
            document.getElementById('edit_email').value = email || '';
            document.getElementById('edit_contact_number').value = contact_number || '';
            document.getElementById('edit_address').value = address || '';
            document.getElementById('edit_role').value = role || 'Store Room Assistant';
            openModal('edit-user-modal');
        };

        window.deleteUser = function (id) {
            document.getElementById('delete_user_id').value = id;
            openModal('delete-user-modal');
        };

        if (typeof initPasswordStrength === 'function') {
            initPasswordStrength('#new_password', 'add-user');
        }

        var addPass = document.getElementById('new_password');
        var addConf = document.getElementById('new_password_confirmation');
        var addFeedback = document.getElementById('add-user-password-feedback');
        if (addPass && addConf && addFeedback) {
            function checkAddPass() {
                if (!addPass.value && !addConf.value) {
                    addFeedback.textContent = '';
                    addFeedback.className = 'password-feedback';
                    return;
                }
                if (addPass.value === addConf.value) {
                    addFeedback.textContent = 'Passwords match';
                    addFeedback.className = 'password-feedback match';
                } else {
                    addFeedback.textContent = 'Passwords do not match';
                    addFeedback.className = 'password-feedback mismatch';
                }
            }
            addPass.addEventListener('input', checkAddPass);
            addConf.addEventListener('input', checkAddPass);
        }
    });
</script>
</body>
</html>

