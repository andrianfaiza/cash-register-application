<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = [
        'user_id', 'bahasa', 'mata_uang', 'format_tanggal', 'mode_tampilan', 'notif_email', 'notif_sistem',
    ];

    protected function casts(): array
    {
        return ['notif_email' => 'boolean', 'notif_sistem' => 'boolean'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
