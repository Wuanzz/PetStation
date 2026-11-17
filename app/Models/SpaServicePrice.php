<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpaServicePrice extends Model
{
    protected $fillable = [
        'spa_service_id',
        'min_weight_kg',
        'max_weight_kg',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'min_weight_kg' => 'decimal:2',
            'max_weight_kg' => 'decimal:2',
            'price' => 'decimal:0',
        ];
    }

    // Thuộc về gói dịch vụ Spa nào
    public function spaService()
    {
        return $this->belongsTo(SpaService::class);
    }
}