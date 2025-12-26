@extends('layouts.app')

@section('content')
<style>
    .category-card {
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid #e0e0e0;
    }
    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        border-color: #007bff;
    }
    .category-card.selected {
        border-color: #007bff;
        background-color: #f0f8ff;
    }
    .sheet-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
    .config-badge {
        position: absolute;
        top: 10px;
        right: 10px;
    }
    .data-table th {
        background-color: #343a40;
        color: white;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
    }
    .data-table td {
        vertical-align: middle;
    }
    .category-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-weight: bold;
    }
    .action-buttons {
        position: sticky;
        top: 0;
        background: white;
        z-index: 100;
        padding: 1rem 0;
        border-bottom: 3px solid #007bff;
        margin-bottom: 2rem;
    }
    /* Professional Button Styles for Detail View */
    .btn-edit-pro {
        background-color: #D9825B;
        border-color: #D9825B;
        color: white;
    }
    .btn-edit-pro:hover {
        background-color: #C47048;
        border-color: #C47048;
        color: white;
    }
    .btn-delete-pro {
        background-color: #F87171;
        border-color: #F87171;
        color: white;
    }
    .btn-delete-pro:hover {
        background-color: #EF4444;
        border-color: #EF4444;
        color: white;
    }
    .btn-view-pro {
        background-color: #276FBF;
        border-color: #276FBF;
        color: white;
    }
    .btn-view-pro:hover {
        background-color: #1E5A9C;
        border-color: #1E5A9C;
        color: white;
    }
    .btn-save-pro {
        background-color: #D9825B;
        border-color: #D9825B;
        color: white;
    }
    .btn-save-pro:hover {
        background-color: #C47048;
        border-color: #C47048;
        color: white;
    }
    .btn-cancel-pro {
        background-color: #5A6F89;
        border-color: #5A6F89;
        color: white;
    }
    .btn-cancel-pro:hover {
        background-color: #4A5C73;
        border-color: #4A5C73;
        color: white;
    }
    .btn-close-pro {
        background-color: #5A6F89;
        border-color: #5A6F89;
        color: white;
    }
    .btn-close-pro:hover {
        background-color: #4A5C73;
        border-color: #4A5C73;
        color: white;
    }
    /* Modal Header Styles */
    .modal-header-edit {
        background-color: #D9825B;
        color: white;
    }
    .modal-header-delete {
        background-color: #F87171;
        color: white;
    }
    /* Toast Notification Styles */
    .toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
    }
    .toast-success {
        background-color: #10B981;
        color: white;
    }
    .toast-error {
        background-color: #EF4444;
        color: white;
    }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="display-5 fw-bold text-primary">
                <i class="bi bi-box-seam"></i> Barang Habis Pakai Persediaan
            </h1>
            <p class="text-muted"></p>
        </div>
    </div>

    <!-- Action Buttons (Sticky) -->
    <div class="action-buttons">
        <div class="row">
            <div class="col-md-6">
                <button id="load-data-btn" class="btn btn-primary btn-lg shadow-sm me-2">
                    <i class="bi bi-cloud-download"></i> Tampilkan Data Terpilih
                </button>
                <button id="select-all-btn" class="btn btn-success me-2 shadow-sm" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border: none; font-weight: 600;">
                    <i class="bi bi-check-all"></i> Pilih Semua
                </button>
                <button id="clear-all-btn" class="btn btn-danger shadow-sm" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); border: none; font-weight: 600;">
                    <i class="bi bi-x-circle"></i> Hapus Pilihan
                </button>
            </div>
            <div class="col-md-6 text-end">
                <a href="/report" class="btn btn-warning me-2 shadow-sm" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border: none; color: white; font-weight: bold;">
                    <i class="bi bi-file-earmark-text"></i> Laporan
                </a>
                <a href="/keluar" class="btn btn-danger me-2 shadow-sm" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border: none; color: white; font-weight: bold;">
                    <i class="bi bi-box-arrow-right"></i> Barang Keluar
                </a>
                <a href="/masuk" class="btn btn-success shadow-sm" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border: none; color: white; font-weight: bold;">
                    <i class="bi bi-box-arrow-in-down"></i> Barang Masuk
                </a>
            </div>
        </div>
    </div>

    <!-- Category Selection Cards -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <i class="bi bi-folder2-open"></i> Pilih Kategori File (Klik untuk memilih)
            </h5>
        </div>
        <div class="card-body p-4">
            <p class="text-muted mb-4">
                <i class="bi bi-info-circle-fill text-info"></i> 
                Setiap kategori berisi beberapa sheet. Pilih kategori untuk melihat semua data sheet di dalamnya.
            </p>
            <div class="row g-3">
                @foreach($spreadsheetConfig as $category => $config)
                <div class="col-md-4 col-lg-3">
                    <div class="category-card card h-100 position-relative" data-category="{{ $category }}">
                        <!-- Config Badge -->
                        <span class="config-badge">
                            @if($config['sheet_id'])
                                <span class="badge bg-success">✓ Ready</span>
                            @else
                                <span class="badge bg-danger">✗ Not Set</span>
                            @endif
                        </span>
                        
                        <div class="card-body">
                            <!-- Checkbox -->
                            <div class="form-check mb-3">
                                <input class="form-check-input category-checkbox" 
                                       type="checkbox" 
                                       value="{{ $category }}" 
                                       id="check-{{ $category }}">
                                <label class="form-check-label fw-bold fs-6" for="check-{{ $category }}">
                                    {{ strtoupper(str_replace('_', ' ', $category)) }}
                                </label>
                            </div>
                            
                            <!-- Sheets Info -->
                            <div class="mt-2">
                                <small class="text-muted d-block mb-2">
                                    <strong>{{ count($config['sheets']) }} Sheets:</strong>
                                </small>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($config['sheets'] as $sheet)
                                    <span class="sheet-badge badge bg-light text-dark border">
                                        {{ $sheet }}
                                    </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loading" class="alert alert-primary shadow-sm" style="display: none;">
        <div class="d-flex align-items-center">
            <div class="spinner-border spinner-border-sm me-3" role="status"></div>
            <div>
                <strong>Memuat data dari Google Spreadsheet...</strong>
                <div class="progress mt-2" style="height: 8px; width: 300px;">
                    <div id="loading-progress" class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                         style="width: 0%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <div id="error-container"></div>
    <div id="success-container"></div>
    
    <!-- Toast Notification Container -->
    <div class="toast-container" id="toast-container"></div>

    <!-- Data Table (Summary) -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-table"></i> Data dari Google Spreadsheet
            </h5>
            <span id="total-sheets-badge" class="badge bg-light text-dark fs-6" style="display: none;">
                <i class="bi bi-file-earmark-text"></i> 
                <span id="total-sheets-count">0</span> Sheets
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover data-table mb-0" id="stok-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 20%;">Kategori File</th>
                            <th style="width: 25%;">Nama Sheet</th>
                            <th style="width: 15%;">Stok</th>
                            <th style="width: 20%;">Update Terakhir</th>
                            <th style="width: 15%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="stok-tbody">
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-inbox" style="font-size: 4rem; opacity: 0.3;"></i>
                                    <p class="mt-3 mb-2 fs-5">Belum Ada Data</p>
                                    <p class="text-muted">
                                        Pilih kategori di atas dan klik <strong>"Tampilkan Data Terpilih"</strong>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Full Spreadsheet View -->
    <div id="spreadsheet-view-container" style="display: none;"></div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header-edit">
                    <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square"></i> Edit Transaksi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editForm">
                        <input type="hidden" id="edit-row-index" name="row_index">
                        <input type="hidden" id="edit-category" name="category">
                        <input type="hidden" id="edit-sheet-name" name="sheet_name">
                        
                        <div class="mb-3">
                            <label for="edit-tanggal" class="form-label fw-bold">Tanggal</label>
                            <input type="date" class="form-control" id="edit-tanggal" name="tanggal" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit-name" class="form-label fw-bold">Nama Pengambil</label>
                            <input type="text" class="form-control" id="edit-name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit-volume" class="form-label fw-bold">Volume</label>
                            <input type="number" class="form-control" id="edit-volume" name="volume" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit-direktorat" class="form-label fw-bold">Direktorat</label>
                            <input type="text" class="form-control" id="edit-direktorat" name="direktorat" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit-subdit" class="form-label fw-bold">Subdit</label>
                            <input type="text" class="form-control" id="edit-subdit" name="subdit" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel-pro" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-save-pro" id="saveEditBtn" onclick="saveEdit()">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header-delete">
                    <h5 class="modal-title" id="deleteModalLabel"><i class="bi bi-trash"></i> Hapus Transaksi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="delete-row-index">
                    <input type="hidden" id="delete-category">
                    <input type="hidden" id="delete-sheet-name">
                    <p class="fs-5">Apakah Anda yakin ingin menghapus baris ini?</p>
                    <p class="text-muted">Data yang dihapus tidak dapat dikembalikan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel-pro" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-delete-pro" id="confirmDeleteBtn" onclick="confirmDelete()">
                        <i class="bi bi-trash"></i> Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
// Make cards clickable
document.querySelectorAll('.category-card').forEach(card => {
    card.addEventListener('click', function(e) {
        if (e.target.type !== 'checkbox') {
            const checkbox = this.querySelector('.category-checkbox');
            checkbox.checked = !checkbox.checked;
            this.classList.toggle('selected', checkbox.checked);
        } else {
            this.classList.toggle('selected', e.target.checked);
        }
    });
});

// Select All / Clear All
document.getElementById('select-all-btn').addEventListener('click', function() {
    document.querySelectorAll('.category-checkbox').forEach(cb => {
        cb.checked = true;
        cb.closest('.category-card').classList.add('selected');
    });
});

document.getElementById('clear-all-btn').addEventListener('click', function() {
    document.querySelectorAll('.category-checkbox').forEach(cb => {
        cb.checked = false;
        cb.closest('.category-card').classList.remove('selected');
    });
});

// Load Data
document.getElementById('load-data-btn').addEventListener('click', function() {
    const checkboxes = document.querySelectorAll('.category-checkbox:checked');
    const categories = Array.from(checkboxes).map(cb => cb.value);
    
    if (categories.length === 0) {
        alert('⚠️ Pilih minimal satu kategori!');
        return;
    }
    
    // Show loading
    const loadingDiv = document.getElementById('loading');
    const loadingProgress = document.getElementById('loading-progress');
    loadingDiv.style.display = 'block';
    loadingProgress.style.width = '20%';
    
    // Scroll to table
    document.getElementById('stok-table').scrollIntoView({ behavior: 'smooth', block: 'start' });
    
    // Clear previous
    document.getElementById('stok-tbody').innerHTML = `
        <tr>
            <td colspan="6" class="text-center py-5">
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <p class="text-muted">Memuat data dari <strong>${categories.length}</strong> kategori...</p>
            </td>
        </tr>
    `;
    
    document.getElementById('error-container').innerHTML = '';
    document.getElementById('success-container').innerHTML = '';
    document.getElementById('total-sheets-badge').style.display = 'none';
    
    loadingProgress.style.width = '50%';
    
    // Fetch data
    fetch('/fetch-google-sheets', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ categories: categories })
    })
    .then(response => response.json())
    .then(result => {
        loadingDiv.style.display = 'none';
        loadingProgress.style.width = '100%';
        
        // Show errors
        if (result.errors && result.errors.length > 0) {
            let errorsHtml = '<div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">';
            errorsHtml += '<h6 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> Peringatan</h6>';
            errorsHtml += '<ul class="mb-0">';
            result.errors.forEach(err => {
                errorsHtml += `<li>${err}</li>`;
            });
            errorsHtml += '</ul><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            document.getElementById('error-container').innerHTML = errorsHtml;
        }
        
        // Show success
        if (result.success) {
            const successHtml = `
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <h6 class="alert-heading"><i class="bi bi-check-circle"></i> Berhasil!</h6>
                    <p class="mb-0">Data dari <strong>${result.total_sheets} sheets</strong> berhasil dimuat.</p>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            document.getElementById('success-container').innerHTML = successHtml;
            
            document.getElementById('total-sheets-count').textContent = result.total_sheets;
            document.getElementById('total-sheets-badge').style.display = 'inline-block';
        }
        
        // Display data
        if (result.success && Object.keys(result.data).length > 0) {
            let html = '';
            let no = 1;
            let currentCategory = '';
            
            Object.values(result.data).forEach(item => {
                // Category header
                if (currentCategory !== item.parent) {
                    currentCategory = item.parent;
                    html += `
                        <tr class="category-header">
                            <td colspan="6" class="py-2">
                                <i class="bi bi-folder-fill"></i> <strong>${currentCategory}</strong>
                            </td>
                        </tr>
                    `;
                }
                
                html += `
                    <tr>
                        <td class="text-center">${no}</td>
                        <td><span class="text-muted small">${item.parent}</span></td>
                        <td><strong>${item.display_name}</strong></td>
                        <td class="text-center">
                            <span class="badge bg-primary fs-6 px-3">${item.quantity.toLocaleString()}</span>
                        </td>
                        <td class="text-center">
                            <small class="text-muted">${item.last_update}</small>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-view-pro view-spreadsheet-btn" 
                                    data-category="${item.category}" 
                                    data-sheet="${item.sheet_name}">
                                <i class="bi bi-eye"></i> Lihat Detail
                            </button>
                        </td>
                    </tr>
                `;
                no++;
            });
            document.getElementById('stok-tbody').innerHTML = html;
            
            // Add event listeners for view buttons
            document.querySelectorAll('.view-spreadsheet-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const category = this.getAttribute('data-category');
                    const sheetName = this.getAttribute('data-sheet');
                    loadFullSpreadsheet(category, sheetName);
                });
            });
        } else {
            document.getElementById('stok-tbody').innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-5 text-danger">
                        <i class="bi bi-exclamation-triangle" style="font-size: 3rem;"></i>
                        <p class="mt-3 mb-2 fs-5">Tidak Ada Data</p>
                        <p class="text-muted">Periksa konfigurasi Sheet ID dan pastikan spreadsheet sudah dipublish</p>
                    </td>
                </tr>
            `;
        }
    })
    .catch(error => {
        loadingDiv.style.display = 'none';
        console.error('Error:', error);
        
        document.getElementById('error-container').innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <h6 class="alert-heading"><i class="bi bi-x-octagon"></i> Error!</h6>
                <p class="mb-0">Gagal memuat data: ${error.message}</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        document.getElementById('stok-tbody').innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-5 text-danger">
                    <i class="bi bi-x-circle" style="font-size: 3rem;"></i>
                    <p class="mt-3">Gagal memuat data. Silakan coba lagi.</p>
                </td>
            </tr>
        `;
    });
});

// Load full spreadsheet view
function loadFullSpreadsheet(category, sheetName) {
    const container = document.getElementById('spreadsheet-view-container');
    container.style.display = 'block';
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-3">Memuat data spreadsheet...</p></div>';
    
    // Scroll to container
    container.scrollIntoView({ behavior: 'smooth', block: 'start' });
    
    fetch('/fetch-full-spreadsheet', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ categories: [category] })
    })
    .then(async response => {
        // Check if response is OK
        if (!response.ok) {
            const text = await response.text();
            let errorMessage = 'Gagal memuat data';
            try {
                const json = JSON.parse(text);
                errorMessage = json.error || json.message || errorMessage;
            } catch (e) {
                errorMessage = text || `HTTP ${response.status}: ${response.statusText}`;
            }
            throw new Error(errorMessage);
        }
        
        // Check content type
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            throw new Error('Response bukan JSON. Server mungkin mengembalikan HTML error page.');
        }
        
        return response.json();
    })
    .then(result => {
        if (result.success && result.data) {
            const sheetData = Object.values(result.data).find(d => d.sheet_name === sheetName);
            if (sheetData) {
                renderSpreadsheetView(sheetData);
            } else {
                container.innerHTML = '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Data tidak ditemukan untuk sheet: ' + sheetName + '</div>';
            }
        } else {
            const errorMsg = result.error || result.message || 'Gagal memuat data';
            container.innerHTML = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> ' + errorMsg + '</div>';
        }
    })
    .catch(error => {
        console.error('Error loading spreadsheet:', error);
        container.innerHTML = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> <strong>Error:</strong> ' + error.message + '<br><small>Silakan cek console browser untuk detail lebih lanjut.</small></div>';
    });
}

// Render spreadsheet view in Google Sheets format
function renderSpreadsheetView(sheetData) {
    const container = document.getElementById('spreadsheet-view-container');
    const rows = sheetData.rows || [];
    
    if (rows.length === 0) {
        container.innerHTML = '<div class="alert alert-info">Tidak ada data</div>';
        return;
    }
    
    // Soft pastel row colors (alternating)
    const rowColors = ['#EBF5FB', '#E8F6EF']; // Light blue soft, Light green natural
    
    let html = `
        <div class="card shadow-sm mb-4">
            <div class="card-header d-flex justify-content-between align-items-center" style="background-color: #276FBF; color: white;">
                <h5 class="mb-0">
                    <i class="bi bi-file-spreadsheet"></i> ${sheetData.display_name}
                </h5>
                <button class="btn btn-sm btn-close-pro" onclick="document.getElementById('spreadsheet-view-container').style.display='none'">
                    <i class="bi bi-x"></i> Tutup
                </button>
            </div>
            <div class="card-body p-2">
                <div class="table-responsive" style="max-height: 700px; overflow-y: auto; overflow-x: auto;">
                    <table class="table table-bordered table-sm mb-0" style="font-size: 0.7rem; width: 100%; min-width: 1500px; border-collapse: collapse;">
                        <thead style="background-color: #1E88E5; color: white; position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="width: 40px;">No</th>
                                <th style="width: 100px;">Tanggal</th>
                                <th style="width: 150px;">Nama Pengambil</th>
                                <th style="width: 200px;">Uraian</th>
                                <th style="width: 80px;">Masuk</th>
                                <th style="width: 80px;">Volume</th>
                                <th style="width: 150px;">Subdit</th>
                                <th style="width: 150px;">Direktorat</th>
                                <th style="width: 100px;">Saldo</th>
                                <th style="width: 100px;">Harga</th>
                                <th style="width: 100px;">Nilai</th>
                                <th style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
    `;
    
    // Get current date for comparison
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const threeDaysAgo = new Date(today);
    threeDaysAgo.setDate(threeDaysAgo.getDate() - 3);
    
    // Counter for alternating row colors (only for data rows)
    let dataRowCounter = 0;
    
    // Render all rows - preserve all data including old data
    rows.forEach((row, rowIndex) => {
        // Skip header rows (first 10 rows)
        if (rowIndex < 10) {
            html += '<tr>';
            for (let col = 0; col < 11; col++) {
                const cellValue = (row[col] !== undefined && row[col] !== null && row[col] !== '') ? String(row[col]) : '';
                html += `<td style="padding: 3px 5px; border: 1px solid #dee2e6;">${cellValue}</td>`;
            }
            html += '<td style="padding: 3px 5px; border: 1px solid #dee2e6;"></td>'; // Aksi column
            html += '</tr>';
            return;
        }
        
        // Get alternating row color for data rows
        const rowBgColor = rowColors[dataRowCounter % 2];
        dataRowCounter++;
        
        html += `<tr style="background-color: ${rowBgColor};">`;
        
        // Always render 12 columns (A-L) to match Google Sheets structure
        for (let col = 0; col < 11; col++) {
            const cellValue = (row[col] !== undefined && row[col] !== null && row[col] !== '') ? String(row[col]) : '';
            let cellClass = '';
            let cellStyle = `padding: 3px 5px; border: 1px solid #dee2e6; background-color: ${rowBgColor};`;
            
            // Determine alignment based on column structure: A=No, B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk, F=Volume, G=Subdit, H=Direktorat, I=Saldo, J=Harga, K=Nilai
            if (col === 0) { // A - No
                cellClass = 'text-center';
                cellStyle += ' width: 40px;';
            } else if (col === 1) { // B - Tanggal
                cellClass = 'text-center';
                cellStyle += ' width: 100px;';
            } else if (col === 2) { // C - Nama Pengambil
                cellClass = 'text-left';
                cellStyle += ' width: 150px;';
            } else if (col === 3) { // D - Uraian
                cellClass = 'text-left';
                cellStyle += ' width: 200px;';
            } else if (col === 4) { // E - Masuk
                cellClass = 'text-right';
                cellStyle += ' width: 80px;';
            } else if (col === 5) { // F - Volume
                cellClass = 'text-right';
                cellStyle += ' width: 80px;';
                // Check if volume is negative (correction)
                if (cellValue && parseFloat(cellValue) < 0) {
                    cellStyle += ' color: #C74C51; font-weight: bold;';
                }
            } else if (col === 6) { // G - Subdit
                cellClass = 'text-left';
                cellStyle += ' width: 150px;';
            } else if (col === 7) { // H - Direktorat
                cellClass = 'text-left';
                cellStyle += ' width: 150px;';
            } else if (col === 8) { // I - Saldo Jumlah
                cellClass = 'text-right fw-bold';
                cellStyle += ' width: 100px; background-color: #E3F2FD;'; // Soft blue for saldo column
            } else if (col === 9) { // J - Harga
                cellClass = 'text-right';
                cellStyle += ' width: 100px;';
            } else if (col === 10) { // K - Nilai
                cellClass = 'text-right';
                cellStyle += ' width: 100px;';
            } else { // Column L or beyond
                cellClass = 'text-left';
                cellStyle += ' width: 80px;';
            }
            
            // Highlight header rows
            if (rowIndex < 10 && cellValue) {
                if (cellValue.toString().includes('KEMENTERIAN') || 
                    cellValue.toString().includes('DIREKTORAT') || 
                    cellValue.toString().includes('BUKU PERSEDIAAN')) {
                    cellStyle += ' background-color: #e9ecef; font-weight: bold; text-align: center;';
                }
            }
            
            // Format numbers
            let displayValue = cellValue;
            if (cellValue && !isNaN(cellValue) && col !== 0 && col !== 1) {
                // Format numbers with thousand separators
                const num = parseFloat(cellValue);
                if (Number.isInteger(num)) {
                    displayValue = num.toLocaleString('id-ID');
                } else {
                    displayValue = num.toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 2});
                }
            }
            
            // Check if this is a correction (negative volume in column F - index 5) and add note to Saldo column (index 8)
            const volumeValue = row[5]; // Column F is Volume (index 5)
            const isCorrection = volumeValue && parseFloat(volumeValue) < 0;
            if (isCorrection && col === 8 && displayValue) {
                displayValue = displayValue + '<br><small style="color: #D9825B;"><i class="bi bi-exclamation-triangle"></i> Koreksi</small>';
            }
            
            html += `<td class="${cellClass}" style="${cellStyle}">${displayValue}</td>`;
        }
        
        // Add action column with Edit and Delete buttons (only for data rows after header)
        const rowDate = row[1]; // Column B is date (index 1)
        let actionButtons = '';
        
        // Show buttons for all data rows (after row 10) that have a date
        // rowIndex is array index (0-based), actualRowNumber is Google Sheets row (1-based)
        if (rowIndex >= 10 && rowDate) {
            try {
                const transactionDate = new Date(rowDate);
                transactionDate.setHours(0, 0, 0, 0);
                
                // Row number in Google Sheets is rowIndex + 1 (1-based)
                // Array index 0 = Google Sheets row 1
                // Array index 10 = Google Sheets row 11
                // Array index 13 = Google Sheets row 14 (first deletable data row)
                const actualRowNumber = rowIndex + 1;
                
                // Only show delete button for rows 14 and above (array index 13+)
                // This ensures we don't delete header rows (1-13)
                const canDelete = actualRowNumber >= 14;
                
                // Show Edit button only for recent rows (within 3 days)
                let editButton = '';
                if (transactionDate >= threeDaysAgo && transactionDate <= today) {
                    editButton = `
                        <button class="btn btn-sm btn-edit-pro me-1" onclick="editTransaction(${actualRowNumber}, '${sheetData.category}', '${sheetData.sheet_name}', ${JSON.stringify(row).replace(/"/g, '&quot;')})" title="Edit transaksi">
                            <i class="bi bi-pencil"></i>
                        </button>`;
                }
                
                // Show Delete button only for rows 14 and above
                let deleteButton = '';
                if (canDelete) {
                    deleteButton = `
                        <button class="btn btn-sm btn-delete-pro" onclick="deleteTransaction(${actualRowNumber}, '${sheetData.category}', '${sheetData.sheet_name}')" title="Hapus transaksi" data-row-index="${actualRowNumber}">
                            <i class="bi bi-trash"></i>
                        </button>`;
                }
                
                actionButtons = editButton + deleteButton;
            } catch (e) {
                // Invalid date, skip buttons
            }
        }
        
        html += `<td class="text-center" style="padding: 3px 5px; border: 1px solid #dee2e6; width: 120px; background-color: ${rowBgColor};" data-row-index="${rowIndex + 1}">${actionButtons}</td>`;
        html += '</tr>';
    });
    
    html += `
                    </table>
                </div>
                <div class="mt-3 alert" style="background-color: #E3F2FD; border-color: #90CAF9; color: #1565C0;">
                    <i class="bi bi-info-circle"></i> <strong>Catatan:</strong> Data ditampilkan lengkap dari Google Sheets. Data lama tetap ada dan data baru akan terus ditambahkan di bawah.
                </div>
            </div>
        </div>
    `;
    
    container.innerHTML = html;
    container.style.display = 'block';
}

// Edit transaction function
function editTransaction(rowIndex, category, sheetName, rowData) {
    // Parse row data if it's a string
    if (typeof rowData === 'string') {
        try {
            rowData = JSON.parse(rowData.replace(/&quot;/g, '"'));
        } catch (e) {
            console.error('Failed to parse row data:', e);
            rowData = [];
        }
    }
    
    // Set form values
    document.getElementById('edit-row-index').value = rowIndex;
    document.getElementById('edit-category').value = category;
    document.getElementById('edit-sheet-name').value = sheetName;
    
    // Parse date (Column B - index 1)
    let dateValue = rowData[1] || '';
    if (dateValue) {
        try {
            const parsedDate = new Date(dateValue);
            if (!isNaN(parsedDate.getTime())) {
                dateValue = parsedDate.toISOString().split('T')[0];
            }
        } catch (e) {
            console.error('Failed to parse date:', e);
        }
    }
    document.getElementById('edit-tanggal').value = dateValue;
    
    // Name (Column C - index 2)
    document.getElementById('edit-name').value = rowData[2] || '';
    
    // Volume (Column F - index 5)
    document.getElementById('edit-volume').value = rowData[5] || 0;
    
    // Subdit (Column G - index 6)
    document.getElementById('edit-subdit').value = rowData[6] || '';
    
    // Direktorat (Column H - index 7)
    document.getElementById('edit-direktorat').value = rowData[7] || '';
    
    // Show modal
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));
    editModal.show();
}

// Delete transaction function
function deleteTransaction(rowIndex, category, sheetName) {
    document.getElementById('delete-row-index').value = rowIndex;
    document.getElementById('delete-category').value = category;
    document.getElementById('delete-sheet-name').value = sheetName;
    
    // Show confirmation modal
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    deleteModal.show();
}

// Save edit function
function saveEdit() {
    const rowIndex = document.getElementById('edit-row-index').value;
    const category = document.getElementById('edit-category').value;
    const sheetName = document.getElementById('edit-sheet-name').value;
    const tanggal = document.getElementById('edit-tanggal').value;
    const name = document.getElementById('edit-name').value;
    const volume = document.getElementById('edit-volume').value;
    const direktorat = document.getElementById('edit-direktorat').value;
    const subdit = document.getElementById('edit-subdit').value;
    
    // Disable button while saving
    const saveBtn = document.getElementById('saveEditBtn');
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
    
    fetch('/update-row', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            category: category,
            sheet_name: sheetName,
            row_index: parseInt(rowIndex),
            tanggal: tanggal,
            name: name,
            volume: parseInt(volume),
            direktorat: direktorat,
            subdit: subdit
        })
    })
    .then(response => response.json())
    .then(result => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i class="bi bi-save"></i> Simpan Perubahan';
        
        if (result.success) {
            // Close modal
            bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
            
            // Show success message
            alert('✅ Data berhasil diupdate!');
            
            // Reload the spreadsheet view
            loadFullSpreadsheet(category, sheetName);
        } else {
            alert('❌ Gagal mengupdate data: ' + (result.error || 'Unknown error'));
        }
    })
    .catch(error => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i class="bi bi-save"></i> Simpan Perubahan';
        console.error('Error:', error);
        alert('❌ Error: ' + error.message);
    });
}

// Show toast notification
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container');
    const toastId = 'toast-' + Date.now();
    const toastClass = type === 'success' ? 'toast-success' : 'toast-error';
    const icon = type === 'success' ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>';
    
    const toastHtml = `
        <div id="${toastId}" class="toast ${toastClass} show" role="alert" aria-live="assertive" aria-atomic="true" style="min-width: 300px;">
            <div class="toast-header ${toastClass} text-white">
                <strong class="me-auto">${icon} ${type === 'success' ? 'Berhasil' : 'Error'}</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body text-white">
                ${message}
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 5000
    });
    
    toast.show();
    
    // Remove toast element after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

// Confirm delete function
function confirmDelete() {
    const rowIndex = document.getElementById('delete-row-index').value;
    const category = document.getElementById('delete-category').value;
    const sheetName = document.getElementById('delete-sheet-name').value;
    
    // Store the row index for immediate removal
    const rowToDelete = parseInt(rowIndex);
    
    // Disable button while deleting
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menghapus...';
    
    fetch('/delete-row', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            category: category,
            sheet_name: sheetName,
            row_index: rowToDelete
        })
    })
    .then(response => response.json())
    .then(result => {
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = '<i class="bi bi-trash"></i> Ya, Hapus';
        
        if (result.success) {
            // Close modal
            bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
            
            // Immediately remove the row from the table display
            const container = document.getElementById('spreadsheet-view-container');
            const table = container.querySelector('table tbody');
            if (table) {
                // Find the row by data-row-index attribute (more reliable)
                const rowToRemove = table.querySelector(`tr td[data-row-index="${rowToDelete}"]`)?.closest('tr');
                if (rowToRemove) {
                    // Add fade-out animation
                    rowToRemove.style.transition = 'opacity 0.3s ease-out';
                    rowToRemove.style.opacity = '0';
                    setTimeout(() => {
                        rowToRemove.remove();
                    }, 300);
                } else {
                    // Fallback: find by row index calculation
                    const rows = table.querySelectorAll('tr');
                    // Row index in Google Sheets is 1-based
                    // In the table, first 10 rows are headers (index 0-9), so data rows start at index 10
                    // So rowToDelete (1-based) maps to table index (rowToDelete - 1)
                    // But we need to account for header rows, so: (rowToDelete - 1) is the actual index
                    const tableRowIndex = rowToDelete - 1;
                    if (rows[tableRowIndex]) {
                        rows[tableRowIndex].style.transition = 'opacity 0.3s ease-out';
                        rows[tableRowIndex].style.opacity = '0';
                        setTimeout(() => {
                            rows[tableRowIndex].remove();
                        }, 300);
                    }
                }
            }
            
            // Show success notification
            showToast('Baris berhasil dihapus.', 'success');
            
            // Reload the spreadsheet view to refresh data
            setTimeout(() => {
                loadFullSpreadsheet(category, sheetName);
            }, 500);
        } else {
            // Show error notification with detailed message
            const errorMessage = result.error || 'Gagal menghapus data, coba lagi.';
            showToast(errorMessage, 'error');
        }
    })
    .catch(error => {
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = '<i class="bi bi-trash"></i> Ya, Hapus';
        console.error('Error:', error);
        let errorMessage = 'Gagal menghapus data, coba lagi.';
        if (error.message) {
            errorMessage = error.message;
        }
        showToast(errorMessage, 'error');
    });
}
</script>

@endsection