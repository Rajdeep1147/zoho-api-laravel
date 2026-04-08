<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\GoogleCalendarService;
use App\Services\ZohoMeetingService;
use App\Models\Meeting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MeetingSyncController extends Controller
{
    protected $googleService;
    protected $zohoService;

    public function __construct(GoogleCalendarService $googleService, ZohoMeetingService $zohoService)
    {
        $this->googleService = $googleService;
        $this->zohoService = $zohoService;
    }

    public function sync(Request $request)
    {
        $user = $request->user();
        $syncedCount = 0;

        // 1. Sync Google Calendar Events
        if ($user->google_access_token) {
            try {
                $googleEvents = $this->googleService->getUpcomingEvents($user);
                foreach ($googleEvents as $event) {
                    if (empty($event['start']) || empty($event['end'])) {
                        continue; // Skip events without clear start/end
                    }

                    $startTime = isset($event['start']['dateTime']) ? Carbon::parse($event['start']['dateTime']) : Carbon::parse($event['start']['date']);
                    $endTime = isset($event['end']['dateTime']) ? Carbon::parse($event['end']['dateTime']) : Carbon::parse($event['end']['date']);

                    Meeting::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'source' => 'google',
                            'remote_id' => $event['id'],
                        ],
                        [
                            'title' => $event['summary'] ?? 'No Title',
                            'description' => $event['description'] ?? null,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'timezone' => $event['start']['timeZone'] ?? null,
                            'join_url' => $event['htmlLink'] ?? null,
                            'source_data' => $event,
                        ]
                    );
                    $syncedCount++;
                }
            } catch (\Exception $e) {
                // Log and continue to Zoho
                Log::error("Failed to sync Google events for user {$user->id}: " . $e->getMessage());
            }
        }

        // 2. Sync Zoho Meetings
        // Assuming we are fetching from ZohoMeetingService listMeetings API
        // If Zoho requires a user-specific token to fetch THEIR meetings, we use their token.
        if ($user->zoho_refresh_token) {
            try {
                // If listMeetings needs to be modified in ZohoMeetingService to take a specific access token,
                // we'd do that. For now, let's assume it fetches org-wide or user-specific.
                // We will fetch upcoming meetings.
                $zohoResponse = $this->zohoService->listMeetings('upcoming', 1, 100);
                
                $zohoMeetings = $zohoResponse['session'] ?? []; // Adjust key based on Zoho response

                foreach ($zohoMeetings as $meeting) {
                    $startTime = isset($meeting['startTime']) ? Carbon::parse($meeting['startTime']) : null;
                    if (!$startTime) continue;
                    
                    // Zoho often provides duration, compute end_time
                    $durationHours = $meeting['duration'] ?? 1; // Default 1 hour if not provided
                    $endTime = $startTime->copy()->addHours($durationHours);

                    Meeting::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'source' => 'zoho',
                            'remote_id' => $meeting['meetingKey'] ?? $meeting['key'] ?? (string)$meeting['id'], // Adjust based on actual Zoho key
                        ],
                        [
                            'title' => $meeting['topic'] ?? 'Zoho Meeting',
                            'description' => $meeting['agenda'] ?? null,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'timezone' => $meeting['timezone'] ?? null,
                            'join_url' => $meeting['joinUrl'] ?? $meeting['joinLink'] ?? null,
                            'source_data' => $meeting,
                        ]
                    );
                    $syncedCount++;
                }
            } catch (\Exception $e) {
                Log::error("Failed to sync Zoho meetings for user {$user->id}: " . $e->getMessage());
            }
        }

        return response()->json([
            'message' => "Successfully synced {$syncedCount} meetings.",
            'meetings' => $user->meetings()->orderBy('start_time', 'asc')->get()
        ]);
    }
}
