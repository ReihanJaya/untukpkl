<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Barang Keluar</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 15px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 5px 0;
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .header h2 {
            margin: 10px 0 5px 0;
            font-size: 14px;
            font-weight: bold;
        }
        .header p {
            margin: 2px 0;
            font-size: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 9px;
        }
        th, td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
        }
        th {
            background-color: #e0e0e0;
            font-weight: bold;
        }
        .text-left {
            text-align: left !important;
        }
        .text-right {
            text-align: right !important;
        }
        .category-header {
            background-color: #d0d0d0;
            font-weight: bold;
            padding: 8px;
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
        }
        .stok-akhir {
            background-color: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-weight: bold;
        }
        .volume-negative {
            color: #28a745;
            font-weight: bold;
        }
        .volume-positive {
            color: #dc3545;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
        }
        @page {
            margin: 1cm;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>KEMENTERIAN HUKUM DJKI</h1>
        <h2>LAPORAN BARANG KELUAR</h2>
        <p>Periode: {{ date('d/m/Y', strtotime($startDate)) }} - {{ date('d/m/Y', strtotime($endDate)) }}</p>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>

    @if(count($groupedTransactions) > 0)
        @foreach($groupedTransactions as $itemName => $items)
        <div style="margin-bottom: 20px; page-break-inside: avoid;">
            <div class="category-header">
                <span>{{ $itemTotals[$itemName]['display_name'] }} ({{ $itemTotals[$itemName]['total_items'] }} transaksi)</span>
                <span class="stok-akhir">Stok Akhir: {{ number_format($itemTotals[$itemName]['stok_akhir'] ?? 0) }}</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 12%;">Tanggal</th>
                        <th style="width: 20%;">Nama Pengambil</th>
                        <th style="width: 20%;">Direktorat</th>
                        <th style="width: 20%;">Subdit</th>
                        <th style="width: 12%;">Volume</th>
                        <th style="width: 11%;">Tipe</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ date('d/m/Y', strtotime($item->date)) }}</td>
                        <td class="text-left"><strong>{{ $item->name }}</strong></td>
                        <td class="text-left">{{ $item->direktorat ?? '-' }}</td>
                        <td class="text-left">{{ $item->subdit ?? '-' }}</td>
                        <td class="text-right {{ $item->volume < 0 ? 'volume-negative' : 'volume-positive' }}">
                            <strong>{{ $item->volume }}</strong>
                        </td>
                        <td>
                            @if($item->volume < 0)
                                <span style="background-color: #ffc107; color: #000; padding: 2px 5px; border-radius: 3px;">Koreksi</span>
                            @else
                                <span style="background-color: #28a745; color: #fff; padding: 2px 5px; border-radius: 3px;">Keluar</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endforeach
    @else
        <p style="text-align: center; color: #666; padding: 20px;">Tidak ada data transaksi pada periode yang dipilih.</p>
    @endif

    <div class="footer">
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
</body>
</html>
