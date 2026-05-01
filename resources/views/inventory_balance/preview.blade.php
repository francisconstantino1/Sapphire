<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory Balance Preview — Store Room</title>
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
                <h2>Preview Inventory Balance Import</h2>
                <p id="inv-balance-summary-text" style="display: none;">
                    Review the detected rows below. When you confirm, stock will be synced into your inventory tables.
                    <br>
                    Total detected rows: <strong>{{ $totalRows }}</strong>
                </p>
            </div>
            <div class="inv-card-body">
                @if($totalRows === 0)
                    <p>No valid rows were detected in the file. Please go back and check the Excel format.</p>
                @else
                    <form action="{{ route('inventory_balance.process') }}" method="post" id="inventory-balance-confirm-form" style="margin-bottom: 16px;">
                        @csrf
                        <input type="hidden" name="file_path" value="{{ $filePath }}">
                        <button type="button" class="inv-btn" id="inventory-balance-confirm-btn">
                            <i class="fas fa-check-circle"></i> Confirm Import
                        </button>
                        <button type="button" class="inv-btn" id="inventory-balance-back-btn" style="margin-left: 8px;">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                    </form>

                    <div class="table-responsive">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Inventory ID</th>
                                    <th>Description</th>
                                    <th>Warehouse</th>
                                    <th>Location</th>
                                    <th>Unit Cost</th>
                                    <th>On Hand</th>
                                    <th>Expired</th>
                                    <th>Available</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr>
                                        <td>{{ $row['inventory_id'] ?? '' }}</td>
                                        <td>{{ $row['description'] ?? '' }}</td>
                                        <td>{{ $row['warehouse'] ?? '' }}</td>
                                        <td>{{ $row['location'] ?? '' }}</td>
                                        <td>{{ $row['unit_cost'] ?? '' }}</td>
                                        <td>{{ $row['on_hand'] ?? '' }}</td>
                                        <td>{{ $row['expired'] ?? '' }}</td>
                                        <td>{{ $row['available'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </main>
        </div>
    </div>
</div>

<div class="inv-modal" id="inventory-balance-confirm-modal">
    <div class="inv-modal-content">
        <div class="inv-modal-header">
            <img src="{{ asset('images/franklin-baker-form-logo.png') }}" alt="Franklin Baker" class="inv-modal-logo">
            <h3>Confirm Inventory Balance Import</h3>
            <p style="color:#374151; margin-top:8px;">
                This will sync stock balances into your inventory tables based on the Excel file.
            </p>
        </div>
        <div class="inv-modal-buttons">
            <button type="button" class="inv-btn" id="inventory-balance-confirm-modal-btn" style="background: var(--inv-primary);">Confirm Import</button>
            <button type="button" class="inv-btn inv-btn-exit" data-close="inventory-balance-confirm-modal">Cancel</button>
        </div>
    </div>
</div>

<div class="inv-modal" id="inventory-balance-leave-modal">
    <div class="inv-modal-content">
        <div class="inv-modal-header">
            <img src="{{ asset('images/franklin-baker-form-logo.png') }}" alt="Franklin Baker" class="inv-modal-logo">
            <h3>Leave Preview?</h3>
            <p style="color:#374151; margin-top:8px;">All the progress will be gone if you go back to the upload screen.</p>
        </div>
        <div class="inv-modal-buttons">
            <button type="button" class="inv-btn" id="inventory-balance-leave-confirm-btn" style="background: var(--inv-danger);">Leave Preview</button>
            <button type="button" class="inv-btn inv-btn-exit" data-close="inventory-balance-leave-modal">Stay</button>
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

        var summary = document.getElementById('inv-balance-summary-text');
        var confirmBtn = document.getElementById('inventory-balance-confirm-btn');
        var backBtn = document.getElementById('inventory-balance-back-btn');
        var form = document.getElementById('inventory-balance-confirm-form');
        var confirmModalBtn = document.getElementById('inventory-balance-confirm-modal-btn');
        var leaveConfirmBtn = document.getElementById('inventory-balance-leave-confirm-btn');

        confirmBtn?.addEventListener('click', function () { openModal('inventory-balance-confirm-modal'); });
        confirmModalBtn?.addEventListener('click', function () {
            closeModal('inventory-balance-confirm-modal');
            if (summary) summary.style.display = 'block';
            form.submit();
        });

        backBtn?.addEventListener('click', function () { openModal('inventory-balance-leave-modal'); });
        leaveConfirmBtn?.addEventListener('click', function () { window.location.href = '{{ route('inventory_balance.index') }}'; });
    });
</script>
</body>
</html>

