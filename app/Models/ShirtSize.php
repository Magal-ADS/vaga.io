<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ShirtSizeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShirtSize extends Model
{
    /** @use HasFactory<ShirtSizeFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function shirtOrders(): HasMany
    {
        return $this->hasMany(ShirtOrder::class);
    }
}
