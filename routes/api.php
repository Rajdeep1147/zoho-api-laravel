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
