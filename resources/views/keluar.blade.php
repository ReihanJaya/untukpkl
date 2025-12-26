@extends('layouts.app')

@section('content')
<style>
    .item-card {
        transition: all 0.2s;
        cursor: pointer;
        border: 2px solid #e0e0e0;
        height: 100%;
    }
    .item-card:hover {
        border-color: #276FBF;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .item-card.selected {
        border-color: #3B8C66;
        background-color: #E8F6EF;
    }
    .item-card.out-of-stock {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .category-badge {
        font-size: 0.7rem;
    }
    .export-section {
        background-color: #276FBF;
        color: white;
    }
    .filter-btn.active {
        background-color: #276FBF !important;
        color: white !important;
    }
    .btn-submit-pro {
        background-color: #C74C51;
        border-color: #C74C51;
        color: white;
    }
    .btn-submit-pro:hover {
        background-color: #B03E43;
        border-color: #B03E43;
        color: white;
    }
    .btn-back-pro {
        background-color: #5A6F89;
        border-color: #5A6F89;
        color: white;
    }
    .btn-back-pro:hover {
        background-color: #4A5C73;
        border-color: #4A5C73;
        color: white;
    }
    .btn-load-pro {
        background-color: #276FBF;
        border-color: #276FBF;
        color: white;
    }
    .btn-load-pro:hover {
        background-color: #1E5A9C;
        border-color: #1E5A9C;
        color: white;
    }
    .btn-remove-pro {
        background-color: #C74C51;
        border-color: #C74C51;
        color: white;
    }
    .btn-remove-pro:hover {
        background-color: #B03E43;
        border-color: #B03E43;
        color: white;
    }
    .card-header-info {
        background-color: #276FBF;
        color: white;
    }
    .card-header-items {
        background-color: #3B8C66;
        color: white;
    }
    .card-header-cart {
        background-color: #D9825B;
        color: white;
    }
</style>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="display-6 fw-bold text-danger">
                <i class="bi bi-box-arrow-right"></i> Form Barang Keluar
            </h1>
            <p class="text-muted">Ambil barang dari stok Google Spreadsheet</p>
            <a href="/" class="btn btn-back-pro btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Success Messages -->
    @if(session('messages'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm">
        <h6 class="alert-heading"><i class="bi bi-check-circle"></i> Transaksi Berhasil!</h6>
        <ul class="mb-0">
            @foreach(session('messages') as $msg)
            <li>{!! $msg !!}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('success') === false)
    <div class="alert alert-danger alert-dismissible fade show">
        <strong>❌ Error!</strong> Ada kesalahan dalam pengiriman.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <!-- Form Input Pengambil -->
    <div class="card shadow-sm mb-4">
        <div class="card-header card-header-info">
            <h5 class="mb-0"><i class="bi bi-person-fill"></i> Informasi Pengambil</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="name" class="form-label fw-bold">Nama Pengambil *</label>
                    <input type="text" id="name" class="form-control form-control-lg" 
                           placeholder="Contoh: Budi Santoso" required>
                </div>
                <div class="col-md-3">
                    <label for="date" class="form-label fw-bold">Tanggal *</label>
                    <input type="date" id="date" class="form-control form-control-lg" 
                           value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label for="direktorat" class="form-label fw-bold">Nama Direktorat *</label>
                    <input type="text" id="direktorat" class="form-control form-control-lg" 
                           placeholder="Contoh: Direktorat IT" required>
                </div>
                <div class="col-md-3">
                    <label for="subdit" class="form-label fw-bold">Subdit *</label>
                    <input type="text" id="subdit" class="form-control form-control-lg" 
                           placeholder="Contoh: IT Department" required>
                </div>
            </div>
            <div class="alert alert-info mt-3 mb-0">
                <small>
                    <strong>💡 Info:</strong> Volume dapat berupa bilangan negatif untuk koreksi. 
                    Contoh: Jika sudah keluar 20 pulpen, masukkan -10 untuk koreksi, hasil akhir di spreadsheet akan menjadi 10.
                </small>
            </div>
        </div>
    </div>

    <!-- Loading -->
    <div id="loading-items" class="text-center py-5" style="display: none;">
        <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
        <p class="text-muted fs-5">Memuat data barang dari Google Spreadsheet...</p>
    </div>

    <!-- Items Section -->
    <div id="items-section" class="card shadow-sm mb-4">
        <div class="card-header card-header-items d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-filter"></i> Pilih Barang</h5>
            <button id="load-items-btn" class="btn btn-load-pro btn-sm">
                <i class="bi bi-cloud-download"></i> Muat Data dari Google Sheets
            </button>
        </div>
        <div class="card-body">
            <!-- Search -->
            <div class="mb-4">
                <label class="form-label fw-bold">Cari Barang:</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="search-item" class="form-control" 
                           placeholder="Ketik nama barang... (contoh: pulpen, spidol)">
                </div>
            </div>

            <!-- Items Grid -->
            <div>
                <label class="form-label fw-bold">Klik Barang untuk Tambah ke Cart:</label>
                <div class="row g-3" id="items-grid">
                    <div class="col-12 text-center text-muted py-5">
                        <i class="bi bi-inbox" style="font-size: 4rem; opacity: 0.3;"></i>
                        <p class="mt-3 fs-5">Klik tombol <strong>"Muat Data dari Google Sheets"</strong> untuk menampilkan barang</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cart -->
    <div class="card shadow-sm mb-4">
        <div class="card-header card-header-cart d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-cart3"></i> Keranjang Barang</h5>
            <span class="badge bg-dark fs-6" id="cart-count">0 item</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="cart-table">
                    <thead style="background-color: #1E88E5; color: white;">
                        <tr>
                            <th width="5%">No</th>
                            <th width="18%">Kategori</th>
                            <th width="22%">Nama Barang</th>
                            <th width="15%">Volume</th>
                            <th width="15%">Stok Saat Ini</th>
                            <th width="10%">Tipe</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="empty-cart">
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-cart-x" style="font-size: 3rem;"></i>
                                <p class="mt-2 fs-5">Keranjang masih kosong. Klik barang di atas untuk menambahkan.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light">
            <form id="submit-cart-form" action="/keluar" method="POST">
                @csrf
                <input type="hidden" name="name" id="submit-name">
                <input type="hidden" name="date" id="submit-date">
                <input type="hidden" name="direktorat" id="submit-direktorat">
                <input type="hidden" name="subdit" id="submit-subdit">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">Total barang di keranjang: <strong id="total-items">0</strong></small>
                    </div>
                    <button type="submit" class="btn btn-submit-pro btn-lg px-5" id="submit-cart" disabled>
                        <i class="bi bi-send-fill"></i> SIMPAN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let allItems = [];
let cart = [];

// Load items automatically on page load
function loadItems() {
    const btn = document.getElementById('load-items-btn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memuat...';
    }
    
    document.getElementById('loading-items').style.display = 'block';
    document.getElementById('items-grid').innerHTML = '<div class="col-12 text-center py-3"><div class="spinner-border text-primary"></div></div>';
    
    fetch('/keluar/load-items', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        console.log(data);
        document.getElementById('loading-items').style.display = 'none';
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Muat Ulang';
        }
        
        if (data.success) {
            allItems = data.items;
            renderCategoryFilter();
            renderItems(allItems);
        } else {
            alert('❌ Gagal memuat data: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        document.getElementById('loading-items').style.display = 'none';
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Muat Ulang';
        }
        alert('❌ Error: ' + error.message);
    });
}

// Auto load on page load
document.addEventListener('DOMContentLoaded', function() {
    loadItems();
});

// Load items button (for manual reload)
if (document.getElementById('load-items-btn')) {
    document.getElementById('load-items-btn').addEventListener('click', function() {
        loadItems();
    });
}

// Render items (no category filter)
function renderCategoryFilter() {
    // Filter removed - show all items
    renderItems(allItems);
}

// Render items
function renderItems(items) {
    const grid = document.getElementById('items-grid');
    
    if (items.length === 0) {
        grid.innerHTML = '<div class="col-12 text-center text-muted py-5"><i class="bi bi-inbox" style="font-size:3rem;"></i><p class="mt-3">Tidak ada barang ditemukan</p></div>';
        return;
    }
    
    let html = '';
    items.forEach(item => {
        const inCart = cart.find(c => c.sheet_name === item.sheet_name);
        const selectedClass = inCart ? 'selected' : '';
        const outOfStock = item.quantity === 0 ? 'out-of-stock' : '';
        
        html += `
            <div class="col-md-4 col-lg-3">
                <div class="item-card card ${selectedClass} ${outOfStock}" data-item='${JSON.stringify(item)}'>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="category-badge badge bg-primary">${item.category_file_display}</span>
                            <span class="badge ${item.quantity > 0 ? 'bg-success' : 'bg-danger'}">${item.quantity} unit</span>
                        </div>
                        <h6 class="card-title mb-3">${item.item_name}</h6>
                        ${inCart ? '<span class="badge bg-success w-100 mb-2">✓ Sudah di Cart</span>' : ''}
                        ${item.quantity === 0 ? '<span class="badge bg-danger w-100 mb-2">Stok Habis</span>' : ''}
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Volume</span>
                            <input type="number" class="form-control volume-input" 
                                   placeholder="0 (bisa negatif)" 
                                   value="${inCart ? inCart.volume : ''}"
                                   ${item.quantity === 0 && !inCart ? 'disabled' : ''}
                                   onclick="event.stopPropagation()">
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    grid.innerHTML = html;
    
    // Click handlers
    document.querySelectorAll('.item-card:not(.out-of-stock)').forEach(card => {
        card.addEventListener('click', function() {
            const item = JSON.parse(this.getAttribute('data-item'));
        const volumeInput = this.querySelector('.volume-input');
        let volume = parseInt(volumeInput.value) || 0;
        
        // If no volume entered, default to 1 for positive, but allow negative
        if (volume === 0 && !volumeInput.value.includes('-')) {
            volume = 1;
        }
        
        // Allow negative volumes for corrections
        // Only check if volume is positive and exceeds stock
        if (volume > 0 && volume > item.quantity) {
            if (!confirm(`⚠️ Volume melebihi stok!\nStok tersedia: ${item.quantity}\n\nGunakan nilai negatif untuk koreksi jika perlu.\nLanjutkan?`)) {
                return;
            }
        }
        
        toggleCart(item, volume);
        });
    });
}

// Search
document.getElementById('search-item').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    const filtered = allItems.filter(item => 
        item.item_name.toLowerCase().includes(search) ||
        item.category_file_display.toLowerCase().includes(search)
    );
    renderItems(filtered);
});

// Toggle cart
function toggleCart(item, volume) {
    const index = cart.findIndex(c => c.sheet_name === item.sheet_name);
    
    if (index >= 0) {
        cart.splice(index, 1);
    } else {
        cart.push({
            category_file: item.category_file,
            category_file_display: item.category_file_display,
            sheet_name: item.sheet_name,
            item_name: item.item_name,
            volume: volume,
            current_stock: item.quantity
        });
    }
    
    updateCartTable();
    const search = document.getElementById('search-item').value.toLowerCase();
    const filtered = allItems.filter(item => 
        search === '' || 
        item.item_name.toLowerCase().includes(search) ||
        item.category_file_display.toLowerCase().includes(search)
    );
    renderItems(filtered);
}

// Update cart table
function updateCartTable() {
    const tbody = document.querySelector('#cart-table tbody');
    
    if (cart.length === 0) {
        tbody.innerHTML = `
            <tr id="empty-cart">
                <td colspan="6" class="text-center text-muted py-5">
                    <i class="bi bi-cart-x" style="font-size: 3rem;"></i>
                    <p class="mt-2 fs-5">Keranjang masih kosong</p>
                </td>
            </tr>
        `;
        document.getElementById('submit-cart').disabled = true;
    } else {
        let html = '';
        cart.forEach((item, index) => {
            const isNegative = item.volume < 0;
            const isCorrection = isNegative;
            const volumeClass = isNegative ? 'text-danger' : 'text-success';
            const typeBadge = isCorrection ? '<span class="badge bg-warning text-dark">Koreksi</span>' : '<span class="badge bg-success">Keluar</span>';
            
            html += `
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td><span class="badge bg-primary">${item.category_file_display}</span></td>
                    <td><strong>${item.item_name}</strong></td>
                    <td>
                        <input type="number" class="form-control form-control-sm ${volumeClass}" 
                               value="${item.volume}"
                               onchange="updateVolume(${index}, this.value)">
                    </td>
                    <td>
                        <span class="badge bg-secondary">${item.current_stock}</span>
                        ${isCorrection ? '<br><small class="text-warning"><i class="bi bi-exclamation-triangle"></i> Stok dikoreksi</small>' : ''}
                    </td>
                    <td class="text-center">${typeBadge}</td>
                    <td>
                        <button class="btn btn-sm btn-remove-pro" onclick="removeFromCart(${index})">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
        document.getElementById('submit-cart').disabled = false;
    }
    
    document.getElementById('cart-count').textContent = cart.length + ' item';
    document.getElementById('total-items').textContent = cart.length;
}

function updateVolume(index, newVolume) {
    const vol = parseInt(newVolume) || 0;
    // Allow negative volumes for corrections
    cart[index].volume = vol;
    updateCartTable();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartTable();
    renderItems(allItems);
}

// Submit
document.getElementById('submit-cart-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const name = document.getElementById('name').value;
    const date = document.getElementById('date').value;
    const direktorat = document.getElementById('direktorat').value;
    const subdit = document.getElementById('subdit').value;
    
    if (!name || !date || !direktorat || !subdit) {
        alert('⚠️ Harap isi: Nama Pengambil, Tanggal, Nama Direktorat, dan Subdit!');
        return;
    }
    
    if (cart.length === 0) {
        alert('⚠️ Keranjang masih kosong!');
        return;
    }
    
    if (!confirm(`Kirim transaksi untuk ${cart.length} barang?`)) {
        return;
    }
    
    document.getElementById('submit-name').value = name;
    document.getElementById('submit-date').value = date;
    document.getElementById('submit-direktorat').value = direktorat;
    document.getElementById('submit-subdit').value = subdit;
    
    cart.forEach((item, index) => {
        this.innerHTML += `<input type="hidden" name="items[${index}][category_file]" value="${item.category_file}">`;
        this.innerHTML += `<input type="hidden" name="items[${index}][sheet_name]" value="${item.sheet_name}">`;
        this.innerHTML += `<input type="hidden" name="items[${index}][volume]" value="${item.volume}">`;
    });
    
    this.submit();
});
</script>

@endsection