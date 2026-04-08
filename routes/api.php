<?php

use App\Http\Controllers\ZohoAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MeetingApiController;



use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\MeetingSyncController;

Route::get('/user', function (Request $request) {
    return tap($request->user())->load('meetings');
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/user/meetings/sync', [MeetingSyncController::class, 'sync']);
});

Route::prefix('auth')->group(function () {
    Route::get('/zoho', [ZohoAuthController::class, 'redirectToZoho'])->name('auth.zoho');
    Route::get('/zoho/callback', [ZohoAuthController::class, 'handleCallback'])->name('auth.zoho.callback');
    
    Route::get('/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/google/callback', [GoogleAuthController::class, 'handleCallback'])->name('auth.google.callback');

    Route::post('/logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    })->middleware('auth:sanctum');
});

Route::get('/zoho/connect', [ZohoAuthController::class, 'redirectToZoho'])->name('zoho.connect');
Route::get('/zoho/callback', [ZohoAuthController::class, 'handleCallback']);
Route::post('/create-meeting', [MeetingApiController::class, 'createMeeting']);

// The {sessionKey} is a parameter you'll pass from your frontend or database
Route::put('/reschedule/{uid}', [MeetingApiController::class, 'reschedule']);

Route::get('/meetings', [MeetingApiController::class, 'meetings']);
Route::delete('/meetings/{meetingKey}', [MeetingApiController::class, 'cancel']);
Route::get('/meetings/{meetingKey}/participants', [MeetingApiController::class, 'participants']);
Route::get('/meetings/{meetingKey}/recording', [MeetingApiController::class, 'recording']);
Route::get('/recordings', [MeetingApiController::class, 'recordings']);
