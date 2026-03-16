<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ZohoAuthController extends Controller
{
    public function redirectToZoho()
    {
        $query = http_build_query([
            'client_id' => env('ZOHO_CLIENT_ID'),
            'response_type' => 'code',
            'scope' => env('ZOHO_MEETING_SCOPE'),
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'access_type' => 'offline', // Important for getting a refresh token
        ]);

        return redirect("https://accounts.zoho.com/oauth/v2/auth?$query");
    }

    public function handleCallback(Request $request)
    {
        $code = $request->get('code');

        $response = Http::asForm()->post('https://accounts.zoho.com/oauth/v2/token', [
            'code' => $code,
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'grant_type' => 'authorization_code',
        ]);

        $tokens = $response->json();
        // Save $tokens['access_token'] and $tokens['refresh_token'] in your database
    }
}
