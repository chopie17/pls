<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Surat extends Model
{
    protected $table = 'surats';

    protected $fillable = [
        'perihal',
        'nomor_surat',
        'kategori_id',
        'jenis',
        'tujuan_id',
        'bidang_id',
        'status',
        'tanggal_dibuat',
        'created_by',
        'file',
        // Surat Undangan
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
        // Surat Informasi / Pengumuman
        'judul_pengumuman',
        'isi_informasi',
        'tanggal_mulai',
        'tanggal_selesai',
        // 🔥 SURAT MUTASI (TAMBAHKAN INI)
        'nama_pegawai',
        'nip_pegawai',
        'mapel_lama',
        'mapel_baru',
        'sekolah_tujuan',
        'alamat_sekolah_tujuan',
        'nomor_sk',
        'tmt',
        'read_at',
        'tujuan_type',
        'guru_id',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function tujuan()
    {
        return $this->belongsTo(Tujuan::class);
    }

    public function approvals()
    {
        return $this->hasMany(Approval::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reads()
    {
        return $this->hasMany(SuratRead::class);
    }

    public function isReadByUser($userId)
    {
        return $this->reads()->where('user_id', $userId)->exists();
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
}