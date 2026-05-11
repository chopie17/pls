<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;  // ← TAMBAHKAN INI!
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SuratController;
use App\Models\Kategori;
use App\Models\Tujuan;
use App\Models\User;
use App\Models\Approval;
use App\Models\Surat;

Route::get('/login', fn() => response()->json(['message' => 'Unauthenticated'], 401))->name('login');

// ========== AUTH (NO MIDDLEWARE) ==========
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// ========== PROTECTED ROUTES ==========
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/guru', function () {
    return User::where('role', 'guru')
               ->select('id', 'name', 'email', 'jabatan', 'nip')
               ->get();
    });


    // PROFILE
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/update-password', [AuthController::class, 'updatePassword']);
    Route::post('/upload-foto', [AuthController::class, 'uploadFoto']);
    Route::delete('/hapus-foto', [AuthController::class, 'hapusFoto']);

    // NOTIFICATIONS - Pindahin ke controller biar gak pusing
    Route::get('/notifications', function (Request $request) {
        $user = $request->user();

        if ($user->role === 'kepsek') {
            return Surat::with(['kategori'])
                ->where('tujuan_id', $user->id)
                ->where('status', 'menunggu')
                ->latest()
                ->get();
        }

        if ($user->role === 'wakepsek') {
            return Surat::with(['kategori'])
                ->where('jenis', 'keluar')
                ->where('status', 'menunggu')
                ->latest()
                ->get();
        }

        if ($user->role === 'admin') {
            return Surat::where('status', 'menunggu')
                ->latest()
                ->get();
        }

        return [];
    });

    // SURAT
    Route::apiResource('surat', SuratController::class);
    Route::post('/surat/{id}/approve', [SuratController::class, 'approve']);
    Route::post('/surat/{id}/reject', [SuratController::class, 'reject']);
    Route::put('/surat/{id}/mark-read', [SuratController::class, 'markAsRead']);

    // MASTER DATA
    Route::get('/penandatangan', [SuratController::class, 'getPenandatangan']);
    Route::get('/users', fn() => User::select('id', 'name', 'email', 'role', 'jabatan')->get());
    Route::get('/kategori', fn() => Kategori::all());
    Route::get('/tujuan', fn() => Tujuan::all());

    // ✅ TAMBAH: Endpoint wakepsek dengan nama bidang
    Route::get('/bidang', fn() => \App\Models\Bidang::select('id', 'nama')->orderBy('id')->get());
    Route::get('/wakepsek', function (Request $request) {
    $query = User::where('role', 'wakepsek')
                 ->select('users.id', 'users.name as nama', 'users.nip', 'users.bidang_id', 'users.jabatan', 'bidangs.nama as nama_bidang')
                 ->leftJoin('bidangs', 'users.bidang_id', '=', 'bidangs.id');
    
    if ($request->bidang_id) {
        $query->where('users.bidang_id', $request->bidang_id);
    }
    
    return response()->json($query->get());
});

    Route::get('/approval', function (Request $request) {  // ← TAMBAHKAN Request di sini juga
        return Approval::with(['surat.tujuan', 'surat.kategori'])
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->get();
    });
});

// TEST
Route::get('/test', fn() => response()->json(['message' => 'API running']));