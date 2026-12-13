<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property-read int $spent
 * @property-read int $progress
 * @property-read float $raw_progress
 * @property-read int $remaining_budget
 * @property-read bool $is_over_budget
 */
class Project extends Model
{
    use LogsActivity;

    protected $fillable = [
        'nama_proyek', 'kategori_proyek', 'deskripsi', 'pagu_anggaran', 'tanggal_mulai',
        'tanggal_selesai', 'project_lead_id', 'departemen', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date', 'tanggal_selesai' => 'date',
            'pagu_anggaran' => 'integer', 'departemen' => 'array',
        ];
    }

    /**
     * Audit trail perubahan proyek (anggaran, status, dsb).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama_proyek', 'kategori_proyek', 'pagu_anggaran', 'status', 'project_lead_id', 'tanggal_mulai', 'tanggal_selesai'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('proyek');
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'proyek_id');
    }

    /**
     * Transaksi kas keluar yang sudah sukses dan dihitung sebagai penyerapan proyek.
     *
     * @return HasMany<Transaction, $this>
     */
    public function successfulExpenses(): HasMany
    {
        return $this->hasMany(Transaction::class, 'proyek_id')
            ->where('tipe', 'keluar')
            ->where('status', 'Sukses');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function projectLead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_lead_id');
    }

    /**
     * Total realisasi belanja proyek. Diisi oleh subquery withSum(), bernilai 0
     * jika proyek dimuat tanpa subquery tersebut.
     */
    protected function spent(): Attribute
    {
        return Attribute::get(fn (): int => (int) ($this->attributes['spent'] ?? 0));
    }

    /**
     * Persentase realisasi anggaran proyek (0-100).
     */
    protected function progress(): Attribute
    {
        return Attribute::get(fn (): int => $this->pagu_anggaran > 0
            ? (int) min(100, max(0, round($this->raw_progress)))
            : 0);
    }

    /**
     * Persentase aktual sebelum dibatasi untuk progress bar.
     */
    protected function rawProgress(): Attribute
    {
        return Attribute::get(fn (): float => $this->pagu_anggaran > 0
            ? round(($this->spent / $this->pagu_anggaran) * 100, 1)
            : 0.0);
    }

    /**
     * Sisa anggaran tidak boleh negatif meskipun penyerapan melewati pagu.
     */
    protected function remainingBudget(): Attribute
    {
        return Attribute::get(fn (): int => max(0, $this->pagu_anggaran - $this->spent));
    }

    /**
     * Penanda untuk menampilkan status melewati pagu secara eksplisit.
     */
    protected function isOverBudget(): Attribute
    {
        return Attribute::get(fn (): bool => $this->spent > $this->pagu_anggaran);
    }
}
