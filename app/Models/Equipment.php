<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'category', 'capacity', 'unit', 'stock', 'description',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'stock' => 'integer',
        ];
    }
}
