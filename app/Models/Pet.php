<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pet extends Model
{
    use SoftDeletes;

    private const LEGACY_SPRITE_ALIASES = [
        'corgi_dog' => 'corgi',
        'british_shorthair_cat' => 'anh_long_ngan',
        'default_dog' => 'cho_co_vang',
        'default_cat' => 'meo_muop',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'species',
        'breed',
        'age_months',
        'weight_kg',
        'health_note',
        'virtual_pet_type',
        'is_active_pet',
    ];

    protected function casts(): array
    {
        return [
            'age_months' => 'integer',
            'weight_kg' => 'decimal:2',
            'is_active_pet' => 'boolean',
        ];
    }

    // Chủ sở hữu thú cưng
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Các lịch hẹn Spa của thú cưng này
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Chuẩn hóa khóa sprite GIF hợp lệ trong config('pets.types'), bao gồm fallback cho dữ liệu cũ.
     */
    public function resolvedVirtualPetType(): string
    {
        $types = config('pets.types', []);
        $candidate = self::LEGACY_SPRITE_ALIASES[$this->virtual_pet_type] ?? $this->virtual_pet_type;

        if (is_string($candidate) && isset($types[$candidate])) {
            return $candidate;
        }

        $species = in_array($this->species, ['dog', 'cat'], true) ? $this->species : 'dog';
        $bySpecies = array_key_first(array_filter($types, fn (array $type): bool => ($type['species'] ?? null) === $species));

        return $bySpecies ?? (string) config('pets.guest.virtual_pet_type', 'meo_muop');
    }
}