<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterInvoiceItem extends Model
{
    protected $fillable = [
        'master_invoice_id',
        'client_id',
        'farm_id',
        'load_id',
        'flower_variety_id',
        'hawb',
        'pieces',
        'fb',
        'hb',
        'qb',
        'eb',
        'db',
        'stems',
        'price',
        'bunches',
        'fulls',
        'total',
        'user_id',
        'updated_by',
        'stems_p_bunches',
        'fa_cl_de',
        'client_confirmation_id',
    ];

    protected function casts(): array
    {
        return [
            'pieces' => 'integer',
            'fb' => 'integer',
            'hb' => 'integer',
            'qb' => 'integer',
            'eb' => 'integer',
            'db' => 'integer',
            // 'stems' => 'decimal:2',
            'price' => 'decimal:4',
            // 'bunches' => 'decimal:2',
            'fulls' => 'decimal:4',
            'total' => 'decimal:2',
            // 'stems_p_bunches' => 'decimal:2',
        ];
    }

    public function masterInvoice(): BelongsTo
    {
        return $this->belongsTo(MasterInvoice::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function shipmentLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function flowerVariety(): BelongsTo
    {
        return $this->belongsTo(FlowerVariety::class);
    }

    public function clientConfirmation(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_confirmation_id');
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