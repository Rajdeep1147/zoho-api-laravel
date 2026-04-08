<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Services\ZohoMeetingService;

class ZohoAuthController extends Controller
{
    protected $zohoService;

    public function __construct(ZohoMeetingService $zohoService)
    {
        $this->zohoService = $zohoService;
    }

    public function redirectToZoho(Request $request)
    {
        $region = config('services.zoho.region', 'com');
        $authBaseUrl = ($region === 'in') ? 'https://accounts.zoho.in' : 'https://accounts.zoho.com';

        // Add AaaServer.profile.READ for user login if not present
        $baseScopes = env('ZOHO_MEETING_SCOPE', 'ZohoMeeting.meeting.ALL');
        if (!str_contains($baseScopes, 'AaaServer.profile.READ')) {
            $baseScopes .= ',AaaServer.profile.READ';
        }

        $scope = str_replace(',', ' ', $baseScopes);

        $query = http_build_query([
            'client_id' => env('ZOHO_CLIENT_ID'),
            'response_type' => 'code',
            'scope' => $scope,
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $request->get('state', 'login') // Use state to distinguish intent
        ]);

        return response()->json([
            'url' => "$authBaseUrl/oauth/v2/auth?$query"
        ]);
    }

    public function handleCallback(Request $request)
    {
        $code = $request->get('code');
        $state = $request->get('state');
        $region = config('services.zoho.region', 'com');
        $authBaseUrl = ($region === 'in') ? 'https://accounts.zoho.in' : 'https://accounts.zoho.com';

        $response = Http::asForm()->post("$authBaseUrl/oauth/v2/token", [
            'code' => $code,
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'grant_type' => 'authorization_code',
        ]);

        $tokens = $response->json();

        if (isset($tokens['error'])) {
            return response()->json($tokens, 400);
        }

        $accessToken = $tokens['access_token'];
        $refreshToken = $tokens['refresh_token'] ?? null;

        // Fetch User Info from Zoho
        $zohoUser = $this->zohoService->getUserInfo($accessToken);

        if (!isset($zohoUser['Email'])) {
            // If it's a system-wide connection without profile scope, check if it's the old flow
            if (isset($tokens['refresh_token']) && $state !== 'user_login') {
                $this->updateEnv('ZOHO_REFRESH_TOKEN', $tokens['refresh_token']);
                return response()->json(['message' => 'System refresh token updated successfully']);
            }
            return response()->json(['error' => 'Failed to retrieve user info from Zoho', 'details' => $zohoUser], 400);
        }

        // Find or create user
        $user = \App\Models\User::updateOrCreate(
            ['email' => $zohoUser['Email']],
            [
                'name' => $zohoUser['Display_Name'] ?? ($zohoUser['First_Name'] . ' ' . $zohoUser['Last_Name']),
                'zoho_id' => $zohoUser['ZUID'],
                'zoho_refresh_token' => $refreshToken,
                'avatar' => $zohoUser['User_Photo_URL'] ?? null,
            ]
        );

        // Issue Sanctum token
        $token = $user->createToken('zoho-login')->plainTextToken;

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'zoho_tokens' => [
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'expires_in' => $tokens['expires_in'] ?? null,
            ]
        ]);
    }

    private function updateEnv($key, $value)
    {
        $path = base_path('.env');
        if (!file_exists($path)) return;
        
        $content = file_get_contents($path);

        if (preg_match("/^{$key}=/m", $content)) {
            $content = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $content);
        } else {
            $content .= "\n{$key}={$value}";
        }

        file_put_contents($path, $content);
    }

    public function checkMeeting($accessToken, $bookingId)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Zoho-oauthtoken ' . $accessToken
        ])->get('https://www.zohoapis.com/bookings/v1/json/getappointment', [
            'booking_id' => $bookingId
        ]);

        return $response->json();
    }

    public function checkAvailability($accessToken, $serviceId, $staffId, $date)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Zoho-oauthtoken ' . $accessToken
        ])->get('https://www.zohoapis.com/bookings/v1/json/fetchavailability', [
            'service_id'    => $serviceId,
            'staff_id'      => $staffId,
            'selected_date' => $date // e.g. '20-May-2026'
        ]);

        return $response->json();
    }
}
