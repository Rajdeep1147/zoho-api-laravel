<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\GoogleCalendarService;
use App\Models\User;

class GoogleAuthController extends Controller
{
    protected $googleService;

    public function __construct(GoogleCalendarService $googleService)
    {
        $this->googleService = $googleService;
    }

    public function redirectToGoogle(Request $request)
    {
        $state = $request->get('state', 'login');
        return response()->json([
            'url' => $this->googleService->getAuthUrl($state)
        ]);
    }

    public function handleCallback(Request $request)
    {
        $code = $request->get('code');
        
        if (!$code) {
             return response()->json(['error' => 'Authorization code not provided'], 400);
        }

        try {
            $tokens = $this->googleService->handleCallback($code);
            $userInfo = $this->googleService->getUserInfo($tokens['access_token']);

            if (!isset($userInfo['email'])) {
                return response()->json(['error' => 'Failed to retrieve email from Google'], 400);
            }

            // Find or associate user. If the user is already logged in (via Sanctum), 
            // we might want to attach this Google account to their existing User model.
            // For now, we'll mimic Zoho logic: find or create by email.
            $user = User::where('email', $userInfo['email'])->first();

            if (!$user) {
                // If user doesn't exist, create them
                $user = User::create([
                    'name' => $userInfo['name'] ?? 'Google User',
                    'email' => $userInfo['email'],
                    'google_id' => $userInfo['id'],
                    'avatar' => $userInfo['picture'] ?? null,
                ]);
            } else {
                 // Update mostly if they started via Zoho but now link Google
                 $user->update([
                     'google_id' => $userInfo['id'],
                     'avatar' => $user->avatar ?? ($userInfo['picture'] ?? null)
                 ]);
            }

            // Always update tokens
            $updateData = [
                'google_access_token' => $tokens['access_token'],
            ];
            
            if (isset($tokens['refresh_token'])) {
                $updateData['google_refresh_token'] = $tokens['refresh_token'];
            }

            $user->update($updateData);

            // Issue Sanctum token
            $token = $user->createToken('google-login')->plainTextToken;

            return response()->json([
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
