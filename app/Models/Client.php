<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'name',
        'company',
        'email',
        'phone',
        'address',
        'vat_number',
        'notes',
    ];

    /** Name for lists and pickers — the company when no contact name is set. */
    public function getDisplayNameAttribute(): string
    {
        return (string) ($this->name ?: $this->company ?: '—');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
