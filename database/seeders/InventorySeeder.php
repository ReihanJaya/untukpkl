<?php

namespace Database\Seeders;

use App\Models\Inventory;
use Illuminate\Database\Seeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

class InventorySeeder extends Seeder {
    public function run(): void {
        // Baca dari Excel Anda (misalnya, storage/app/inventory.xlsx)
        $filePath = storage_path('app/inventory.xlsx');
        if (file_exists($filePath)) {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            
            foreach ($rows as $row) {
                if ($row[0] && $row[1]) { // Asumsi kolom 0: category, 1: quantity
                    Inventory::updateOrCreate(
                        ['category' => $row[0]],
                        ['quantity' => $row[1]]
                    );
                }
            }
        } else {
            // Default jika Excel tidak ada
            Inventory::create(['category' => 'pensil', 'quantity' => 100]);
            Inventory::create(['category' => 'pulpen', 'quantity' => 50]);
            Inventory::create(['category' => 'penghapus', 'quantity' => 30]);
        }
    }
    }