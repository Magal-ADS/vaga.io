<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    public const PHOTO_REQUIREMENTS = [
        'photo_current' => 'requires_photo_current',
        'photo_childhood' => 'requires_photo_childhood',
        'photo_family' => 'requires_photo_family',
    ];

    /** @use HasFactory<EventFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'registration_price' => 'decimal:2',
            'shirt_price' => 'decimal:2',
            'shirt_enabled' => 'boolean',
            'requires_photo_current' => 'boolean',
            'requires_photo_childhood' => 'boolean',
            'requires_photo_family' => 'boolean',
            'schedule' => 'array',
            'payment_methods' => 'array',
            'status' => EventStatus::class,
            'registrations_open' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function requiredPhotoFields(): array
    {
        return array_keys(array_filter(
            self::PHOTO_REQUIREMENTS,
            fn (string $column): bool => $this->$column,
        ));
    }

    public function usesRetreat2027ConceptArt(): bool
    {
        return $this->slug === 'retiro-de-carnaval-2027'
            && $this->starts_on?->toDateString() === '2027-02-05';
    }

    public function paymentWindows(): HasMany
    {
        return $this->hasMany(EventPaymentWindow::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function ageExceptionCodes(): HasMany
    {
        return $this->hasMany(AgeExceptionCode::class);
    }

    public function shirtOrders(): HasMany
    {
        return $this->hasMany(ShirtOrder::class);
    }

    public function sponsors(): HasMany
    {
        return $this->hasMany(Sponsor::class);
    }
}
