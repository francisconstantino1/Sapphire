<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory Balance Import — Store Room</title>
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
        @if(session('message'))
            <div class="inv-alert {{ session('messageType', 'success') === 'danger' ? 'danger' : 'success' }}">
                <i class="fas fa-info-circle"></i>
                {{ session('message') }}
            </div>
        @endif

        @if(session('inventoryBalanceSummary'))
            @php($summary = session('inventoryBalanceSummary'))
            <div class="inv-card" style="margin-bottom: 20px;">
                <div class="inv-card-header">
                    <h2>Last Inventory Balance Import</h2>
                </div>
                <div class="inv-card-body">
                    <p>Total rows: <strong>{{ $summary['total_rows'] ?? 0 }}</strong></p>
                    <p>Updated rows: <strong>{{ $summary['updated_rows'] ?? 0 }}</strong></p>
                    <p>Skipped rows: <strong>{{ $summary['skipped_rows'] ?? 0 }}</strong></p>
                </div>
            </div>
        @endif

        <div class="inv-card">
            <div class="inv-card-header">
                <h2>Inventory Balance Import</h2>
                <p>Upload an Excel file to sync stock quantities from the main system into this inventory.</p>
            </div>
            <div class="inv-card-body">
                <form action="{{ route('inventory_balance.preview') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div id="inv-balance-dropzone" class="inv-card" style="border: 1px dashed rgba(0,0,0,0.25); background: #f8fafc;">
                        <div class="inv-card-body" style="display:flex; align-items:center; justify-content:center; min-height: 240px; text-align:center;">
                            <div>
                                <svg style="width: 32px; height: 32px; margin: 0 auto 12px; display:block;" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v9m-5 0H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2M8 9l4-5 4 5m1 8h.01"/>
                                </svg>
                                <p style="margin: 0 0 6px; color:#374151;">Click the button below to upload</p>
                                <p style="margin: 0 0 14px; font-size: 12px; color:#6b7280;">Max. File Size: <strong>20MB</strong></p>

                                <button type="button" class="inv-btn" id="inv-balance-browse-btn">
                                    <i class="fas fa-folder-open"></i> Browse file
                                </button>

                                <div id="inv-balance-file-name" style="margin-top: 12px; font-size: 13px; color:#111827; display:none;"></div>
                                @error('file')
                                    <div class="inv-form-error" style="margin-top: 12px;">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <input id="inv-balance-file-input" type="file" name="file" accept=".xlsx,.xls,.xlsm" required style="display:none;">

                    <div style="margin-top: 16px;">
                        <button type="submit" class="inv-btn">
                            <i class="fas fa-upload"></i> Preview Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
            </main>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Navbar dropdown removed.

        var browseBtn = document.getElementById('inv-balance-browse-btn');
        var fileInput = document.getElementById('inv-balance-file-input');
        var fileNameEl = document.getElementById('inv-balance-file-name');
        var dropzone = document.getElementById('inv-balance-dropzone');

        function setSelectedFileName() {
            if (!fileInput || !fileNameEl) return;
            var file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
            if (!file) {
                fileNameEl.style.display = 'none';
                fileNameEl.textContent = '';
                return;
            }
            fileNameEl.style.display = 'block';
            fileNameEl.textContent = 'Selected file: ' + file.name;
        }

        if (browseBtn && fileInput) {
            browseBtn.addEventListener('click', function () {
                fileInput.click();
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', setSelectedFileName);
        }

        // Optional: allow drag & drop
        if (dropzone && fileInput) {
            dropzone.addEventListener('dragover', function (e) {
                e.preventDefault();
                dropzone.style.background = '#eef2ff';
            });
            dropzone.addEventListener('dragleave', function () {
                dropzone.style.background = '#f8fafc';
            });
            dropzone.addEventListener('drop', function (e) {
                e.preventDefault();
                dropzone.style.background = '#f8fafc';
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    fileInput.files = e.dataTransfer.files;
                    setSelectedFileName();
                }
            });
        }
    });
</script>
</body>
</html>

