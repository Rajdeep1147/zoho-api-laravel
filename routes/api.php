<?php

use App\Http\Controllers\ZohoAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MeetingApiController;



Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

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
