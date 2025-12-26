<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Transaction;
use App\Services\GoogleSheetsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class InventoryController extends Controller
{
    /**
     * KONFIGURASI KATEGORI & SPREADSHEET
     */
    private function getSpreadsheetConfig()
    {
        return [
            'ALAT_TULIS' => [
                'sheet_id' => env('SHEET_ALAT_TULIS'),
                'sheets' => [
                    'PULPEN', 
                    'PULPEN BALLINER', 
                    'PULPEN BOLDLINER ELITE', 
                    'PULPEN PENTEL',
                    'REFIL PULPEN PENTEL', 
                    'BAK STEMPEL', 
                    'BATERAI AA', 
                    'BATERAI AAA',
                    'BATERAI KOTAK', 
                    'BINDER CLIP.107 (KECIL)', 
                    'BINDER CLIP.155 (SEDANG)',
                    'BINDER CLIP.260 (BESAR)', 
                    'CD-R', 
                    'CUTTER L.500',
                    'BOX FILE', 
                    'PAPER CLIP BESAR', 
                    'PAPER CLIP PLASTIK',
                    'DOUBLE TAPE', 
                    'DOUBLE TAPE BUSA',
                    'GUNTING BESAR', 
                    'GUNTING SEDANG',
                    'FLASHDISK 256 GB' 
                ]
            ],
            'SPIDOL_T_cetakan' => [
                'sheet_id' => env('SHEET_SPIDOL'),
                'sheets' =>
                [
                'SPIDOL KECIL',
                'SPIDOL WHITE BOARD', 
                'SPIDOL PERMANEN',
                'SPIDOL TINTA PUTIH EMAS',
                'STAPLES HD KECIL',
                'STAPLES BESAR',
                'STEMPEL TANGGAL',
                'STEMPEL DINAS OTOMATIS',
                'STEMPEL DINAS DJKI',
                'STEMPEL PPK',
                'STOP MAP FOLIO',
                'STOP MAP PLASTIK',
                'MAP BENING DAIICHI',
                'STABILO',
                'TALI RAFIA',
                'TISU PLASTIK',
                'TINTA STEMPEL PIRAMID',
                'TINTA STEMPEL OTOMATIS',
                'TIPE X',
                'TEMPAT SOLUSI',
                'TEMPAT PENSIL MEJA BESI',
                ]
            ],
            'SALDO ISI K-L-O-P' => [
                'sheet_id' => env('SHEET_ISI'),
                'sheets' => 
                [
                'ISI STAPLES KECIL NO.10', 
                'ISI STAPLES BESAR NO.3',
                'ISI STAPLES MAX 1210',
                'ISI STAPLES 1217',
                'IS CUTTER A.300',
                'IS CUTTER L.500',
                'ISOLASI 1 INCH',
                'ISOLASI 2 INCH',
                'KARET GELANG',
                'KARET 12CM',
                'KANTONG PLASTIK KECIL',
                'KANTONG PLASTIK BESAR',
                'KAMPER PUTIH',
                'KALKULATOR 12 DIGIT',
                'LEM KERTAS 0.5 L',
                'LEM KERTAAS KECIL(POVINAL)',
                'LABEL UKURAN A4',
                'LAKBAN HITAM 2 INCH',
                'LAKBAN COKLAT',
                'LAKBAN MERAH',
                'ODNER FOLIO',
                'ODNER KUARTO',
                'PITA MERAH PUTIH',
                'PENGHAPUS PENSIL',
                'PENGHAPUS.WB',
                'PEMBOLONG KECIL',
                'PEMBOLONG BESAR NO.85',
                'SIGN HERE',
                'POST IT',
                'POST IT FILLING TABS',
                'PENSIL',
                'PEMBUKA STAPLES',
                'PLASTIK FERFORATED SP',
                'PENGGARIS PLASTIK 30CM',
                'PENGGARIS 30CM BESI',
                'PPNS CROSS LINE',
                'RAUTAN PENSIL',
                ]
            ],
        ];
    }

    // ============================================================
    // HALAMAN UTAMA
    // ============================================================
    public function index()
    {
        $inventories = Inventory::all();
        $spreadsheetConfig = $this->getSpreadsheetConfig();
        return view('index', compact('inventories', 'spreadsheetConfig'));
    }

    public function keluar()
    {
        return view('keluar');
    }

    public function masuk()
    {
        $inventories = Inventory::all();
        return view('masuk', compact('inventories'));
    }

    // ============================================================
    // FETCH DATA DARI GOOGLE SHEETS
    // ============================================================

    public function getItemsForKeluar()
    {
        $spreadsheetConfig = $this->getSpreadsheetConfig();
        $googleSheets = null;
        $allItems = [];

        try {
            $googleSheets = new GoogleSheetsService();
        } catch (\Exception $e) {
            Log::warning("Google Sheets API tidak tersedia untuk Barang Keluar: " . $e->getMessage());
        }

        foreach ($spreadsheetConfig as $category => $config) {
            $sheetId = $config['sheet_id'];
            if (empty($sheetId)) {
                Log::warning("Barang Keluar: Sheet ID kosong untuk kategori {$category}");
                continue;
            }

            foreach ($config['sheets'] as $sheetName) {
                try {
                    $stokAkhir = 0;
                    
                    // Prioritas: Gunakan Google Sheets API jika tersedia (lebih akurat)
                    if ($googleSheets) {
                        try {
                            $stokAkhir = $googleSheets->getCurrentStock($sheetId, $sheetName);
                            Log::info("Barang Keluar: Read stock from API for {$sheetName}: {$stokAkhir}");
                        } catch (\Exception $e) {
                            Log::warning("Barang Keluar: API failed for {$sheetName}, using CSV fallback: " . $e->getMessage());
                            // Fallback ke CSV jika API gagal
                            $stokAkhir = $this->getStockFromCSV($sheetId, $sheetName);
                        }
                    } else {
                        // Fallback ke CSV jika API tidak tersedia
                        $stokAkhir = $this->getStockFromCSV($sheetId, $sheetName);
                    }

                    $allItems[] = [
                        'category_file' => $category,
                        'category_file_display' => strtoupper(str_replace('_', ' ', $category)),
                        'sheet_name' => $sheetName,
                        'item_name' => $sheetName,
                        'quantity' => $stokAkhir,
                        'sheet_id' => $sheetId
                    ];
                    
                    Log::info("Barang Keluar: Added item {$sheetName} with stock {$stokAkhir}");
                } catch (\Exception $e) {
                    Log::error("Barang Keluar: Error fetching {$sheetName}", [
                        'category' => $category,
                        'sheet_name' => $sheetName,
                        'sheet_id' => $sheetId,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    
                    // Tetap tambahkan item dengan stok 0 agar tidak hilang dari daftar
                    $allItems[] = [
                        'category_file' => $category,
                        'category_file_display' => strtoupper(str_replace('_', ' ', $category)),
                        'sheet_name' => $sheetName,
                        'item_name' => $sheetName,
                        'quantity' => 0,
                        'sheet_id' => $sheetId
                    ];
                }
            }
        }

        Log::info("Barang Keluar: Total items loaded: " . count($allItems));
        // dd($allItems);
        return response()->json([
            'success' => true,
            'items' => $allItems,
            'total' => count($allItems)
        ]);
    }

    public function fetchFromGoogleSheets(Request $request)
    {
        $request->validate([
            'categories' => 'required|array|min:1',
        ]);

        $categories = $request->input('categories', []);
        $spreadsheetConfig = $this->getSpreadsheetConfig();
        $data = [];
        $errors = [];

        // Coba gunakan Google Sheets API dulu untuk konsistensi
        $googleSheets = null;
        try {
            $googleSheets = new GoogleSheetsService();
        } catch (\Exception $e) {
            Log::warning("Google Sheets API tidak tersedia untuk Dashboard, menggunakan CSV fallback: " . $e->getMessage());
        }

        foreach ($categories as $category) {
            if (!isset($spreadsheetConfig[$category])) {
                $errors[] = "Konfigurasi untuk kategori {$category} tidak ditemukan";
                continue;
            }

            $config = $spreadsheetConfig[$category];
            $sheetId = $config['sheet_id'];
            $sheetNames = $config['sheets'];

            if (empty($sheetId)) {
                $errors[] = "Sheet ID untuk {$category} belum dikonfigurasi di .env";
                continue;
            }

            foreach ($sheetNames as $sheetName) {
                try {
                    $stokAkhir = 0;
                    
                    // Prioritas: Gunakan Google Sheets API jika tersedia (lebih akurat)
                    if ($googleSheets) {
                        try {
                            $stokAkhir = $googleSheets->getCurrentStock($sheetId, $sheetName);
                            Log::info("Dashboard: Read stock from API for {$sheetName}: {$stokAkhir}");
                        } catch (\Exception $e) {
                            Log::warning("Dashboard: API failed for {$sheetName}, using CSV fallback: " . $e->getMessage());
                            // Fallback ke CSV jika API gagal
                            $stokAkhir = $this->getStockFromCSV($sheetId, $sheetName);
                        }
                    } else {
                        // Fallback ke CSV jika API tidak tersedia
                        $stokAkhir = $this->getStockFromCSV($sheetId, $sheetName);
                    }
                    
                    $uniqueKey = $category . '_' . strtolower(str_replace(' ', '_', $sheetName));
                    
                    $data[$uniqueKey] = [
                        'category' => $category,
                        'sheet_name' => $sheetName,
                        'display_name' => $sheetName,
                        'quantity' => $stokAkhir,
                        'last_update' => now()->format('Y-m-d H:i:s'),
                        'source' => $googleSheets ? 'Google Sheets API' : 'Google Sheets CSV',
                        'parent' => strtoupper(str_replace('_', ' ', $category))
                    ];
                    
                } catch (\Exception $e) {
                    $errors[] = "Error pada sheet '{$sheetName}': " . $e->getMessage();
                    Log::error("Dashboard: Error fetching {$sheetName}", [
                        'category' => $category,
                        'sheet_name' => $sheetName,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        return response()->json([
            'success' => count($data) > 0,
            'data' => $data,
            'errors' => $errors,
            'total_sheets' => count($data)
        ]);
    }

    // ============================================================
    // SUBMIT TRANSAKSI KELUAR (UTAMA!)
    // ============================================================

    public function storeKeluarFromSheets(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'date' => 'required|date',
            'direktorat' => 'required|string',
            'subdit' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.category_file' => 'required|string',
            'items.*.sheet_name' => 'required|string',
            'items.*.volume' => 'required|integer',
        ]);


        $messages = [];
        $allSuccess = true;
        $spreadsheetConfig = $this->getSpreadsheetConfig();

        $googleSheets = null;
        try {
            $googleSheets = new GoogleSheetsService();
        } catch (\Exception $e) {
            Log::error("Failed to initialize Google Sheets Service: " . $e->getMessage());
            $messages[] = "⚠️ Google Sheets API tidak tersedia. Data hanya disimpan ke database.";
        }

        foreach ($request->items as $item) {
            try {
                $category = $item['category_file'];
                $sheetName = trim($item['sheet_name'] ?? '');
                
                // Validasi category dan sheet_name
                if (!isset($spreadsheetConfig[$category])) {
                    $messages[] = "❌ Gagal: Kategori '{$category}' tidak ditemukan untuk item '{$sheetName}'";
                    $allSuccess = false;
                    Log::error("Category not found", ['category' => $category, 'sheet_name' => $sheetName]);
                    continue;
                }
                
                // Validasi sheet_name ada di config
                $validSheets = $spreadsheetConfig[$category]['sheets'] ?? [];
                if (!in_array($sheetName, $validSheets)) {
                    $messages[] = "⚠️ Peringatan: Sheet '{$sheetName}' tidak ada di config, tetap dicoba kirim ke Google Sheets";
                    Log::warning("Sheet name not in config", [
                        'sheet_name' => $sheetName,
                        'category' => $category,
                        'valid_sheets' => $validSheets
                    ]);
                }
                
                $spreadsheetId = $spreadsheetConfig[$category]['sheet_id'] ?? null;
                
                if (empty($spreadsheetId)) {
                    $messages[] = "❌ Gagal: Sheet ID untuk kategori '{$category}' belum dikonfigurasi";
                    $allSuccess = false;
                    Log::error("Sheet ID not configured", ['category' => $category, 'sheet_name' => $sheetName]);
                    continue;
                }

                Transaction::create([
                    'type' => 'keluar',
                    'category' => $category,
                    'sheet_name' => $sheetName,
                    'date' => $request->date,
                    'name' => $request->name,
                    'volume' => $item['volume'],
                    'direktorat' => $request->direktorat,
                    'subdit' => $request->subdit,
                ]);

                if ($googleSheets && $spreadsheetId) {
                    try {
                        $transactionData = [
                            'tanggal' => $request->date,
                            'name' => $request->name,
                            'volume' => $item['volume'],
                            'direktorat' => $request->direktorat,
                            'subdit' => $request->subdit,
                        ];

                        Log::info("Sending transaction to Google Sheets", [
                            'category' => $category,
                            'sheet_name' => $sheetName,
                            'spreadsheet_id' => $spreadsheetId,
                            'volume' => $item['volume']
                        ]);

                        $success = $googleSheets->addKeluarTransaction(
                            $spreadsheetId,
                            $sheetName,
                            $transactionData
                        );

                        if ($success) {
                            $messages[] = "✅ Berhasil: {$sheetName} ({$item['volume']} unit) - Data masuk ke Google Sheets!";
                        } else {
                            $messages[] = "⚠️ Tersimpan di database: {$sheetName} - Gagal kirim ke Google Sheets (cek log untuk detail)";
                            $allSuccess = false;
                        }
                    } catch (\Exception $e) {
                        Log::error("Error Google Sheets", [
                            'sheet_name' => $sheetName,
                            'category' => $category,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                        $messages[] = "⚠️ Tersimpan di database: {$sheetName} - Error: " . substr($e->getMessage(), 0, 100);
                        $allSuccess = false;
                    }
                } else {
                    $messages[] = "✅ Tersimpan di database: {$sheetName} (Google Sheets tidak tersedia)";
                }

            } catch (\Exception $e) {
                $allSuccess = false;
                $sheetName = $item['sheet_name'] ?? 'Unknown';
                $messages[] = "❌ Gagal: {$sheetName} - " . substr($e->getMessage(), 0, 100);
                Log::error("Error storing transaction", [
                    'sheet_name' => $sheetName,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        return back()
            ->with('messages', $messages)
            ->with('success', $allSuccess);
    }

    // ============================================================
    // BUAT SHEET OTOMATIS DI GOOGLE SHEETS (ALAT TULIS)
    // ============================================================
    public function autoCreateSheets()
    {
        $config = $this->getSpreadsheetConfig();
        $category = 'alat_tulis';

        if (!isset($config[$category])) {
            return response()->json(['error' => 'Kategori alat_tulis tidak ditemukan'], 404);
        }

        $sheetId = $config[$category]['sheet_id'];
        $sheetNames = $config[$category]['sheets'];

        if (empty($sheetId)) {
            return response()->json(['error' => 'Sheet ID untuk alat_tulis belum diatur di .env'], 400);
        }

        try {
            $googleSheets = new GoogleSheetsService();
            $created = [];
            $skipped = [];

            foreach ($sheetNames as $name) {
                $result = $googleSheets->createSheetIfNotExists($sheetId, $name);
                if ($result === true) {
                    $created[] = $name;
                } else {
                    $skipped[] = $name;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Proses selesai.',
                'created' => $created,
                'skipped' => $skipped,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // SUBMIT TRANSAKSI MASUK
    // ============================================================
    public function storeMasuk(Request $request)
    {
        $request->validate([
            'category' => 'required|string',
            'date' => 'required|date',
            'price' => 'required|numeric|min:0',
            'volume' => 'required|integer|min:1',
        ]);

        $totalPrice = $request->price * $request->volume;
        
        Inventory::where('category', $request->category)
            ->increment('quantity', $request->volume);
            
        Transaction::create([
            'type' => 'masuk',
            'category' => $request->category,
            'date' => $request->date,
            'volume' => $request->volume,
            'price' => $request->price,
            'total_price' => $totalPrice,
        ]);

        return back()->with('success', true)->with('message', 'Barang masuk berhasil.');
    }

    // ============================================================
    // HELPER METHODS
    // ============================================================
    private function getStockFromCSV($sheetId, $sheetName)
    {
        try {
            $url = $this->buildSheetUrlWithName($sheetId, $sheetName);
            $response = Http::timeout(15)->get($url);
            if (!$response->successful()) {
                Log::warning("CSV fetch failed for {$sheetName}: HTTP " . $response->status());
                return 0;
            }

            $csvData = $response->body();
            $rows = array_map('str_getcsv', explode("\n", $csvData));
            $stokAkhir = 0;

            // Logika yang sama dengan getCurrentStock() dan fetchFromGoogleSheets()
            // Skip 10 baris pertama (header), lalu cari nilai terakhir di kolom I (index 8)
            foreach ($rows as $index => $row) {
                if ($index < 10) continue; // Skip header rows
                
                // Cek jika baris memiliki data (tidak kosong semua) dan kolom I ada
                if (!empty(array_filter($row)) && isset($row[8])) {
                    $value = trim($row[8]);
                    
                    // Bersihkan nilai dari format angka (titik, koma, dll)
                    $cleanedValue = str_replace(['.', ','], '', $value);
                    
                    if (is_numeric($cleanedValue)) {
                        $stokAkhir = (int)$cleanedValue;
                        // Lanjutkan loop untuk mendapatkan nilai terakhir yang valid
                    }
                }
            }

            Log::info("CSV stock for {$sheetName}: {$stokAkhir}");
            return $stokAkhir;
        } catch (\Exception $e) {
            Log::error("Error CSV stock {$sheetName}: " . $e->getMessage());
            return 0;
        }
    }

    private function buildSheetUrlWithName($sheetId, $sheetName)
    {
        $encoded = urlencode($sheetName);
        if (strpos($sheetId, '2PACX') !== false) {
            return "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?gid=0&single=true&output=csv&sheet={$encoded}";
        } else {
            return "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv&sheet={$encoded}";
        }
    }

    // ============================================================
    // FETCH FULL SPREADSHEET DATA (UNTUK LIHAT DETAIL)
    // ============================================================
    public function fetchFullSpreadsheetData(Request $request)
    {
        try {
            $request->validate([
                'categories' => 'required|array|min:1',
            ]);

            $categories = $request->input('categories', []);
            $spreadsheetConfig = $this->getSpreadsheetConfig();
            $data = [];
            $errors = [];

            $googleSheets = null;
            try {
                $googleSheets = new GoogleSheetsService();
            } catch (\Exception $e) {
                Log::error("Google Sheets API tidak tersedia: " . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'error' => 'Google Sheets API tidak tersedia: ' . $e->getMessage(),
                    'data' => []
                ], 500);
            }

            foreach ($categories as $category) {
                // Handle case-insensitive category matching
                $categoryKey = null;
                foreach ($spreadsheetConfig as $key => $config) {
                    if (strtoupper($key) === strtoupper($category)) {
                        $categoryKey = $key;
                        break;
                    }
                }
                
                if (!$categoryKey || !isset($spreadsheetConfig[$categoryKey])) {
                    $errors[] = "Konfigurasi untuk kategori {$category} tidak ditemukan";
                    continue;
                }
                
                // Use the correct key
                $config = $spreadsheetConfig[$categoryKey];
                $sheetId = $config['sheet_id'];
                $sheetNames = $config['sheets'];

                if (empty($sheetId)) {
                    $errors[] = "Sheet ID untuk {$categoryKey} belum dikonfigurasi di .env";
                    continue;
                }

                foreach ($sheetNames as $sheetName) {
                    try {
                        $rows = $googleSheets->getAllRows($sheetId, $sheetName);
                        
                        $uniqueKey = $categoryKey . '_' . strtolower(str_replace(' ', '_', $sheetName));
                        
                        $data[$uniqueKey] = [
                            'category' => $categoryKey,
                            'sheet_name' => $sheetName,
                            'display_name' => $sheetName,
                            'rows' => $rows,
                            'last_update' => now()->format('Y-m-d H:i:s'),
                            'source' => 'Google Sheets',
                            'parent' => strtoupper(str_replace('_', ' ', $categoryKey))
                        ];
                    } catch (\Exception $e) {
                        Log::error("Error fetching full spreadsheet for {$sheetName}: " . $e->getMessage());
                        $errors[] = "Error pada sheet '{$sheetName}': " . $e->getMessage();
                    }
                }
            }

            return response()->json([
                'success' => count($data) > 0,
                'data' => $data,
                'errors' => $errors,
                'total_sheets' => count($data)
            ]);

        } catch (\Exception $e) {
            Log::error("Error in fetchFullSpreadsheetData: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    // ============================================================
    // FETCH SPECIFIC SHEET BY NAME
    // ============================================================
    public function fetchSpecificSheet(Request $request)
    {
        try {
            $request->validate([
                'category' => 'required|string',
                'sheet_name' => 'required|string',
            ]);

            $category = $request->input('category');
            $sheetName = $request->input('sheet_name');
            $spreadsheetConfig = $this->getSpreadsheetConfig();

            if (!isset($spreadsheetConfig[$category])) {
                return response()->json([
                    'success' => false,
                    'error' => "Konfigurasi untuk kategori {$category} tidak ditemukan"
                ], 404);
            }

            $config = $spreadsheetConfig[$category];
            $sheetId = $config['sheet_id'];

            if (empty($sheetId)) {
                return response()->json([
                    'success' => false,
                    'error' => "Sheet ID untuk {$category} belum dikonfigurasi di .env"
                ], 400);
            }

            $googleSheets = null;
            try {
                $googleSheets = new GoogleSheetsService();
            } catch (\Exception $e) {
                Log::error("Google Sheets API tidak tersedia: " . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'error' => 'Google Sheets API tidak tersedia: ' . $e->getMessage()
                ], 500);
            }

            try {
                $rows = $googleSheets->getAllRows($sheetId, $sheetName);
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'category' => $category,
                        'sheet_name' => $sheetName,
                        'display_name' => $sheetName,
                        'rows' => $rows,
                        'last_update' => now()->format('Y-m-d H:i:s'),
                        'source' => 'Google Sheets'
                    ]
                ]);
            } catch (\Exception $e) {
                Log::error("Error fetching specific sheet {$sheetName}: " . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'error' => "Error pada sheet '{$sheetName}': " . $e->getMessage()
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error("Error in fetchSpecificSheet: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ============================================================
    // REPORT - Fetch data from Google Sheets
    // ============================================================
    public function report(Request $request)
    {
        try {
            $startDate = $request->input('start_date', date('Y-m-01'));
            $endDate = $request->input('end_date', date('Y-m-d'));
            
            $spreadsheetConfig = $this->getSpreadsheetConfig();
            $googleSheets = null;
            $allTransactions = collect();
            
            try {
                $googleSheets = new GoogleSheetsService();
            } catch (\Exception $e) {
                Log::error("Google Sheets API tidak tersedia untuk Report: " . $e->getMessage());
            }
            
            if ($googleSheets) {
                // Fetch data from all sheets in spreadsheet config order
                foreach ($spreadsheetConfig as $category => $config) {
                    $sheetId = $config['sheet_id'];
                    if (empty($sheetId)) continue;
                    
                    foreach ($config['sheets'] as $sheetName) {
                        try {
                            $rows = $googleSheets->getAllRows($sheetId, $sheetName);
                            
                            // Get the last saldo (stok akhir) for this sheet
                            $stokAkhir = 0;
                            
                            // Parse rows (skip first 10 header rows)
                            for ($i = 10; $i < count($rows); $i++) {
                                $row = $rows[$i];
                                if (empty(array_filter($row))) continue;
                                
                                // Get date from column B (index 1)
                                $rowDate = isset($row[1]) ? trim($row[1]) : '';
                                if (empty($rowDate)) continue;
                                
                                // Parse date
                                try {
                                    $transactionDate = date('Y-m-d', strtotime($rowDate));
                                } catch (\Exception $e) {
                                    continue;
                                }
                                
                                // Get volume (column F - index 5)
                                $volume = isset($row[5]) ? (int)str_replace(['.', ','], '', trim($row[5])) : 0;
                                
                                // Update stok akhir from column I (index 8)
                                if (isset($row[8]) && is_numeric(str_replace(['.', ','], '', trim($row[8])))) {
                                    $stokAkhir = (int)str_replace(['.', ','], '', trim($row[8]));
                                }
                                
                                // Only include transactions with volume > 0 (keluar) within date range
                                if ($volume > 0 && $transactionDate >= $startDate && $transactionDate <= $endDate) {
                                    $allTransactions->push((object)[
                                        'category' => $category,
                                        'sheet_name' => $sheetName,
                                        'date' => $transactionDate,
                                        'name' => isset($row[2]) ? trim($row[2]) : '-',
                                        'volume' => $volume,
                                        'direktorat' => isset($row[7]) ? trim($row[7]) : '-',
                                        'subdit' => isset($row[6]) ? trim($row[6]) : '-',
                                        'stok_akhir' => $stokAkhir
                                    ]);
                                }
                            }
                        } catch (\Exception $e) {
                            Log::error("Report: Error fetching {$sheetName}: " . $e->getMessage());
                        }
                    }
                }
            }
            
            // Sort by date descending
            $allTransactions = $allTransactions->sortByDesc('date');
            
            // Group by sheet_name while maintaining spreadsheet order
            $orderedSheetNames = [];
            foreach ($spreadsheetConfig as $category => $config) {
                foreach ($config['sheets'] as $sheetName) {
                    $orderedSheetNames[] = $sheetName;
                }
            }
            
            $groupedTransactions = collect();
            foreach ($orderedSheetNames as $sheetName) {
                $items = $allTransactions->where('sheet_name', $sheetName);
                if ($items->count() > 0) {
                    $groupedTransactions[$sheetName] = $items->values();
                }
            }
            
            $itemTotals = [];
            foreach ($groupedTransactions as $itemName => $items) {
                // Get stok akhir from the last transaction of this item
                $lastItem = $items->first();
                $stokAkhir = $lastItem ? $lastItem->stok_akhir : 0;
                
                $itemTotals[$itemName] = [
                    'display_name' => $itemName,
                    'total_items' => $items->count(),
                    'total_volume' => $items->sum('volume'),
                    'stok_akhir' => $stokAkhir
                ];
            }

            // If it's an AJAX request, return JSON
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'transactions' => $allTransactions,
                    'grouped_transactions' => $groupedTransactions,
                    'item_totals' => $itemTotals,
                    'start_date' => $startDate,
                    'end_date' => $endDate
                ]);
            }

            return view('report', [
                'transactions' => $allTransactions,
                'groupedTransactions' => $groupedTransactions,
                'itemTotals' => $itemTotals,
                'startDate' => $startDate,
                'endDate' => $endDate
            ]);

        } catch (\Exception $e) {
            Log::error("Error in report: " . $e->getMessage());
            
            // Return JSON error if AJAX request
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage()
                ], 500);
            }
            
            // Return view with error for regular request
            return view('report', [
                'transactions' => collect(),
                'groupedTransactions' => collect(),
                'itemTotals' => [],
                'startDate' => date('Y-m-01'),
                'endDate' => date('Y-m-d'),
                'error' => $e->getMessage()
            ]);
        }
    }

    public function downloadReport(Request $request)
    {
        try {
            $startDate = $request->input('start_date', date('Y-m-01'));
            $endDate = $request->input('end_date', date('Y-m-d'));
            
            $spreadsheetConfig = $this->getSpreadsheetConfig();
            $googleSheets = null;
            $allTransactions = collect();
            
            try {
                $googleSheets = new GoogleSheetsService();
            } catch (\Exception $e) {
                Log::error("Google Sheets API tidak tersedia untuk Report PDF: " . $e->getMessage());
            }
            
            if ($googleSheets) {
                // Fetch data from all sheets in spreadsheet config order
                foreach ($spreadsheetConfig as $category => $config) {
                    $sheetId = $config['sheet_id'];
                    if (empty($sheetId)) continue;
                    
                    foreach ($config['sheets'] as $sheetName) {
                        try {
                            $rows = $googleSheets->getAllRows($sheetId, $sheetName);
                            $stokAkhir = 0;
                            
                            for ($i = 10; $i < count($rows); $i++) {
                                $row = $rows[$i];
                                if (empty(array_filter($row))) continue;
                                
                                $rowDate = isset($row[1]) ? trim($row[1]) : '';
                                if (empty($rowDate)) continue;
                                
                                try {
                                    $transactionDate = date('Y-m-d', strtotime($rowDate));
                                } catch (\Exception $e) {
                                    continue;
                                }
                                
                                $volume = isset($row[5]) ? (int)str_replace(['.', ','], '', trim($row[5])) : 0;
                                
                                if (isset($row[8]) && is_numeric(str_replace(['.', ','], '', trim($row[8])))) {
                                    $stokAkhir = (int)str_replace(['.', ','], '', trim($row[8]));
                                }
                                
                                if ($volume > 0 && $transactionDate >= $startDate && $transactionDate <= $endDate) {
                                    $allTransactions->push((object)[
                                        'category' => $category,
                                        'sheet_name' => $sheetName,
                                        'date' => $transactionDate,
                                        'name' => isset($row[2]) ? trim($row[2]) : '-',
                                        'volume' => $volume,
                                        'direktorat' => isset($row[7]) ? trim($row[7]) : '-',
                                        'subdit' => isset($row[6]) ? trim($row[6]) : '-',
                                        'stok_akhir' => $stokAkhir
                                    ]);
                                }
                            }
                        } catch (\Exception $e) {
                            Log::error("Report PDF: Error fetching {$sheetName}: " . $e->getMessage());
                        }
                    }
                }
            }
            
            $allTransactions = $allTransactions->sortByDesc('date');
            
            $orderedSheetNames = [];
            foreach ($spreadsheetConfig as $category => $config) {
                foreach ($config['sheets'] as $sheetName) {
                    $orderedSheetNames[] = $sheetName;
                }
            }
            
            $groupedTransactions = collect();
            foreach ($orderedSheetNames as $sheetName) {
                $items = $allTransactions->where('sheet_name', $sheetName);
                if ($items->count() > 0) {
                    $groupedTransactions[$sheetName] = $items->values();
                }
            }
            
            $itemTotals = [];
            foreach ($groupedTransactions as $itemName => $items) {
                $lastItem = $items->first();
                $stokAkhir = $lastItem ? $lastItem->stok_akhir : 0;
                
                $itemTotals[$itemName] = [
                    'display_name' => $itemName,
                    'total_items' => $items->count(),
                    'total_volume' => $items->sum('volume'),
                    'stok_akhir' => $stokAkhir
                ];
            }

            $pdf = Pdf::loadView('report-pdf', [
                'transactions' => $allTransactions,
                'groupedTransactions' => $groupedTransactions,
                'itemTotals' => $itemTotals,
                'startDate' => $startDate,
                'endDate' => $endDate
            ]);
            $filename = 'Laporan_Barang_Keluar_' . $startDate . '_' . $endDate . '.pdf';
            
            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error("Error generating PDF report: " . $e->getMessage());
            return back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    // ============================================================
    // UPDATE ROW (EDIT)
    // ============================================================
    public function updateRow(Request $request)
    {
        try {
            $request->validate([
                'category' => 'required|string',
                'sheet_name' => 'required|string',
                'row_index' => 'required|integer|min:11',
                'tanggal' => 'required|date',
                'name' => 'required|string',
                'volume' => 'required|integer',
                'direktorat' => 'required|string',
                'subdit' => 'required|string',
            ]);

            $spreadsheetConfig = $this->getSpreadsheetConfig();
            $category = $request->input('category');
            $sheetName = trim($request->input('sheet_name'));
            $rowIndex = $request->input('row_index');

            // Find the category (case-insensitive)
            $categoryKey = null;
            foreach ($spreadsheetConfig as $key => $config) {
                if (strtoupper($key) === strtoupper($category)) {
                    $categoryKey = $key;
                    break;
                }
            }

            if (!$categoryKey || !isset($spreadsheetConfig[$categoryKey])) {
                return response()->json([
                    'success' => false,
                    'error' => "Konfigurasi untuk kategori {$category} tidak ditemukan"
                ], 404);
            }

            $config = $spreadsheetConfig[$categoryKey];
            $spreadsheetId = $config['sheet_id'];

            if (empty($spreadsheetId)) {
                return response()->json([
                    'success' => false,
                    'error' => "Sheet ID untuk {$categoryKey} belum dikonfigurasi"
                ], 400);
            }

            $googleSheets = new GoogleSheetsService();
            
            $data = [
                'tanggal' => $request->input('tanggal'),
                'name' => $request->input('name'),
                'volume' => $request->input('volume'),
                'direktorat' => $request->input('direktorat'),
                'subdit' => $request->input('subdit'),
            ];

            $success = $googleSheets->updateRow($spreadsheetId, $sheetName, $rowIndex, $data);

            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data berhasil diupdate'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Gagal mengupdate data. Silakan coba lagi.'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error("Error updating row: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ============================================================
    // DELETE ROW
    // ============================================================
    public function deleteRow(Request $request)
    {
        try {
            $request->validate([
                'category' => 'required|string',
                'sheet_name' => 'required|string',
                'row_index' => 'required|integer|min:14', // Baris 14 ke atas (setelah header 1-13)
            ]);

            $spreadsheetConfig = $this->getSpreadsheetConfig();
            $category = $request->input('category');
            $sheetName = trim($request->input('sheet_name'));
            $rowIndex = (int)$request->input('row_index');
            
            // Validasi tambahan: pastikan tidak menghapus header (baris 1-13)
            if ($rowIndex < 14) {
                return response()->json([
                    'success' => false,
                    'error' => 'Tidak dapat menghapus baris header. Hanya baris data (baris 14 ke atas) yang dapat dihapus.'
                ], 400);
            }

            // Find the category (case-insensitive)
            $categoryKey = null;
            foreach ($spreadsheetConfig as $key => $config) {
                if (strtoupper($key) === strtoupper($category)) {
                    $categoryKey = $key;
                    break;
                }
            }

            if (!$categoryKey || !isset($spreadsheetConfig[$categoryKey])) {
                return response()->json([
                    'success' => false,
                    'error' => "Konfigurasi untuk kategori {$category} tidak ditemukan"
                ], 404);
            }

            $config = $spreadsheetConfig[$categoryKey];
            $spreadsheetId = $config['sheet_id'];

            if (empty($spreadsheetId)) {
                return response()->json([
                    'success' => false,
                    'error' => "Sheet ID untuk {$categoryKey} belum dikonfigurasi"
                ], 400);
            }

            // Log the delete request for debugging
            Log::info("Delete row request", [
                'category' => $categoryKey,
                'sheet_name' => $sheetName,
                'row_index' => $rowIndex,
                'spreadsheet_id' => $spreadsheetId
            ]);
            
            $googleSheets = new GoogleSheetsService();
            
            $success = $googleSheets->deleteRow($spreadsheetId, $sheetName, $rowIndex);

            if ($success) {
                Log::info("Delete row success", [
                    'category' => $categoryKey,
                    'sheet_name' => $sheetName,
                    'row_index' => $rowIndex
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Baris berhasil dihapus.'
                ]);
            } else {
                Log::error("Delete row failed", [
                    'category' => $categoryKey,
                    'sheet_name' => $sheetName,
                    'row_index' => $rowIndex
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => 'Gagal menghapus data. Pastikan baris yang dipilih adalah baris data (baris 14 ke atas) dan bukan baris header.'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error("Error deleting row: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
