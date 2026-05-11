<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratRead extends Model
{
    protected $table = 'surat_reads';
    public $timestamps = false;
    
    protected $fillable = ['surat_id', 'user_id', 'read_at'];
    
    protected $casts = [
        'read_at' => 'datetime',
    ];
    
    public function surat()
    {
        return $this->belongsTo(Surat::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}