<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'rating',
        'comment',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_approved' => 'boolean',
        ];
    }

    // Người dùng viết đánh giá
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Sản phẩm được đánh giá
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}