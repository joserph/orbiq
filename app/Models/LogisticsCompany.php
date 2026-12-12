<?php

namespace App\Models;

use App\Traits\HasUserAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Nnjeim\World\Models\City;
use Nnjeim\World\Models\Country;
use Nnjeim\World\Models\State;

class LogisticsCompany extends Model
{
    use HasFactory;
    use HasUserAudit;

    protected $fillable = [
        'name',
        'trade_name',
        'company_type',
        'web',
        'ruc',
        'address',
        'contact_email',
        'contact_phone',
        'country_id',
        'state_id',
        'city_id',
        'logo',
        'emails',
        'phones',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'emails' => 'array',
            'phones' => 'array',
            'status' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Location Relationships
    |--------------------------------------------------------------------------
    */

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function flights(): HasMany
    {
        return $this->hasMany(Flight::class);
    }

    // En el modelo
    public function getPhonesArrayAttribute()
    {
        return json_decode($this->phones, true) ?? [];
    }
}
