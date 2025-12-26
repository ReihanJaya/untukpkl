@extends('layouts.app')

@section('content')
<style>
    .report-header {
        background-color: #276FBF;
        color: white;
        padding: 2rem;
        border-radius: 10px;
        margin-bottom: 2rem;
    }
    .category-section {
        margin-bottom: 2rem;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
    }
    .category-header {
        background-color: #EBF5FB;
        padding: 1rem;
        font-weight: bold;
        font-size: 1.2rem;
        border-bottom: 2px solid #276FBF;
    }
    .table-responsive {
        border-radius: 0;
    }
    .volume-positive {
        color: #C74C51;
        font-weight: bold;
    }
    .volume-negative {
        color: #3B8C66;
        font-weight: bold;
    }
    .badge-correction {
        background-color: #D9825B;
        color: #fff;
    }
    .stok-akhir-badge {
        background-color: #3B8C66;
        color: white;
        font-size: 1rem;
        padding: 0.5rem 1rem;
    }
    .btn-filter {
        background-color: #276FBF;
        border-color: #276FBF;
        color: white;
    }
    .btn-filter:hover {
        background-color: #1E5A9C;
        border-color: #1E5A9C;
        color: white;
    }
    .btn-back {
        background-color: #5A6F89;
        border-color: #5A6F89;
        color: white;
    }
    .btn-back:hover {
        background-color: #4A5C73;
        border-color: #4A5C73;
        color: white;
    }
    @media print {
        .no-print {
            display: none !important;
        }
        .category-section {
            page-break-inside: avoid;
        }
    }
</style>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="report-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-6 fw-bold mb-2">
                    <i class="bi bi-file-earmark-text"></i> Laporan Barang Keluar
                </h1>
                <p class="mb-0">Periode: {{ date('d/m/Y', strtotime($startDate)) }} - {{ date('d/m/Y', strtotime($endDate)) }}</p>
            </div>
            <div class="col-md-4 text-end no-print">
                <a href="/" class="btn btn-back btn-sm me-2">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <a href="/report/download?start_date={{ $startDate }}&end_date={{ $endDate }}" class="btn btn-back btn-sm me-2">
                    <i class="bi bi-download"></i> Download PDF
                </a>
                <button onclick="window.print()" class="btn btn-back btn-sm">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="/report" class="row g-3">
                <div class="col-md-4">
                    <label for="start_date" class="form-label fw-bold">Tanggal Mulai</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $startDate }}" required>
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label fw-bold">Tanggal Akhir</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $endDate }}" required>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-filter w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Total Jenis Barang</h6>
                    <h2 class="mb-0">{{ count($groupedTransactions) }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Total Transaksi</h6>
                    <h2 class="mb-0">{{ $transactions->count() }}</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Item Sections (Grouped by Item Name) -->
    @if(count($groupedTransactions) > 0)
        @foreach($groupedTransactions as $itemName => $items)
        <div class="category-section">
            <div class="category-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="bi bi-box"></i> {{ $itemTotals[$itemName]['display_name'] }}
                    <span class="badge bg-primary ms-2">{{ $itemTotals[$itemName]['total_items'] }} transaksi</span>
                </div>
                <div>
                    <span class="badge stok-akhir-badge">
                        <i class="bi bi-box-seam me-1"></i>Stok Akhir: {{ number_format($itemTotals[$itemName]['stok_akhir'] ?? 0) }}
                    </span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead style="background-color: #1E88E5; color: white;">
                        <tr>
                            <th width="5%">No</th>
                            <th width="12%">Tanggal</th>
                            <th width="20%">Nama Pengambil</th>
                            <th width="20%">Direktorat</th>
                            <th width="20%">Subdit</th>
                            <th width="12%">Volume</th>
                            <th width="11%">Tipe</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ date('d/m/Y', strtotime($item->date)) }}</td>
                            <td><strong>{{ $item->name }}</strong></td>
                            <td>{{ $item->direktorat ?? '-' }}</td>
                            <td>{{ $item->subdit ?? '-' }}</td>
                            <td class="text-center {{ $item->volume < 0 ? 'volume-negative' : 'volume-positive' }}">
                                <strong>{{ $item->volume }}</strong>
                            </td>
                            <td class="text-center">
                                @if($item->volume < 0)
                                    <span class="badge badge-correction">Koreksi</span>
                                @else
                                    <span class="badge" style="background-color: #3B8C66; color: white;">Keluar</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endforeach
    @else
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Tidak ada data transaksi pada periode yang dipilih.
        </div>
    @endif
</div>

@endsection
