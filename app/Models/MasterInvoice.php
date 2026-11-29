<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterInvoice extends Model
{
    protected $fillable = [
        'my_company_id',
        'load_id',
        'logistics_company_id',
        'bl',
        'carrier',
        'invoice',
        'date',
        'total_bunches',
        'total_fulls',
        'total_pieces',
        'total_stems',
        'total',
        'user_id',
        'updated_by',
        'coordination',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_bunches' => 'decimal:2',
            'total_fulls' => 'decimal:3',
            'total_pieces' => 'decimal:2',
            'total_stems' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function myCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function logisticsCompany(): BelongsTo
    {
        return $this->belongsTo(LogisticsCompany::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MasterInvoiceItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}