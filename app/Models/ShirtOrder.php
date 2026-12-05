<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ShirtModel;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ShirtOrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShirtOrder extends Model
{
    /** @use HasFactory<ShirtOrderFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn (Builder $orders) => $orders->whereNull('registration_id')
            ->orWhereHas('registration', fn (Builder $registrations) => $registrations->active()));
    }

    protected function casts(): array
    {
        return [
            'model' => ShirtModel::class,
            'quantity' => 'integer',
            'total_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'privacy_accepted_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(ShirtSize::class, 'shirt_size_id')->withTrashed();
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
