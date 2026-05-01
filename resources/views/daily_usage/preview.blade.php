<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Usage Preview — Store Room</title>
    <link rel="icon" type="image/png" href="{{ asset('images/franklin-baker-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<div class="inv-shell">
    @include('partials.sidebar')
    <div class="inv-shell-main">
        <div class="inv-page-wrap">
            <header class="inv-top-bar">
        <img src="{{ asset('images/franklin-baker-logo.png') }}" alt="Franklin Baker" class="inv-logo">
        <div class="inv-top-bar-title">
            <h1 class="inv-top-bar-heading">Store Room Department</h1>
            <p class="inv-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
        </div>
        @include('partials.topbar-profile')
            </header>

    <main class="inv-content">
        <div class="inv-card">
            <div class="inv-card-header">
                <h2>Preview Daily Usage Import</h2>
                <p id="daily-usage-summary-text" style="display:none;">
                    Parsed rows: <strong>{{ $counts['parsed_rows'] ?? 0 }}</strong> (showing first {{ count($rows) }}),
                    Skipped: <strong>{{ $counts['skipped_rows'] ?? 0 }}</strong>
                </p>
            </div>
            <div class="inv-card-body">
                <form action="{{ route('daily_usage.process') }}" method="post" id="daily-usage-confirm-form" style="margin-bottom: 16px;">
                    @csrf
                    <input type="hidden" name="file_path" value="{{ $filePath }}">
                    <button type="button" class="inv-btn" id="daily-usage-confirm-btn">
                        <i class="fas fa-check-circle"></i> Confirm Import
                    </button>
                    <button type="button" class="inv-btn" id="daily-usage-back-btn" style="margin-left: 8px;">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                </form>

                <div class="table-responsive">
                    <table class="inv-table">
                        <thead>
                        <tr>
                            <th>Inventory ID</th>
                            <th>Description</th>
                            <th>Quantity</th>
                            <th>Usage Date</th>
                            <th>Warehouse</th>
                            <th>Location</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td>{{ $row['inventory_id'] ?? '' }}</td>
                                <td>{{ $row['description'] ?? '' }}</td>
                                <td>{{ $row['quantity'] ?? '' }}</td>
                                <td>{{ $row['usage_date'] ?? '' }}</td>
                                <td>{{ $row['warehouse'] ?? '' }}</td>
                                <td>{{ $row['location'] ?? '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center;">No rows detected.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="inv-modal" id="daily-usage-confirm-modal">
        <div class="inv-modal-content">
            <div class="inv-modal-header">
                <img src="{{ asset('images/franklin-baker-form-logo.png') }}" alt="Franklin Baker" class="inv-modal-logo">
                <h3>Confirm Daily Usage Import</h3>
                <p style="color:#374151; margin-top:8px;">
                    This will import usage lines and update PR Recommendations logic to use average daily usage.
                </p>
            </div>
            <div class="inv-modal-buttons">
                <button type="button" class="inv-btn" id="daily-usage-confirm-modal-btn" style="background: var(--inv-primary);">Confirm Import</button>
                <button type="button" class="inv-btn inv-btn-exit" data-close="daily-usage-confirm-modal">Cancel</button>
            </div>
        </div>
    </div>

    <div class="inv-modal" id="daily-usage-leave-modal">
        <div class="inv-modal-content">
            <div class="inv-modal-header">
                <img src="{{ asset('images/franklin-baker-form-logo.png') }}" alt="Franklin Baker" class="inv-modal-logo">
                <h3>Leave Preview?</h3>
                <p style="color:#374151; margin-top:8px;">All the progress will be gone if you go back to the upload screen.</p>
            </div>
            <div class="inv-modal-buttons">
                <button type="button" class="inv-btn" id="daily-usage-leave-confirm-btn" style="background: var(--inv-danger);">Leave Preview</button>
                <button type="button" class="inv-btn inv-btn-exit" data-close="daily-usage-leave-modal">Stay</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Navbar dropdown removed.

        function openModal(id) { document.getElementById(id)?.classList.add('active'); }
        function closeModal(id) { document.getElementById(id)?.classList.remove('active'); }
        document.body.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-close]');
            if (!btn) return;
            var target = btn.getAttribute('data-close');
            if (target) closeModal(target);
        });

        var summary = document.getElementById('daily-usage-summary-text');
        var confirmBtn = document.getElementById('daily-usage-confirm-btn');
        var backBtn = document.getElementById('daily-usage-back-btn');
        var form = document.getElementById('daily-usage-confirm-form');
        var confirmModalBtn = document.getElementById('daily-usage-confirm-modal-btn');
        var leaveConfirmBtn = document.getElementById('daily-usage-leave-confirm-btn');

        confirmBtn?.addEventListener('click', function () { openModal('daily-usage-confirm-modal'); });
        confirmModalBtn?.addEventListener('click', function () {
            closeModal('daily-usage-confirm-modal');
            if (summary) summary.style.display = 'block';
            form.submit();
        });
        backBtn?.addEventListener('click', function () { openModal('daily-usage-leave-modal'); });
        leaveConfirmBtn?.addEventListener('click', function () { window.location.href = '{{ route('daily_usage.index') }}'; });
    });
</script>
</div>
    </div>
</div>
</body>
</html>

