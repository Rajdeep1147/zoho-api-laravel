<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ZohoAuthController extends Controller
{
    public function redirectToZoho()
    {
        $region = env('ZOHO_REGION', 'com');
        $authBaseUrl = ($region === 'in') ? 'https://accounts.zoho.in' : 'https://accounts.zoho.com';

        // Some Zoho regions prefer spaces as scope separators in the auth URL
        $scope = str_replace(',', ' ', env('ZOHO_MEETING_SCOPE'));

        $query = http_build_query([
            'client_id' => env('ZOHO_CLIENT_ID'),
            'response_type' => 'code',
            'scope' => $scope,
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'access_type' => 'offline',
            'prompt' => 'consent' // Forces Zoho to show permission screen & issue NEW refresh token
        ]);

        return redirect("$authBaseUrl/oauth/v2/auth?$query");
    }

    public function handleCallback(Request $request)
    {
        $code = $request->get('code');
        $region = env('ZOHO_REGION', 'com');
        $authBaseUrl = ($region === 'in') ? 'https://accounts.zoho.in' : 'https://accounts.zoho.com';

        $response = Http::asForm()->post("$authBaseUrl/oauth/v2/token", [
            'code' => $code,
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'grant_type' => 'authorization_code',
        ]);

        $tokens = $response->json();

        if (isset($tokens['refresh_token'])) {
            $this->updateEnv('ZOHO_REFRESH_TOKEN', $tokens['refresh_token']);
            return "Success! Your .env has been updated with the new Refresh Token. You can now try the recording API again.";
        }

        return response()->json($tokens);
    }

    private function updateEnv($key, $value)
    {
        $path = base_path('.env');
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
