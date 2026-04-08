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
    $presenterZuid = env('ZOHO_USER_ID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    // Inject the correct 'presenter' key for Zoho Meeting v2
    if ($presenterZuid && !isset($sessionData['presenter'])) {
      $sessionData['presenter'] = (int) $presenterZuid;
    }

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


  public function rescheduleMeeting($uid, $newStartTime)
  {
    // 1. Get a fresh token (important!)
    $accessToken = $this->refreshAccessToken();

    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    // 2. Format the payload
    $payload = [
      'session' => [
        'startTime' => \Carbon\Carbon::parse($newStartTime)->format('M d, Y h:i A'),
        'timezone'  => 'Asia/Kolkata'
      ]
    ];

    // 3. Send the PUT request to the UID endpoint
    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
      'Content-Type'  => 'application/json'
    ])->put("$baseUrl/$zsoid/sessions/$uid.json", $payload);

    return $response->json();
  }

  /**
   * List Zoho meetings
   * @param string $listType 'all', 'past', 'today', 'upcoming'
   * @param int $index Starting index
   * @param int $count Number of records
   */
  public function listMeetings($listType = 'all', $index = 1, $count = 100)
  {
    $accessToken = $this->refreshAccessToken();
    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
    ])->get("$baseUrl/$zsoid/sessions.json", [
      'listtype' => $listType,
      'index'    => $index,
      'count'    => $count,
    ]);

    return $response->json();
  }

  /**
   * Cancel a Zoho meeting
   * @param string $meetingKey The unique meeting identifier
   * @return array|mixed
   */
  public function cancelMeeting($meetingKey)
  {
    $accessToken = $this->refreshAccessToken();
    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
      'Content-Type'  => 'application/json'
    ])->delete("$baseUrl/$zsoid/sessions/$meetingKey.json");

    if ($response->status() === 204) {
      return ['success' => true, 'message' => 'Meeting deleted successfully'];
    }

    return $response->json();
  }

  /**
   * Get meeting participants list
   * @param string $meetingKey
   * @param int $index
   * @param int $count
   */
  public function getParticipants($meetingKey, $index = 1, $count = 100)
  {
    $accessToken = $this->refreshAccessToken();
    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
    ])->get("$baseUrl/$zsoid/participant/$meetingKey.json", [
      'index' => $index,
      'count' => $count,
    ]);

    return $response->json();
  }

  /**
   * Get all organization recordings
   */
  public function getRecordings()
  {
    $accessToken = $this->refreshAccessToken();
    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
    ])->get("$baseUrl/$zsoid/recordings.json");

    return $response->json();
  }

  /**
   * Get recording for a specific meeting
   * @param string $meetingKey
   */
  public function getMeetingRecording($meetingKey)
  {
    $accessToken = $this->refreshAccessToken();
    $zsoid = env('ZOHO_ZSOID');
    $baseUrl = "https://meeting.zoho.in/api/v2";

    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
    ])->get("$baseUrl/$zsoid/recordings/$meetingKey.json");

    return $response->json();
  }

  /**
   * Fetch authenticated user info from Zoho
   * @param string $accessToken
   * @return array
   */
  public function getUserInfo($accessToken)
  {
    $region = config('services.zoho.region', 'com');
    $baseUrl = ($region === 'in') ? 'https://accounts.zoho.in' : 'https://accounts.zoho.com';

    $response = Http::withHeaders([
      'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
    ])->get("$baseUrl/oauth/user/info");

    return $response->json();
  }

  /**
   * Summary of refreshAccessToken
   * @throws \Exception
   */
  public function refreshAccessToken()
  {
    $region = config('services.zoho.region', 'com');
    $authUrl = ($region === 'in') ? 'https://accounts.zoho.in/oauth/v2/token' : 'https://accounts.zoho.com/oauth/v2/token';

    $response = Http::asForm()->post($authUrl, [
      'refresh_token' => env('ZOHO_REFRESH_TOKEN'), // Default to system-wide if not provided
      'client_id'     => env('ZOHO_CLIENT_ID'),
      'client_secret' => env('ZOHO_CLIENT_SECRET'),
      'grant_type'    => 'refresh_token',
    ]);

    $data = $response->json();

    if (!isset($data['access_token'])) {
      throw new \Exception("Failed to refresh token: " . json_encode($data));
    }

    return $data['access_token'];
  }

  /**
   * Refresh token for a specific user
   */
  public function refreshUserAccessToken($refreshToken)
  {
    $region = config('services.zoho.region', 'com');
    $authUrl = ($region === 'in') ? 'https://accounts.zoho.in/oauth/v2/token' : 'https://accounts.zoho.com/oauth/v2/token';

    $response = Http::asForm()->post($authUrl, [
      'refresh_token' => $refreshToken,
      'client_id'     => env('ZOHO_CLIENT_ID'),
      'client_secret' => env('ZOHO_CLIENT_SECRET'),
      'grant_type'    => 'refresh_token',
    ]);

    return $response->json()['access_token'] ?? null;
  }

  /**
   * Summary of getAccessToken
   */
  public function getAccessToken()
  {
    return $this->refreshAccessToken();
  }
}
