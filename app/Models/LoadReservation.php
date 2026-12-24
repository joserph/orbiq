<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoadReservation extends Model
{
    protected $fillable = [
        'load_id',
        'client_id',
        'reserved_pieces',
    ];

    protected function casts(): array
    {
        return [
            'reserved_pieces' => 'integer',
        ];
    }

    public function shipmentLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function getCoordinatedPiecesAttribute(): int
    {
        return (int) $this->shipmentLoad
            ->coordinations()
            ->where('client_id', $this->client_id)
            ->sum('pieces');
    }

    public function getPendingPiecesAttribute(): int
    {
        return max(
            0,
            $this->reserved_pieces - $this->coordinated_pieces
        );
    }

    public function getExcessPiecesAttribute(): int
    {
        return max(
            0,
            $this->coordinated_pieces - $this->reserved_pieces
        );
    }

    public function getProgressPercentageAttribute(): float
    {
        if ($this->reserved_pieces <= 0) {
            return 0;
        }

        return round(
            ($this->coordinated_pieces / $this->reserved_pieces) * 100,
            2
        );
    }

}
