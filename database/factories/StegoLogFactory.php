<?php

namespace Database\Factories;

use App\Models\StegoLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StegoLog>
 */
class StegoLogFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return [
            'operation' => 'embed',
            'profile' => 'modern',
            'algorithm' => 'aes-256-gcm',
            'payload_bytes' => 128,
            'cover_size_bytes' => 10240,
            'stego_size_bytes' => 11000,
            'psnr_db' => 72.5,
            'process_time_ms' => 12,
            'status' => 'success',
        ];
    }
}
