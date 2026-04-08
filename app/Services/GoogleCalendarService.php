<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GoogleCalendarService
{
    private function getClientConfig()
    {
        return [
            'client_id'     => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri'  => config('services.google.redirect_uri'),
        ];
    }

    public function getAuthUrl($state = 'calendar')
    {
        $config = $this->getClientConfig();
        $scopes = [
            'https://www.googleapis.com/auth/userinfo.email',
            'https://www.googleapis.com/auth/userinfo.profile',
            'https://www.googleapis.com/auth/calendar.readonly'
        ];

        $query = http_build_query([
            'client_id'     => $config['client_id'],
            'redirect_uri'  => $config['redirect_uri'],
            'response_type' => 'code',
            'scope'         => implode(' ', $scopes),
            'access_type'   => 'offline',
            'prompt'        => 'consent',
            'state'         => $state,
        ]);

        return "https://accounts.google.com/o/oauth2/v2/auth?$query";
    }

    public function handleCallback($code)
    {
        $config = $this->getClientConfig();

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri'  => $config['redirect_uri'],
            'grant_type'    => 'authorization_code',
            'code'          => $code,
        ]);

        if (!$response->successful()) {
            throw new \Exception("Failed to obtain Google tokens: " . $response->body());
        }

        return $response->json();
    }

    public function getUserInfo($accessToken)
    {
        $response = Http::withToken($accessToken)
            ->get('https://www.googleapis.com/oauth2/v2/userinfo');

        return $response->json();
    }

    public function refreshAccessToken($refreshToken)
    {
        $config = $this->getClientConfig();

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        $data = $response->json();
        
        if (isset($data['access_token'])) {
             return $data['access_token'];
        }

        return null;
    }

    public function getUpcomingEvents(User $user, $days = 30)
    {
        if (!$user->google_access_token) {
            return [];
        }

        // Simplistic token passing. In a real app we'd verify expirtation and refresh.
        // We'll just refresh preemptively if we fail, or just always refresh to be safe.
        $accessToken = $user->google_access_token;

        $timeMin = Carbon::now()->toRfc3339String();
        $timeMax = Carbon::now()->addDays($days)->toRfc3339String();

        $response = Http::withToken($accessToken)->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
            'timeMin'      => $timeMin,
            'timeMax'      => $timeMax,
            'singleEvents' => 'true',
            'orderBy'      => 'startTime',
        ]);

        if ($response->status() === 401 && $user->google_refresh_token) {
             $accessToken = $this->refreshAccessToken($user->google_refresh_token);
             if ($accessToken) {
                 $user->update(['google_access_token' => $accessToken]);
                 $response = Http::withToken($accessToken)->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                    'timeMin'      => $timeMin,
                    'timeMax'      => $timeMax,
                    'singleEvents' => 'true',
                    'orderBy'      => 'startTime',
                 ]);
             }
        }

        if (!$response->successful()) {
            Log::error("Google Calendar Fetch Error", ['response' => $response->body()]);
            return [];
        }

        return $response->json('items') ?? [];
    }
}
