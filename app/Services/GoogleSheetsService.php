<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Log;

class GoogleSheetsService
{
    private $client;
    private $service;

    public function __construct()
    {
        $this->client = new Client();
        $this->client->setApplicationName('Inventory App');
        $this->client->setScopes([Sheets::SPREADSHEETS]);
        $this->client->setAuthConfig(storage_path('app/google-credentials.json'));
        $this->client->setAccessType('offline');

        $this->service = new Sheets($this->client);
    }

    /**
     * Append row to specific sheet
     * 
     * @param string $spreadsheetId - Sheet ID dari URL
     * @param string $sheetName - Nama sheet/tab (e.g., "PULPEN", "SPIDOL PERMANEN")
     * @param array $values - Data yang akan ditambahkan
     * @return bool
     */
    public function appendRow($spreadsheetId, $sheetName, $values)
    {
        try {
            // Range A sampai K (kolom K untuk Nilai yang dikosongkan)
            // Structure: A=No (kosong), B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk, 
            // F=Volume, G=Subdit, H=Direktorat, I=Saldo Jumlah, J=Harga (kosong), K=Nilai (kosong)
            $range = "{$sheetName}!A:K";
            $body = new ValueRange([
                'values' => [$values]
            ]);
            
            $params = [
                'valueInputOption' => 'USER_ENTERED'
            ];
            
            $result = $this->service->spreadsheets_values->append(
                $spreadsheetId,
                $range,
                $body,
                $params
            );

            Log::info("Google Sheets append success", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'updates' => $result->getUpdates()->getUpdatedRows(),
                'row_data' => $values
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error("Google Sheets append failed", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
                'row_data' => $values
            ]);
            return false;
        }
    }

    /**
     * Get last row number (for calculating next row)
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @return int
     */
    public function getLastRowNumber($spreadsheetId, $sheetName)
    {
        try {
            // Cari row terakhir yang memiliki data di kolom B (Tanggal) atau I (Saldo)
            // Ini untuk memastikan kita mendapatkan row data yang benar, bukan row kosong
            $range = "{$sheetName}!B:B";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();
            
            if (!$values) {
                return 11; // Default ke row 11 (setelah header)
            }
            
            // Cari row terakhir yang tidak kosong
            $lastRow = count($values);
            for ($i = count($values) - 1; $i >= 0; $i--) {
                if (isset($values[$i][0]) && trim($values[$i][0]) !== '') {
                    $lastRow = $i + 1;
                    break;
                }
            }
            
            // Pastikan minimal row 11 (setelah header)
            return max(11, $lastRow + 1);

        } catch (\Exception $e) {
            Log::error("Failed to get last row", [
                'error' => $e->getMessage()
            ]);
            return 11; // Default ke row 11
        }
    }

    /**
     * Get current stock (last value in column I - Saldo Jumlah)
     * Menggunakan logika yang sama dengan tampilan awal untuk konsistensi
     * Struktur: A=No, B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk, 
     * F=Volume, G=Subdit, H=Direktorat, I=Saldo Jumlah, J=Harga, K=Nilai
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @return int
     */
    public function getCurrentStock($spreadsheetId, $sheetName)
    {
        try {
            // Validasi input
            if (empty($spreadsheetId)) {
                Log::error("getCurrentStock: spreadsheetId kosong", ['sheet_name' => $sheetName]);
                return 0;
            }
            
            if (empty($sheetName)) {
                Log::error("getCurrentStock: sheetName kosong", ['spreadsheet_id' => $spreadsheetId]);
                return 0;
            }
            
            // Trim dan pastikan sheetName tidak ada spasi di awal/akhir
            $sheetName = trim($sheetName);
            
            // Baca semua data dari sheet (A sampai K untuk memastikan kolom I tersedia)
            // Menggunakan logika yang sama dengan fetchFromGoogleSheets() di InventoryController
            $range = "{$sheetName}!A:K";
            
            Log::info("getCurrentStock: Reading from range", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'range' => $range
            ]);
            
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();
            
            if (!$values) {
                Log::warning("getCurrentStock: No values returned for {$sheetName}");
                return 0;
            }
            
            if (count($values) <= 10) {
                Log::warning("getCurrentStock: Not enough rows in sheet {$sheetName} (only " . count($values) . " rows)");
                return 0;
            }
            
            $stokAkhir = 0;
            $lastValidRow = 0;
            
            // Skip 10 baris pertama (header), lalu cari nilai terakhir di kolom I (index 8)
            // Logika ini sama persis dengan fetchFromGoogleSheets() di InventoryController
            for ($i = 10; $i < count($values); $i++) {
                if (!isset($values[$i])) continue;
                
                $row = $values[$i];
                
                // Cek jika baris memiliki data (tidak kosong semua) dan kolom I ada
                if (!empty(array_filter($row)) && isset($row[8])) {
                    $value = trim($row[8]);
                    
                    // Bersihkan nilai dari format angka (titik, koma, dll)
                    $cleanedValue = str_replace(['.', ','], '', $value);
                    
                    if (is_numeric($cleanedValue)) {
                        $stokAkhir = (int)$cleanedValue;
                        $lastValidRow = $i + 1; // +1 karena row index dimulai dari 0
                        // Lanjutkan loop untuk mendapatkan nilai terakhir yang valid
                    }
                }
            }
            
            Log::info("getCurrentStock: Found stock for {$sheetName}", [
                'stock' => $stokAkhir,
                'last_valid_row' => $lastValidRow,
                'total_rows' => count($values)
            ]);
            
            return $stokAkhir;

        } catch (\Google\Service\Exception $e) {
            $errorDetails = $e->getErrors();
            Log::error("getCurrentStock: Google API error", [
                'sheet' => $sheetName,
                'spreadsheet_id' => $spreadsheetId,
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'error_details' => $errorDetails
            ]);
            return 0;
        } catch (\Exception $e) {
            Log::error("getCurrentStock: Failed to get current stock", [
                'sheet' => $sheetName,
                'spreadsheet_id' => $spreadsheetId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 0;
        }
    }

    /**
     * Fallback method to get stock from column I (old structure) or column J (new structure)
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @return int
     */
    private function getCurrentStockFallback($spreadsheetId, $sheetName)
    {
        try {
            // Coba baca dari kolom J dulu (struktur baru)
            $rangeJ = "{$sheetName}!J:J";
            $responseJ = $this->service->spreadsheets_values->get($spreadsheetId, $rangeJ);
            $valuesJ = $responseJ->getValues();
            
            if ($valuesJ) {
                for ($i = count($valuesJ) - 1; $i >= 0; $i--) {
                    if (isset($valuesJ[$i][0])) {
                        $value = $valuesJ[$i][0];
                        if (is_numeric($value)) {
                            $stock = (int)$value;
                            Log::info("Found stock (fallback J) for {$sheetName}: {$stock} (row " . ($i + 1) . ")");
                            return $stock;
                        } else if (is_string($value)) {
                            $value = trim($value);
                            $value = str_replace(['.', ',', ' ', '', ''], '', $value);
                            if (is_numeric($value)) {
                                $stock = (int)$value;
                                Log::info("Found stock (fallback J from string) for {$sheetName}: {$stock} (row " . ($i + 1) . ")");
                                return $stock;
                            }
                        }
                    }
                }
            }
            
            // Jika tidak ditemukan di kolom J, coba kolom I (struktur lama)
            $rangeI = "{$sheetName}!I:I";
            $responseI = $this->service->spreadsheets_values->get($spreadsheetId, $rangeI);
            $valuesI = $responseI->getValues();
            
            if ($valuesI) {
                for ($i = count($valuesI) - 1; $i >= 0; $i--) {
                    if (isset($valuesI[$i][0])) {
                        $value = $valuesI[$i][0];
                        if (is_numeric($value)) {
                            $stock = (int)$value;
                            Log::info("Found stock (fallback I) for {$sheetName}: {$stock} (row " . ($i + 1) . ")");
                            return $stock;
                        } else if (is_string($value)) {
                            $value = trim($value);
                            $value = str_replace(['.', ',', ' ', 'Rp', 'rp'], '', $value);
                            if (is_numeric($value)) {
                                $stock = (int)$value;
                                Log::info("Found stock (fallback I from string) for {$sheetName}: {$stock} (row " . ($i + 1) . ")");
                                return $stock;
                            }
                        }
                    }
                }
            }
            
            return 0;
        } catch (\Exception $e) {
            Log::error("Failed to get current stock (fallback)", [
                'sheet' => $sheetName,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Add transaction keluar to Google Sheets
     * 
     * Struktur kolom:
     * A: No (kosong)
     * B: Tanggal
     * C: Nama Pengambil
     * D: Uraian (kosong)
     * E: Masuk (kosong)
     * F: Harga (kosong)
     * G: Volume
     * H: Subdit
     * I: Direktorat
     * J: Saldo Jumlah
     * K: Nilai (kosong)
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @param array $data - ['tanggal', 'name', 'volume', 'direktorat', 'subdit']
     * @return bool
     */
    public function addKeluarTransaction($spreadsheetId, $sheetName, $data)
    {
        try {
            // Validasi input
            if (empty($spreadsheetId)) {
                Log::error("addKeluarTransaction: spreadsheetId kosong", ['sheet_name' => $sheetName]);
                return false;
            }
            
            if (empty($sheetName)) {
                Log::error("addKeluarTransaction: sheetName kosong", ['spreadsheet_id' => $spreadsheetId]);
                return false;
            }
            
            // Trim dan pastikan sheetName tidak ada spasi di awal/akhir
            $sheetName = trim($sheetName);
            
            // Gunakan service yang sudah ada, jangan buat instance baru
            $service = $this->service;

            // Pastikan tanggal tidak bikin 8/5/1900
            $tanggal = !empty($data['tanggal']) ? date('Y-m-d', strtotime($data['tanggal'])) : '';
            $namaPengambil = trim($data['name'] ?? '-');
            $volume = (int)($data['volume'] ?? 0);
            $subdit = trim($data['subdit'] ?? '');
            $direktorat = trim($data['direktorat'] ?? '');

            // Ambil saldo terakhir menggunakan method getCurrentStock untuk konsistensi
            $currentStock = $this->getCurrentStock($spreadsheetId, $sheetName);

            // Kurangi stok keluar (bisa negatif untuk koreksi)
            $newStock = $currentStock - $volume;
            if ($newStock < 0) {
                $newStock = 0;
            }

            // Struktur kolom: A=No (kosong), B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk (kosong), 
            // F=Volume, G=Subdit, H=Direktorat, I=Saldo Jumlah, J=Harga (kosong), K=Nilai (kosong)
            // Pastikan semua 11 kolom ditulis dengan benar, mulai dari kolom A
            $values = [
                '',             // A - NO (kosong)
                $tanggal,       // B - TANGGAL
                $namaPengambil, // C - NAMA PENGAMBIL
                '',             // D - URAIAN (kosong)
                '',             // E - MASUK (kosong)
                $volume,        // F - VOLUME (keluar, bisa negatif untuk koreksi)
                $subdit,        // G - SUBDIT
                $direktorat,    // H - DIREKTORAT
                $newStock,      // I - SALDO JUMLAH
                '',             // J - HARGA (kosong)
                ''              // K - NILAI (kosong)
            ];
            

            $body = new \Google\Service\Sheets\ValueRange(['values' => [$values]]);
            $params = ['valueInputOption' => 'USER_ENTERED'];

            // Gunakan append dengan range A:K untuk memastikan data ditulis mulai dari kolom A
            // Pastikan sheetName di-escape dengan benar untuk karakter khusus
            $range = "{$sheetName}!A:K";
            
            Log::info("Attempting to append to Google Sheets", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'range' => $range,
                'values_count' => count($values),
                'volume' => $volume,
                'current_stock' => $currentStock,
                'new_stock' => $newStock
            ]);
            
            $result = $service->spreadsheets_values->append($spreadsheetId, $range, $body, $params);
            // dd($result);
            
            Log::info("Google Sheets append success", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'updated_rows' => $result->getUpdates()->getUpdatedRows(),
                'updated_columns' => $result->getUpdates()->getUpdatedColumns(),
                'updated_cells' => $result->getUpdates()->getUpdatedCells()
            ]);
            
            return true;
        } catch (\Google\Service\Exception $e) {
            $errorDetails = $e->getErrors();
            Log::error("❌ Google Sheets API error (Keluar)", [
                'sheet_name' => $sheetName,
                'spreadsheet_id' => $spreadsheetId,
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'error_details' => $errorDetails
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error("❌ Google Sheets append error (Keluar)", [
                'sheet_name' => $sheetName,
                'spreadsheet_id' => $spreadsheetId,
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'error_trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

/**
     * Add transaction masuk to Google Sheets
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @param array $transaction - ['tanggal', 'uraian', 'volume', 'price']
     * @return bool
     */
    public function addMasukTransaction($spreadsheetId, $sheetName, $transaction)
    {
        try {
            // Get current stock
            $currentStock = $this->getCurrentStock($spreadsheetId, $sheetName);
            
            // Calculate new stock
            $newStock = $currentStock + $transaction['volume'];

            // Get next row number
            $lastRow = $this->getLastRowNumber($spreadsheetId, $sheetName);
            $nextNo = $lastRow;

            // Prepare row data
            // Structure: A=No (kosong), B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk, 
            // F=Volume (kosong untuk masuk), G=Subdit (kosong), H=Direktorat (kosong), I=Saldo Jumlah, J=Harga (kosong), K=Nilai (kosong)
            $rowData = [
                '',                         // A: No (kosong)
                $transaction['tanggal'],    // B: Tanggal
                '',                         // C: Nama Pengambil (kosong untuk transaksi masuk)
                $transaction['uraian'] ?? '-', // D: Uraian
                $transaction['volume'],     // E: Masuk (volume)
                '',                         // F: Volume/Keluar (kosong untuk transaksi masuk)
                '',                         // G: Subdit (kosong)
                '',                         // H: Direktorat (kosong)
                $newStock,                  // I: Saldo Jumlah
                '',                         // J: Harga (kosong)
                ''                          // K: Nilai (kosong)
            ];

            // Append to sheet
            return $this->appendRow($spreadsheetId, $sheetName, $rowData);

        } catch (\Exception $e) {
            Log::error("Failed to add masuk transaction", [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Batch add multiple keluar transactions
     * 
     * @param array $transactions - Array of transactions with spreadsheetId, sheetName, and data
     * @return array - ['success' => bool, 'results' => array]
     */
    public function batchAddKeluarTransactions($transactions)
    {
        $results = [];
        $allSuccess = true;

        foreach ($transactions as $trans) {
            $success = $this->addKeluarTransaction(
                $trans['spreadsheet_id'],
                $trans['sheet_name'],
                $trans['data']
            );

            $results[] = [
                'sheet_name' => $trans['sheet_name'],
                'success' => $success
            ];

            if (!$success) {
                $allSuccess = false;
            }
        }

        return [
            'success' => $allSuccess,
            'results' => $results
        ];
    }

    /**
     * Get all rows from a sheet (full data)
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @return array - Array of rows
     */
    public function getAllRows($spreadsheetId, $sheetName)
    {
        try {
            // Range A sampai K sesuai struktur: A=No, B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk, 
            // F=Volume, G=Subdit, H=Direktorat, I=Saldo Jumlah, J=Harga, K=Nilai
            $range = "{$sheetName}!A:K";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();
            
            if ($values) {
                Log::info("Retrieved {$sheetName} data", [
                    'total_rows' => count($values),
                    'first_row' => isset($values[0]) ? $values[0] : null
                ]);
            }
            
            return $values ? $values : [];

        } catch (\Exception $e) {
            Log::error("Failed to get all rows", [
                'sheet' => $sheetName,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Update a specific row in Google Sheets
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @param int $rowIndex - The row index (1-based, where row 1 is the first row)
     * @param array $data - ['tanggal', 'name', 'volume', 'direktorat', 'subdit']
     * @return bool
     */
    public function updateRow($spreadsheetId, $sheetName, $rowIndex, $data)
    {
        try {
            // Validasi input
            if (empty($spreadsheetId) || empty($sheetName) || $rowIndex < 1) {
                Log::error("updateRow: Invalid input", [
                    'spreadsheet_id' => $spreadsheetId,
                    'sheet_name' => $sheetName,
                    'row_index' => $rowIndex
                ]);
                return false;
            }

            $sheetName = trim($sheetName);
            
            // First, get the existing row data to preserve columns we don't want to modify
            $existingRange = "{$sheetName}!A{$rowIndex}:K{$rowIndex}";
            $existingResponse = $this->service->spreadsheets_values->get($spreadsheetId, $existingRange);
            $existingValues = $existingResponse->getValues();
            $existingRow = isset($existingValues[0]) ? $existingValues[0] : [];
            
            // Ensure we have at least 11 columns
            while (count($existingRow) < 11) {
                $existingRow[] = '';
            }
            
            // Pastikan tanggal format benar
            $tanggal = !empty($data['tanggal']) ? date('Y-m-d', strtotime($data['tanggal'])) : $existingRow[1];
            $namaPengambil = trim($data['name'] ?? $existingRow[2] ?? '-');
            $volume = (int)($data['volume'] ?? $existingRow[5] ?? 0);
            $subdit = trim($data['subdit'] ?? $existingRow[6] ?? '');
            $direktorat = trim($data['direktorat'] ?? $existingRow[7] ?? '');

            // Struktur kolom: A=No, B=Tanggal, C=Nama Pengambil, D=Uraian, E=Masuk, 
            // F=Volume, G=Subdit, H=Direktorat, I=Saldo Jumlah, J=Harga, K=Nilai
            // Preserve existing values for columns we don't explicitly update
            $values = [
                $existingRow[0] ?? '',  // A - NO (preserve existing)
                $tanggal,               // B - TANGGAL
                $namaPengambil,         // C - NAMA PENGAMBIL
                $existingRow[3] ?? '',  // D - URAIAN (preserve existing)
                $existingRow[4] ?? '',  // E - MASUK (preserve existing)
                $volume,                // F - VOLUME
                $subdit,                // G - SUBDIT
                $direktorat,            // H - DIREKTORAT
                $existingRow[8] ?? '',  // I - SALDO (will be recalculated)
                $existingRow[9] ?? '',  // J - HARGA (preserve existing)
                $existingRow[10] ?? ''  // K - NILAI (preserve existing)
            ];

            // Update range untuk row tertentu
            $range = "{$sheetName}!A{$rowIndex}:K{$rowIndex}";
            
            $body = new ValueRange(['values' => [$values]]);
            $params = ['valueInputOption' => 'USER_ENTERED'];

            Log::info("Attempting to update row in Google Sheets", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'range' => $range,
                'row_index' => $rowIndex,
                'new_values' => $values
            ]);

            $result = $this->service->spreadsheets_values->update(
                $spreadsheetId,
                $range,
                $body,
                $params
            );

            Log::info("Google Sheets update success", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'updated_cells' => $result->getUpdatedCells()
            ]);

            // Recalculate saldo for this row and all rows below
            $this->recalculateSaldo($spreadsheetId, $sheetName, $rowIndex);

            return true;

        } catch (\Google\Service\Exception $e) {
            Log::error("Google Sheets API error (update)", [
                'sheet_name' => $sheetName,
                'error_message' => $e->getMessage()
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error("Google Sheets update error", [
                'sheet_name' => $sheetName,
                'error_message' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Delete a specific row from Google Sheets
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @param int $rowIndex - The row index (1-based)
     * @return bool
     */
    public function deleteRow($spreadsheetId, $sheetName, $rowIndex)
    {
        try {
            // Validasi input
            if (empty($spreadsheetId) || empty($sheetName) || $rowIndex < 1) {
                Log::error("deleteRow: Invalid input", [
                    'spreadsheet_id' => $spreadsheetId,
                    'sheet_name' => $sheetName,
                    'row_index' => $rowIndex
                ]);
                return false;
            }
            
            // Validasi tambahan: pastikan tidak menghapus header (baris 1-13)
            // Baris 14 ke atas adalah data yang bisa dihapus
            if ($rowIndex < 14) {
                Log::error("deleteRow: Attempted to delete header row", [
                    'spreadsheet_id' => $spreadsheetId,
                    'sheet_name' => $sheetName,
                    'row_index' => $rowIndex
                ]);
                return false;
            }

            $sheetName = trim($sheetName);

            // Get the sheet ID (gid) for the specific sheet/tab
            $sheetId = $this->getSheetId($spreadsheetId, $sheetName);
            
            if ($sheetId === null) {
                Log::error("deleteRow: Sheet not found", [
                    'spreadsheet_id' => $spreadsheetId,
                    'sheet_name' => $sheetName
                ]);
                return false;
            }

            // Create the delete request
            // rowIndex is 1-based (Google Sheets format)
            // Google Sheets API uses 0-based index, so we subtract 1
            // We delete exactly one row: from startIndex to endIndex (exclusive)
            $requests = [
                new \Google\Service\Sheets\Request([
                    'deleteDimension' => [
                        'range' => [
                            'sheetId' => $sheetId,
                            'dimension' => 'ROWS',
                            'startIndex' => $rowIndex - 1, // Convert 1-based to 0-based (row 14 -> index 13)
                            'endIndex' => $rowIndex // Exclusive end (row 14 -> endIndex 14, so deletes only row 14)
                        ]
                    ]
                ])
            ];

            $batchUpdateRequest = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
                'requests' => $requests
            ]);

            Log::info("Attempting to delete row from Google Sheets", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'sheet_id' => $sheetId,
                'row_index' => $rowIndex
            ]);

            $this->service->spreadsheets->batchUpdate($spreadsheetId, $batchUpdateRequest);

            Log::info("Google Sheets delete row success", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'row_index' => $rowIndex
            ]);

            // DO NOT recalculate saldo after delete - user wants to preserve existing values
            // The saldo values should remain as they are in the spreadsheet
            // $this->recalculateSaldo($spreadsheetId, $sheetName, $rowIndex);

            return true;

        } catch (\Google\Service\Exception $e) {
            $errorDetails = $e->getErrors();
            Log::error("Google Sheets API error (delete)", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'row_index' => $rowIndex,
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'error_details' => $errorDetails
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error("Google Sheets delete error", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'row_index' => $rowIndex,
                'error_message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Get the internal sheet ID (gid) for a specific sheet/tab name
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @return int|null
     */
    private function getSheetId($spreadsheetId, $sheetName)
    {
        try {
            $spreadsheet = $this->service->spreadsheets->get($spreadsheetId);
            $sheets = $spreadsheet->getSheets();

            foreach ($sheets as $sheet) {
                $properties = $sheet->getProperties();
                if ($properties->getTitle() === $sheetName) {
                    return $properties->getSheetId();
                }
            }

            return null;

        } catch (\Exception $e) {
            Log::error("Failed to get sheet ID", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Recalculate saldo (column I) from a specific row onwards
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @param int $startRow - The row to start recalculating from (1-based)
     * @return bool
     */
    private function recalculateSaldo($spreadsheetId, $sheetName, $startRow)
    {
        try {
            // Get all rows from row 11 onwards (after header)
            $range = "{$sheetName}!A11:K";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();

            if (!$values || count($values) === 0) {
                return true;
            }

            // Get initial stock from row 10 (header row with initial stock)
            $initialRange = "{$sheetName}!I10";
            $initialResponse = $this->service->spreadsheets_values->get($spreadsheetId, $initialRange);
            $initialValues = $initialResponse->getValues();
            
            $saldo = 0;
            if ($initialValues && isset($initialValues[0][0])) {
                $cleanedValue = str_replace(['.', ','], '', trim($initialValues[0][0]));
                if (is_numeric($cleanedValue)) {
                    $saldo = (int)$cleanedValue;
                }
            }

            // Recalculate saldo for each row
            $updatedValues = [];
            foreach ($values as $index => $row) {
                $masuk = 0;
                $keluar = 0;
                
                // Column E (index 4) is Masuk
                if (isset($row[4]) && is_numeric(str_replace(['.', ','], '', trim($row[4])))) {
                    $masuk = (int)str_replace(['.', ','], '', trim($row[4]));
                }
                
                // Column F (index 5) is Volume/Keluar
                if (isset($row[5]) && is_numeric(str_replace(['.', ','], '', trim($row[5])))) {
                    $keluar = (int)str_replace(['.', ','], '', trim($row[5]));
                }
                
                // Calculate new saldo
                $saldo = $saldo + $masuk - $keluar;
                if ($saldo < 0) $saldo = 0;
                
                $updatedValues[] = [$saldo];
            }

            // Update saldo column (I) for all rows
            if (!empty($updatedValues)) {
                $updateRange = "{$sheetName}!I11:I" . (10 + count($updatedValues));
                $body = new ValueRange(['values' => $updatedValues]);
                $params = ['valueInputOption' => 'USER_ENTERED'];
                
                $this->service->spreadsheets_values->update(
                    $spreadsheetId,
                    $updateRange,
                    $body,
                    $params
                );
                
                Log::info("Recalculated saldo for {$sheetName}", [
                    'rows_updated' => count($updatedValues)
                ]);
            }

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to recalculate saldo", [
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Create sheet if not exists
     * 
     * @param string $spreadsheetId
     * @param string $sheetName
     * @return bool
     */
    public function createSheetIfNotExists($spreadsheetId, $sheetName)
    {
        try {
            $sheetId = $this->getSheetId($spreadsheetId, $sheetName);
            
            if ($sheetId !== null) {
                // Sheet already exists
                return false;
            }

            // Create new sheet
            $requests = [
                new \Google\Service\Sheets\Request([
                    'addSheet' => [
                        'properties' => [
                            'title' => $sheetName
                        ]
                    ]
                ])
            ];

            $batchUpdateRequest = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
                'requests' => $requests
            ]);

            $this->service->spreadsheets->batchUpdate($spreadsheetId, $batchUpdateRequest);

            Log::info("Created new sheet", [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to create sheet", [
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}