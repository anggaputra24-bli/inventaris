<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    public const IN = 'in';
    public const OUT = 'out';

    protected $fillable = ['item_id', 'user_id', 'type', 'quantity', 'date', 'note'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return $this->type === self::IN ? 'Masuk' : 'Keluar';
    }

    /**
     * Filter riwayat transaksi: jenis, barang, dan rentang tanggal.
     * Dipakai bersama oleh halaman riwayat dan fitur export.
     *
     * @param  array{type?: ?string, item?: mixed, from?: ?string, to?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['type'] ?? null),
                fn (Builder $q) => $q->where('type', $filters['type']))
            ->when(filled($filters['item'] ?? null),
                fn (Builder $q) => $q->where('item_id', (int) $filters['item']))
            ->when(filled($filters['from'] ?? null),
                fn (Builder $q) => $q->whereDate('date', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null),
                fn (Builder $q) => $q->whereDate('date', '<=', $filters['to']));
    }
}
