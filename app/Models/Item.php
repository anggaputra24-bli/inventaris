<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'category_id', 'unit', 'min_stock', 'location', 'description',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'min_stock' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    /** Barang yang stoknya di bawah atau sama dengan stok minimum. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    /**
     * Filter daftar barang: pencarian nama/kode, kategori, dan stok menipis.
     *
     * Dipakai bersama oleh halaman daftar dan fitur export. Kalau logikanya
     * disalin ke dua tempat, cepat atau lambat keduanya akan berbeda dan
     * hasil export tidak lagi sama dengan yang dilihat di layar.
     *
     * @param  array{q?: ?string, category?: mixed, low?: mixed}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['q'] ?? null), function (Builder $q) use ($filters) {
                $term = trim((string) $filters['q']);
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%"));
            })
            ->when(filled($filters['category'] ?? null),
                fn (Builder $q) => $q->where('category_id', (int) $filters['category']))
            ->when(filter_var($filters['low'] ?? false, FILTER_VALIDATE_BOOLEAN),
                fn (Builder $q) => $q->lowStock());
    }

    /**
     * Satu-satunya cara mengubah stok: lewat transaksi masuk/keluar.
     * Dibungkus DB transaction + lock supaya aman kalau diinput bersamaan.
     */
    public function recordTransaction(string $type, int $quantity, User $user, ?string $date = null, ?string $note = null): StockTransaction
    {
        return DB::transaction(function () use ($type, $quantity, $user, $date, $note) {
            $item = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($type === StockTransaction::OUT && $quantity > $item->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok {$item->name} tidak cukup (tersisa {$item->stock} {$item->unit}).",
                ]);
            }

            $item->stock += $type === StockTransaction::IN ? $quantity : -$quantity;
            $item->save();
            $this->stock = $item->stock;

            return $item->transactions()->create([
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $quantity,
                'date' => $date ?? now()->toDateString(),
                'note' => $note,
            ]);
        });
    }
}
