<?php

use App\Http\Controllers\InventoryController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Auth Routes (Guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Logout (Auth only)
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Protected Routes (Auth required)
Route::middleware('auth')->group(function () {
    // Halaman Utama
    Route::get('/', [InventoryController::class, 'index']);

    // Form Keluar
    Route::get('/keluar', [InventoryController::class, 'keluar']);
    Route::get('/keluar/load-items', [InventoryController::class, 'getItemsForKeluar']);
    Route::post('/keluar', [InventoryController::class, 'storeKeluarFromSheets']);

    // Form Masuk
    Route::get('/masuk', [InventoryController::class, 'masuk']);
    Route::post('/masuk', [InventoryController::class, 'storeMasuk']);

    // Sync dari Excel (Upload File)
    Route::post('/sync-excel', [InventoryController::class, 'syncFromExcel']);

    // ** NEW: Fetch dari Multiple Google Spreadsheets **
    Route::post('/fetch-google-sheets', [InventoryController::class, 'fetchFromGoogleSheets']);

    // ** Fetch full spreadsheet data (all rows) **
    Route::post('/fetch-full-spreadsheet', [InventoryController::class, 'fetchFullSpreadsheetData']);

    // ** OPTIONAL: Fetch specific sheet by name **
    Route::post('/fetch-specific-sheet', [InventoryController::class, 'fetchSpecificSheet']);

    // Report
    Route::get('/report', [InventoryController::class, 'report']);
    Route::get('/report/download', [InventoryController::class, 'downloadReport']);

    // Edit and Delete Row
    Route::post('/update-row', [InventoryController::class, 'updateRow']);
    Route::post('/delete-row', [InventoryController::class, 'deleteRow']);

    Route::get('/auto-create-sheets', [InventoryController::class, 'autoCreateSheets']);
});

Route::get('/test-google-sheets-full', function() {
    $results = [];
    
    // 1. Check if file exists
    $credPath = storage_path('app/google-credentials.json');
    $results['credential_file_exists'] = file_exists($credPath);
    $results['credential_path'] = $credPath;
    
    if (!file_exists($credPath)) {
        return response()->json([
            'success' => false,
            'message' => 'File google-credentials.json TIDAK DITEMUKAN!',
            'path' => $credPath,
            'solution' => 'Upload file ke folder storage/app/'
        ]);
    }
    
    // 2. Check file readable
    $results['credential_readable'] = is_readable($credPath);
    $results['credential_size'] = filesize($credPath) . ' bytes';
    
    // 3. Try to initialize service
    try {
        $googleSheets = new \App\Services\GoogleSheetsService();
        $results['service_initialized'] = true;
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal initialize Google Sheets Service',
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
    
    // 4. Test get current stock
    $sheetId = '1hml-6dtB7imEJ2TVPbXhsZF1ie3fAQAFMZz2mvW0cfg';
    $sheetName = 'PULPEN';
    
    try {
        $currentStock = $googleSheets->getCurrentStock($sheetId, $sheetName);
        $results['get_stock_success'] = true;
        $results['current_stock'] = $currentStock;
    } catch (\Exception $e) {
        $results['get_stock_success'] = false;
        $results['get_stock_error'] = $e->getMessage();
    }
    
    // 5. Test add transaction (DRY RUN - pakai volume 0)
    try {
        $testTransaction = [
            'tanggal' => date('Y-m-d'),
            'uraian' => 'TEST API - ' . now(),
            'volume' => 1, // Test dengan 1 unit
            'subdit' => 'IT Test'
        ];
        
        $addResult = $googleSheets->addKeluarTransaction(
            $sheetId,
            $sheetName,
            $testTransaction
        );
        
        $results['add_transaction_success'] = $addResult;
        
        if ($addResult) {
            $results['message'] = '✅ SUCCESS! Cek Google Sheets, ada row baru "TEST API"';
        } else {
            $results['message'] = '❌ FAILED! Cek laravel.log untuk detail error';
        }
        
    } catch (\Exception $e) {
        $results['add_transaction_success'] = false;
        $results['add_transaction_error'] = $e->getMessage();
        $results['trace'] = $e->getTraceAsString();
    }
    
    return response()->json($results, 200, [], JSON_PRETTY_PRINT);
});
