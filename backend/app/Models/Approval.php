<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Approval extends Model
{
    protected $fillable = [
        'surat_id',
        'user_id',
        'role',
        'status',
        'catatan'
    ];

    // 🔥 RELASI KE SURAT
    public function surat()
    {
        return $this->belongsTo(\App\Models\Surat::class);
    }

    // 🔥 RELASI KE USER (OPSIONAL)
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}