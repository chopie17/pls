<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Kategori;
use App\Models\Surat;
use App\Models\Tujuan;
use App\Models\SuratRead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SuratController extends Controller
{
    private function generateNomorSurat(): string
    {
        $nextNumber = Surat::max('nomor_surat') + 1;
        return str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    // =========================
    // 🔥 GET DATA (FILTER ROLE)
    // =========================
public function index(Request $request)
{
    $user = $request->user();

    $query = Surat::with(['kategori', 'tujuan', 'approvals.user', 'guru']);

    if ($request->jenis) {
        $query->where('jenis', $request->jenis);
    }

    if ($request->kategori_id) {
        $query->where('kategori_id', $request->kategori_id);
    }

    // 🔥 FILTER BERDASARKAN ROLE
    if ($user->role === 'admin') {
        // Admin lihat semua
    }
    elseif ($user->role === 'wakepsek') {
    if ($request->view === 'all') {
        $query->where('jenis', 'keluar')
              ->where('bidang_id', $user->bidang_id)
              ->whereIn('status', ['menunggu', 'disetujui_wakepsek', 'disetujui', 'ditolak']);
    } elseif ($request->view === 'rekap') { // ← tambah ini
        $query->where('jenis', 'keluar')
              ->where('bidang_id', $user->bidang_id)
              ->whereIn('status', ['menunggu', 'disetujui_wakepsek', 'disetujui', 'ditolak']);
    } else {
        $query->where('jenis', 'keluar')
              ->where('bidang_id', $user->bidang_id)
              ->where('status', 'menunggu');
    }
}
    elseif ($user->role === 'kepsek') {
        $query->where(function($q) {
            // Surat Masuk (menunggu atau disetujui)
            $q->where(function($sub) {
                $sub->where('jenis', 'masuk')
                    ->whereIn('status', ['menunggu', 'disetujui']);
            });
            // Surat Keluar yang sudah disetujui wakepsek (perlu approve)
            $q->orWhere(function($sub) {
                $sub->where('jenis', 'keluar')
                    ->where('status', 'disetujui_wakepsek');
            });
            // 🔥 TAMBAHKAN: Surat Keluar yang sudah disetujui kepsek (tetap tampil)
            $q->orWhere(function($sub) {
                $sub->where('jenis', 'keluar')
                    ->where('status', 'disetujui');
            });
        });
    }
    elseif ($user->role === 'guru') {
    $query->where(function($q) use ($user) {
        // Surat masuk khusus yang ditujukan ke guru ini
        $q->where(function($sub) use ($user) {
            $sub->where('jenis', 'masuk')
                ->where('tujuan_type', 'khusus')
                ->where('guru_id', $user->id);
        });
        // Surat keluar yang disetujui (sama kayak ortu/user)
        $q->orWhere(function($sub) {
            $sub->where('jenis', 'keluar')
                ->where('tujuan_id', 6) // sesuaikan tujuan_id untuk guru
                ->where('status', 'disetujui');
        });
    });
}
    elseif ($user->role === 'ortu') {
    $query->where(function($q) {
        $q->where(function($sub) {
            $sub->where('jenis', 'masuk')
                ->where('status', 'disetujui')
                ->where(function($s) {
                    // Exclude surat masuk khusus guru
                    $s->where('tujuan_type', 'general')
                      ->orWhereNull('tujuan_type');
                });
        });
        $q->orWhere(function($sub) {
            $sub->where('jenis', 'keluar')
                ->whereIn('tujuan_id', [3, 4])
                ->where('status', 'disetujui');
        });
    });
}
    elseif ($user->role === 'user') {
        $query->where(function($q) {
            $q->where(function($sub) {
                $sub->where('jenis', 'masuk')->where('status', 'disetujui');
            });
            $q->orWhere(function($sub) {
                $sub->where('jenis', 'keluar')
                    ->where('tujuan_id', 3)
                    ->where('status', 'disetujui');
            });
        });
    }
    else {
        $query->where('created_by', $user->id);
    }
    

    $surats = $query->orderBy('created_at', 'desc')->get();

    foreach ($surats as $surat) {
        $surat->is_read = SuratRead::where('surat_id', $surat->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    return response()->json($surats);
}

    // =========================
    // 🔥 SHOW SINGLE SURAT
    // =========================
    public function show($id)
    {
        $surat = Surat::with(['kategori', 'tujuan', 'approvals.user', 'guru'])->findOrFail($id);
        return response()->json($surat);
    }

    // =========================
    // 🔥 STORE SURAT
    // =========================
    public function store(Request $request)
    {
        try {
            $nomorSurat = $request->filled('nomor_surat')
                ? str_pad((string) ((int) $request->nomor_surat), 3, '0', STR_PAD_LEFT)
                : $this->generateNomorSurat();

            $surat = Surat::create([
                'nomor_surat' => $nomorSurat,
                'perihal' => $request->perihal,
                'tanggal_dibuat' => $request->tanggal_dibuat ?? date('Y-m-d'),
                'jenis' => $request->jenis ?? 'keluar',
                'status' => 'menunggu',
                'created_by' => $request->user()->id,
                'kategori_id' => $request->kategori_id,
                'tujuan_id' => $request->tujuan_id,
                'nama_acara' => $request->nama_acara,
                'hari' => $request->hari,
                'waktu' => $request->waktu,
                'tanggal_acara' => $request->tanggal_acara,
                'agenda' => $request->agenda,
                'penerima' => $request->penerima,
                'penyelenggara' => $request->penyelenggara,
                'tempat' => $request->tempat,
                'penandatangan' => $request->penandatangan,
                'jenis_ttd' => $request->jenis_ttd ?? 'basah',
                'judul_pengumuman' => $request->judul_pengumuman,
                'isi_informasi' => $request->isi_informasi,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'nama_pegawai' => $request->nama_pegawai,
                'nip_pegawai' => $request->nip_pegawai,
                'mapel_lama' => $request->mapel_lama,
                'mapel_baru' => $request->mapel_baru,
                'sekolah_tujuan' => $request->sekolah_tujuan,
                'alamat_sekolah_tujuan' => $request->alamat_sekolah_tujuan,
                'nomor_sk' => $request->nomor_sk,
                'tmt' => $request->tmt,
                'bidang_id' => $request->bidang_id,
                'tujuan_type' => $request->tujuan_type ?? 'general',
                'guru_id' => $request->guru_id,
            ]);

            // Upload file
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $file->getClientOriginalExtension();
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $originalName) . '.' . $extension;
                $folder = $surat->jenis === 'masuk' ? 'surat_masuk' : 'surat_keluar';
                $path = $file->storeAs($folder, $filename, 'public');
                $surat->update(['file' => $path]);
            }

            // 🔥 APPROVAL LOGIC
            $wakepsek = User::where('role', 'wakepsek')
                ->where('bidang_id', $surat->bidang_id)
                ->first();

                if ($wakepsek) {
                    $surat->update([
                        'penandatangan' => $wakepsek->name . ' - ' . ($wakepsek->jabatan ?? 'Wakil Kepala Sekolah') . '||' . ($wakepsek->nip ?? '-')
                    ]);
                }

            $kepsek = User::where('role', 'kepsek')->first();

            if ($surat->jenis === 'masuk') {
                if ($surat->tujuan_type === 'khusus' && $surat->guru_id) {
                    // Langsung ke guru, skip kepsek
                    $surat->update(['status' => 'disetujui']); // langsung disetujui / atau buat status baru
                    // TIDAK buat approval kepsek
                } else {
                    // General → approval ke kepsek
                    if ($kepsek) {
                        Approval::create([
                            'surat_id' => $surat->id,
                            'user_id' => $kepsek->id,
                            'role' => 'kepsek',
                            'status' => 'pending'
                        ]);
                    }
                }
            } else {
                // SURAT KELUAR → approval ke WAKEPSEK dulu
                if ($wakepsek) {
                    Approval::create([
                        'surat_id' => $surat->id,
                        'user_id' => $wakepsek->id,
                        'role' => 'wakepsek',
                        'status' => 'pending'
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Surat berhasil dibuat',
                'data' => $surat
            ]);

        } catch (\Throwable $e) {
            Log::error('Store surat error: ' . $e->getMessage());
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // =========================
    // 🔥 UPDATE SURAT
    // =========================
    public function update(Request $request, $id)
    {
        $surat = Surat::findOrFail($id);
        
        $surat->update($request->only([
            'nomor_surat', 'perihal', 'kategori_id', 'tujuan_id', 'tanggal_dibuat',
            'nama_acara', 'hari', 'waktu', 'tanggal_acara', 'agenda', 'penerima',
            'penyelenggara', 'tempat', 'penandatangan', 'jenis_ttd',
            'judul_pengumuman', 'isi_informasi', 'tanggal_mulai', 'tanggal_selesai',
            'nama_pegawai', 'nip_pegawai', 'mapel_lama', 'mapel_baru',
            'sekolah_tujuan', 'alamat_sekolah_tujuan', 'nomor_sk', 'tmt','bidang_id'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Surat berhasil diupdate'
        ]);
    }

    // =========================
    // 🔥 DELETE SURAT
    // =========================
    public function destroy($id)
    {
        $surat = Surat::findOrFail($id);
        
        if ($surat->file && Storage::disk('public')->exists($surat->file)) {
            Storage::disk('public')->delete($surat->file);
        }
        
        $surat->delete();
        
        return response()->json(['message' => 'Surat berhasil dihapus']);
    }

    // =========================
    // 🔥 APPROVE
    // =========================
    public function approve(Request $request, $id)
    {
        try {
            $user = $request->user();
            $surat = Surat::findOrFail($id);

            Log::info('Approve attempt', [
                'surat_id' => $id,
                'user_role' => $user->role,
                'surat_jenis' => $surat->jenis,
                'current_status' => $surat->status
            ]);

            // Cari approval berdasarkan role user
            $approval = Approval::where('surat_id', $id)
                ->where('role', $user->role)
                ->first();

            if (!$approval) {
                return response()->json(['message' => 'Tidak ada akses untuk menyetujui surat ini'], 403);
            }

            if ($approval->status !== 'pending') {
                return response()->json(['message' => 'Surat sudah diproses sebelumnya'], 400);
            }

            // Update approval
            $approval->update(['status' => 'approved']);

            // 🔥 UPDATE STATUS SURAT BERDASARKAN JENIS DAN ROLE
            if ($surat->jenis === 'masuk') {
                // SURAT MASUK → langsung disetujui oleh kepsek
                if ($user->role === 'kepsek') {
                    $surat->update(['status' => 'disetujui']);
                }
            } else {
                // SURAT KELUAR
                if ($user->role === 'wakepsek') {
                    // Wakepsek approve → status jadi disetujui_wakepsek
                    $surat->update(['status' => 'disetujui_wakepsek']);
                    
                    // Buat approval untuk Kepsek
                    $kepsek = User::where('role', 'kepsek')->first();
                    if ($kepsek) {
                        $existingKepsek = Approval::where('surat_id', $id)
                            ->where('role', 'kepsek')
                            ->first();
                        
                        if (!$existingKepsek) {
                            Approval::create([
                                'surat_id' => $surat->id,
                                'user_id' => $kepsek->id,
                                'role' => 'kepsek',
                                'status' => 'pending'
                            ]);
                        }
                    }
                } 
                elseif ($user->role === 'kepsek') {
                    // Kepsek approve surat keluar yang sudah disetujui wakepsek
                    $surat->update(['status' => 'disetujui']);
                }
            }

            Log::info('Approve success', [
                'surat_id' => $id,
                'new_status' => $surat->status
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Surat berhasil disetujui',
                'data' => $surat->fresh(['kategori', 'tujuan', 'approvals'])
            ]);

        } catch (\Exception $e) {
            Log::error('Approve error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    // =========================
    // 🔥 REJECT
    // =========================
    public function reject(Request $request, $id)
    {
        try {
            $user = $request->user();
            $surat = Surat::findOrFail($id);

            $approval = Approval::where('surat_id', $id)
                ->where('role', $user->role)
                ->first();

            if (!$approval) {
                return response()->json(['message' => 'Tidak ada akses untuk menolak surat ini'], 403);
            }

            if ($approval->status !== 'pending') {
                return response()->json(['message' => 'Surat sudah diproses sebelumnya'], 400);
            }

            $catatan = $request->catatan;
            
            $approval->update([
                'status' => 'rejected',
                'catatan' => $catatan
            ]);

            $surat->update([
                'status' => 'ditolak',
                'catatan_penolakan' => $catatan
            ]);

            Log::info('Reject success', ['surat_id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Surat ditolak',
                'data' => $surat->fresh(['kategori', 'tujuan', 'approvals'])
            ]);

        } catch (\Exception $e) {
            Log::error('Reject error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    // =========================
    // 🔥 GET PENANDATANGAN
    // =========================
    public function getPenandatangan()
    {
        $kepsek = User::where('role', 'kepsek')->first();
        $waka = User::where('role', 'wakepsek')->first();
        
        return response()->json([
            'kepsek' => [
                'nama' => $kepsek->name ?? 'Kepala Sekolah',
                'nip' => $kepsek->nip ?? '-'
            ],
            'waka' => [
                'nama' => $waka->name ?? 'Waka Kesiswaan',
                'nip' => $waka->nip ?? '-'
            ]
        ]);
    }

    public function markAsRead($id, Request $request)
{
    try {
        $user = $request->user();
        $surat = Surat::findOrFail($id);
        
        // Cek apakah udah pernah dibaca oleh user ini
        $exists = SuratRead::where('surat_id', $id)
            ->where('user_id', $user->id)
            ->exists();
        
        if (!$exists) {
            SuratRead::create([
                'surat_id' => $id,
                'user_id' => $user->id,
                'read_at' => now()
            ]);
        }
        
        return response()->json([
            'success' => true,
            'is_read' => true
        ]);
        
    } catch (\Exception $e) {
        \Log::error('markAsRead error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

}