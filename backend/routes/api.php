<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Kategori;
use App\Models\Tujuan;
use App\Models\User;
use App\Http\Controllers\Api\SuratController;
use Illuminate\Support\Facades\Auth;
use App\Models\Approval;


Route::middleware('auth:sanctum')->get('/approval', function (Request $request) {
    return Approval::with('surat')
        ->where('user_id', $request->user()->id)
        ->get();
});

// 🔐 AUTH LOGIN
Route::post('/login', function (Request $request) {

    if (!Auth::attempt($request->only('email', 'password'))) {
        return response()->json(['message' => 'Login gagal'], 401);
    }

    $user = Auth::user();

    // 🔥 PENTING: revoke token lama (biar ga bentrok)
    $user->tokens()->delete();

    $token = $user->createToken('token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $user
    ]);
});

// 🔐 PROTECTED ROUTES
Route::middleware('auth:sanctum')->group(function () {

    // PROFILE (FIXED)
    Route::get('/profile', function (Request $request) {
        return response()->json($request->user());
    });

    // UPDATE PASSWORD
    Route::post('/update-password', function (Request $request) {
        $request->validate([
            'password' => 'required|min:6'
        ]);

        $user = $request->user();
        $user->password = bcrypt($request->password);
        $user->save();

        return response()->json([
            'message' => 'Password berhasil diubah'
        ]);
    });

    // SURAT (PROTECTED)
    Route::apiResource('surat', SuratController::class);

    // APPROVAL ROUTES
    Route::post('/surat/{id}/approve', [SuratController::class, 'approve']);
    Route::post('/surat/{id}/reject', [SuratController::class, 'reject']);

    // MASTER DATA
    Route::get('/kategori', fn() => Kategori::all());
    Route::get('/tujuan', fn() => Tujuan::all());
});

Route::middleware('auth:sanctum')->get('/debug-user', function (\Illuminate\Http\Request $request) {
    return [
        'user' => $request->user(),
        'id' => optional($request->user())->id
    ];
});

// TEST
Route::get('/test', function () {
    return response()->json([
        'message' => 'ini lawak'
    ]);
});