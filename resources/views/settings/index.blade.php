<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings — Store Room</title>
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
                    <h1 class="dash-top-bar-heading">Settings</h1>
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

            <div class="settings-content">
                <div class="settings-pane active" id="profile-settings">
                    <h3 style="margin: 0 0 8px;">Profile Settings</h3>
                    <p style="color: #6b7280; margin-bottom: 20px;">Update your information and password.</p>

                    <form action="{{ route('settings.profile.update') }}" method="post" id="profile-form" enctype="multipart/form-data">
                        @csrf
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label>Profile Picture</label>
                                    <div class="profile-picture-preview" style="width: 100px; height: 100px; border-radius: 50%; overflow: hidden; background: var(--inv-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 36px; font-weight: 600; margin-bottom: 10px;">
                                        @if(auth()->user()->profile_picture)
                                            <img src="{{ asset('storage/' . auth()->user()->profile_picture) }}" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                                        @else
                                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                        @endif
                                    </div>
                                    <input type="file" name="profile_picture" id="profile_picture" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                                    <small style="color: #6b7280; font-size: 12px;">Max 2MB. JPG, PNG, GIF, WebP.</small>
                                    @error('profile_picture') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="name">Full Name</label>
                                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name', auth()->user()->name) }}" required>
                                    @error('name') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', auth()->user()->email) }}" required>
                                    @error('email') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="contact_number">Contact Number</label>
                                    <input type="text" id="contact_number" name="contact_number" class="form-control" value="{{ old('contact_number', auth()->user()->contact_number) }}">
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="address">Address</label>
                                    <input type="text" id="address" name="address" class="form-control" value="{{ old('address', auth()->user()->address) }}">
                                </div>
                            </div>
                        </div>

                        <h4 style="margin: 24px 0 12px;">Change Password</h4>
                        <p style="color: #6b7280; font-size: 14px; margin-bottom: 16px;">Leave blank to keep your current password.</p>
                        <div class="form-group" style="max-width: 28rem;">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password">
                            @error('current_password') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group" style="max-width: 28rem;">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password">
                            @error('new_password') <span class="password-feedback mismatch">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group" style="max-width: 28rem;">
                            <label for="new_password_confirmation">Confirm New Password</label>
                            <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" autocomplete="new-password">
                            <div class="password-feedback" id="profile-password-feedback" role="status" aria-live="polite"></div>
                            @include('partials.password-strength-hints', ['prefix' => 'profile'])
                        </div>

                        <div style="margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <button type="button" class="btn btn-outline" id="reset-profile-picture-btn">
                                <i class="fas fa-undo"></i> Reset Profile Picture
                            </button>
                        </div>
                    </form>
                </div>
            </div>
                </main>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script src="{{ asset('js/password-strength.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Navbar dropdown removed.

            // Store Room: update pending request badge without refresh
            if (@json($isStoreRoom ?? false) && !window.__invPendingRequestNotifierInstalled) {
                var pollUrl = '{{ route('requests.pending-data') }}';
                var requestsUrl = '{{ route('requests.index') }}';
                var lastPendingCount = 0;

                function showNewRequestToast() {
                    var toast = document.getElementById('settings-new-request-toast');
                    if (!toast) {
                        toast = document.createElement('div');
                        toast.id = 'settings-new-request-toast';
                        toast.className = 'inv-alert success';
                        toast.style.cssText = 'position:fixed;top:90px;left:50%;transform:translateX(-50%);z-index:1100;min-width:280px;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
                        toast.innerHTML = '<i class="fas fa-info-circle"></i> New item request received!';
                        document.body.appendChild(toast);
                    }
                    toast.style.display = 'block';
                    toast.style.opacity = '1';
                    clearTimeout(window._settingsToastTimeout);
                    window._settingsToastTimeout = setTimeout(function() {
                        toast.style.transition = 'opacity 0.3s';
                        toast.style.opacity = '0';
                        setTimeout(function() { toast.style.display = 'none'; }, 300);
                    }, 4000);
                }

                function ensureTriggerBadgesWrap() {
                    return null;
                }

                function setPendingBadgeCount(count) {
                    return;
                }

                function poll() {
                    fetch(pollUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (res) { return res.json(); })
                        .then(function (data) { 
                            var count = parseInt(data.count || 0, 10) || 0;
                            if (count > lastPendingCount) {
                                showNewRequestToast();
                            }
                            lastPendingCount = count;
                        })
                        .catch(function () {});
                }

                poll();
                setInterval(poll, 8000);
                window.__invPendingRequestNotifierInstalled = true;
            }

            document.querySelectorAll('.modal-close, .modal-close-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var id = this.getAttribute('data-close');
                    if (id) {
                        var el = document.getElementById(id);
                        if (el) el.classList.remove('show');
                    }
                });
            });
            document.querySelectorAll('.modal').forEach(function(modal) {
                modal.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('show'); });
            });

            var resetProfilePicBtn = document.getElementById('reset-profile-picture-btn');
            if (resetProfilePicBtn) {
                resetProfilePicBtn.addEventListener('click', function() {
                    var form = document.getElementById('profile-form');
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'reset_profile_picture';
                    input.value = '1';
                    form.appendChild(input);
                    form.submit();
                });
            }

            if (typeof initPasswordStrength === 'function') {
                initPasswordStrength('#new_password', 'profile');
            }

            var profileNew = document.getElementById('new_password');
            var profileConf = document.getElementById('new_password_confirmation');
            var profileFeedback = document.getElementById('profile-password-feedback');
            if (profileNew && profileConf && profileFeedback) {
                function checkProfile() {
                    var n = profileNew.value;
                    var c = profileConf.value;
                    if (!n && !c) {
                        profileFeedback.textContent = '';
                        profileFeedback.className = 'password-feedback';
                        return;
                    }
                    if (n && !c) {
                        profileFeedback.textContent = 'Enter the same new password again in Confirm new password.';
                        profileFeedback.className = 'password-feedback';
                        return;
                    }
                    if (!n && c) {
                        profileFeedback.textContent = 'Enter your new password above first.';
                        profileFeedback.className = 'password-feedback';
                        return;
                    }
                    if (n === c) {
                        profileFeedback.textContent = 'New password and confirmation match.';
                        profileFeedback.className = 'password-feedback match';
                    } else {
                        profileFeedback.textContent = 'New password and confirmation do not match.';
                        profileFeedback.className = 'password-feedback mismatch';
                    }
                }
                profileNew.addEventListener('input', checkProfile);
                profileConf.addEventListener('input', checkProfile);
            }

            var alertEl = document.getElementById('settings-alert');
            if (alertEl) setTimeout(function() { alertEl.style.opacity = '0'; setTimeout(function() { alertEl.style.display = 'none'; }, 300); }, 4000);

        });
    </script>
</body>
</html>
