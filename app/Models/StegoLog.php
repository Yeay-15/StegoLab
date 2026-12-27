<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StegoLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'operation',
        'profile',
        'algorithm',
        'payload_bytes',
        'cover_size_bytes',
        'stego_size_bytes',
        'psnr_db',
        'process_time_ms',
        'status',
    ];

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'payload_bytes' => 'integer',
            'cover_size_bytes' => 'integer',
            'stego_size_bytes' => 'integer',
            'psnr_db' => 'float',
            'process_time_ms' => 'integer',
        ];
    }
}
