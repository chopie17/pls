<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Kategori;
use App\Models\surat;
use App\Models\Tujuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SuratController extends Controller
{
    private function generateNomorSurat(): string
    {
        $nextNumber = Surat::query()
            ->get(['nomor_surat'])
            ->map(fn ($item) => (int) $item->nomor_surat)
            ->max() + 1;

        return str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
    $query = Surat::with(['kategori', 'tujuan']);

    // filter jenis
    if ($request->jenis) {
        $query->where('jenis', $request->jenis);
    }

    // filter kategori
    if ($request->kategori_id) {
        $query->where('kategori_id', $request->kategori_id);
    }

    // filter tujuan
    if ($request->tujuan_id) {
        $query->where('tujuan_id', $request->tujuan_id);
    }

    return response()->json($query->get());
    }   

    public function store(Request $request)
{
    try {
        $nomorSurat = $request->filled('nomor_surat')
            ? str_pad((string) ((int) $request->nomor_surat), 3, '0', STR_PAD_LEFT)
            : $this->generateNomorSurat();

        $payload = [
            'nomor_surat' => $nomorSurat,
            'perihal' => $request->perihal,
            'tanggal_dibuat' => $request->tanggal_dibuat ?? now(),
            'jenis' => $request->jenis ?? 'masuk',
            'status' => 'menunggu',
            'created_by' => $request->user()->id,
        ];

        if (Schema::hasColumn('surats', 'kategori_id')) {
            $payload['kategori_id'] = $request->filled('kategori_id') ? (int) $request->kategori_id : null;
        }

        if (Schema::hasColumn('surats', 'kategori')) {
            $payload['kategori'] = $request->filled('kategori_id')
                ? optional(Kategori::find((int) $request->kategori_id))->nama
                : null;
        }

        if (Schema::hasColumn('surats', 'tujuan_id')) {
            $payload['tujuan_id'] = $request->filled('tujuan_id') ? (int) $request->tujuan_id : null;
        }

        if (Schema::hasColumn('surats', 'ditujukan_kepada')) {
            $payload['ditujukan_kepada'] = $request->filled('tujuan_id')
                ? optional(Tujuan::find((int) $request->tujuan_id))->nama
                : null;
        }

        if (Schema::hasColumn('surats', 'file') && $request->hasFile('file')) {
            $payload['file'] = $request->file('file')->store('surat', 'public');
        }

        if (Schema::hasColumn('surats', 'nama_acara')) {
            $payload['nama_acara'] = $request->nama_acara;
        }
        if (Schema::hasColumn('surats', 'hari')) {
            $payload['hari'] = $request->hari;
        }
        if (Schema::hasColumn('surats', 'waktu')) {
            $payload['waktu'] = $request->waktu;
        }
        if (Schema::hasColumn('surats', 'tanggal_acara')) {
            $payload['tanggal_acara'] = $request->tanggal_acara;
        }
        if (Schema::hasColumn('surats', 'agenda')) {
            $payload['agenda'] = $request->agenda;
        }
        if (Schema::hasColumn('surats', 'penerima')) {
            $payload['penerima'] = $request->penerima;
        }
        if (Schema::hasColumn('surats', 'penyelenggara')) {
            $payload['penyelenggara'] = $request->penyelenggara;
        }
        if (Schema::hasColumn('surats', 'tempat')) {
            $payload['tempat'] = $request->tempat;
        }
        if (Schema::hasColumn('surats', 'penandatangan')) {
            $payload['penandatangan'] = $request->penandatangan;
        }
        if (Schema::hasColumn('surats', 'jenis_ttd')) {
            $payload['jenis_ttd'] = $request->jenis_ttd;
        }

        // 🔥 SIMPAN SURAT
        $surat = Surat::create($payload);

        // =========================
        // 🔥 TAMBAHAN APPROVAL SYSTEM
        // =========================
        $wakepsek = \App\Models\User::where('role', 'wakepsek')->first();
        $kepsek = \App\Models\User::where('role', 'kepsek')->first();

        if ($wakepsek) {
            \App\Models\Approval::create([
                'surat_id' => $surat->id,
                'user_id' => $wakepsek->id,
                'role' => 'wakepsek',
                'status' => 'pending'
            ]);
        }

        if ($kepsek) {
            \App\Models\Approval::create([
                'surat_id' => $surat->id,
                'user_id' => $kepsek->id,
                'role' => 'kepsek',
                'status' => 'pending'
            ]);
        }

        // 🔥 UPDATE STATUS SURAT
        $surat->status = 'menunggu';
        $surat->save();

        return response()->json([
            'success' => true,
            'message' => 'Surat berhasil dibuat & dikirim ke approval'
        ]);

    } catch (\Throwable $e) {
        Log::error('surat.store.failed', [
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

    public function update(Request $request, $id)
    {
        $surat = Surat::findOrFail($id);
        $surat->update($request->all());

        return $surat;
    }

    public function destroy($id)
    {
        Surat::destroy($id);
        return ['message' => 'deleted'];
    }

    // 🔥 APPROVE SURAT
    public function approve(Request $request, $id)
    {
        try {
            $surat = Surat::findOrFail($id);
            $user = $request->user();
            
            // Update approval record
            $approval = Approval::where('surat_id', $id)
                ->where('user_id', $user->id)
                ->first();
            
            if (!$approval) {
                return response()->json([
                    'message' => 'Approval record tidak ditemukan'
                ], 404);
            }
            
            $approval->update(['status' => 'approved']);
            
            // Logic status surat berdasarkan role
            if ($user->role === 'wakepsek') {
                $surat->update(['status' => 'disetujui_wakepsek']);
            } elseif ($user->role === 'kepsek') {
                // Cek apakah wakepsek sudah approve
                $wakepsekApproval = Approval::where('surat_id', $id)
                    ->where('role', 'wakepsek')
                    ->where('status', 'approved')
                    ->first();
                
                if ($wakepsekApproval) {
                    $surat->update(['status' => 'disetujui']);
                } else {
                    $surat->update(['status' => 'disetujui_wakepsek']); // fallback
                }
            }
            
            return response()->json([
                'message' => 'Surat berhasil disetujui',
                'surat' => $surat
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal approve surat: ' . $e->getMessage()
            ], 500);
        }
    }

    // 🔥 REJECT SURAT
    public function reject(Request $request, $id)
    {
        try {
            $surat = Surat::findOrFail($id);
            
            // Update status surat
            $surat->update(['status' => 'ditolak']);
            
            // Update approval record
            $approval = Approval::where('surat_id', $id)
                ->where('user_id', $request->user()->id)
                ->first();
            
            if ($approval) {
                $approval->update([
                    'status' => 'rejected',
                    'catatan' => $request->catatan ?? null
                ]);
            }
            
            return response()->json([
                'message' => 'Surat berhasil ditolak',
                'surat' => $surat
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal reject surat: ' . $e->getMessage()
            ], 500);
        }
    }
}

