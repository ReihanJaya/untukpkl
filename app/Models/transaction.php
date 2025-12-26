<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model {
    use HasFactory;

    protected $fillable = ['type', 'category', 'date', 'name', 'volume', 'subdit', 'direktorat', 'price', 'total_price', 'sheet_name'];
}