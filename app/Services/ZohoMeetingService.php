<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ZohoMeetingService
{
  /**
   * Summary of createMeeting
   * @param mixed $data
   */
  public function createMeeting($sessionData)
  {
    // 1. Get Fresh Token (Crucial for avoiding INVALID_TICKET)
    $tokenResponse = Http::asForm()->post('https://accounts.zoho.in/oauth/v2/token', [
      'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
      'client_id'     => env('ZOHO_CLIENT_ID'),
      'client_secret' => env('ZOHO_CLIENT_SECRET'),
      'grant_type'    => 'refresh_token',
    ]);

    $accessToken = $tokenResponse->json()['access_token'] ?? null;

    if (!$accessToken) {
      throw new \Exception("Failed to refresh token: " . $tokenResponse->body());
    }

    // 2. Use the data from your Curl
    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    // Merge your curl data into the payload structure Zoho expects
    $payload = [
      'session' => $sessionData
    ];

    // 3. Send to Zoho
    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
      'Content-Type'  => 'application/json'
    ])->post("$baseUrl/$zsoid/sessions.json", $payload);

    return $response->json();
  }

  /**
   * Summary of refreshAccessToken
   * @throws \Exception
   */
  public function refreshAccessToken()
  {
    $response = Http::asForm()->post('https://accounts.zoho.in/oauth/v2/token', [
      'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
      'client_id' => env('ZOHO_CLIENT_ID'),
      'client_secret' => env('ZOHO_CLIENT_SECRET'),
      'grant_type' => 'refresh_token',
    ]);

    $data = $response->json();

    if (!isset($data['access_token'])) {
      dd($data);
    }

    return $data['access_token']; // Ensure this line is here
  }

  private function getFreshAccessToken()
  {
    $response = Http::asForm()->post('https://accounts.zoho.in/oauth/v2/token', [
      'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
      'client_id'     => env('ZOHO_CLIENT_ID'),
      'client_secret' => env('ZOHO_CLIENT_SECRET'),
      'grant_type'    => 'refresh_token',
    ]);

    return $response->json()['access_token'] ?? null;
  }

  public function testZoho()
  {
    $token = "YOUR_CURRENT_TOKEN";

    // Try .in because your screenshot showed meet.zoho.in
    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $token
    ])->get('https://meeting.zoho.in/api/v2/60067243553/sessions.json');

    return $response->json();
  }

  public function getAccessToken()
  {
    $response = Http::asForm()->post('https://accounts.zoho.in/oauth/v2/token', [
      'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
      'client_id' => env('ZOHO_CLIENT_ID'),
      'client_secret' => env('ZOHO_CLIENT_SECRET'),
      'grant_type' => 'refresh_token'
    ]);

    return $response->json()['access_token'];
  }
}
