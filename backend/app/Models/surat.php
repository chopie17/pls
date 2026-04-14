<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class surat extends Model
{
    protected $table = 'surats';

    protected $fillable = [
        'perihal',
        'nomor_surat',
        'kategori',
        'kategori_id',
        'jenis',
        'ditujukan_kepada',
        'tujuan_id',
        'status',
        'tanggal_dibuat',
        'nama_acara',
        'hari',
        'waktu',
        'tanggal_acara',
        'agenda',
        'penerima',
        'penyelenggara',
        'tempat',
        'penandatangan',
        'jenis_ttd',
        'file'
    ];

     public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    // 🔥 RELASI KE TUJUAN
    public function tujuan()
    {
        return $this->belongsTo(Tujuan::class);
    }

}
