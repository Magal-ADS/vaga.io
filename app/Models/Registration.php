<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'allergy' => 'encrypted',
            'dietary_restriction' => 'encrypted',
            'uses_continuous_medication' => 'encrypted',
            'continuous_medication_details' => 'encrypted',
            'likes_dancing' => 'boolean',
            'likes_games' => 'boolean',
            'sings' => 'boolean',
            'dances' => 'boolean',
            'previous_retreat' => 'boolean',
            'authorizes_image' => 'boolean',
            'guardians_consent' => 'boolean',
            'guardians_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'joined_group' => 'boolean',
            'is_demo' => 'boolean',
            'status' => RegistrationStatus::class,
        ];
    }

    protected function age(): Attribute
    {
        return Attribute::get(fn (): int => $this->birth_date->age);
    }

    public function scopeMatchesContactPhone(Builder $query, string $phone): Builder
    {
        return $query->where(fn (Builder $phones): Builder => $phones
            ->where('phone', $phone)
            ->orWhere('guardian_one_phone', $phone)
            ->orWhere('guardian_two_phone', $phone));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', RegistrationStatus::Canceled->value);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_registration_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function ageExceptionCode(): HasOne
    {
        return $this->hasOne(AgeExceptionCode::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RegistrationPhoto::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function shirtOrders(): HasMany
    {
        return $this->hasMany(ShirtOrder::class);
    }

    public function exemptions(): HasMany
    {
        return $this->hasMany(Exemption::class);
    }
}
