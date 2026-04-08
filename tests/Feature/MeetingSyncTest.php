<?php

use App\Models\User;
use App\Models\Meeting;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('syncs google and zoho meetings', function () {
    $user = User::factory()->create([
        'google_access_token' => 'mock-google-token',
        'zoho_refresh_token' => 'mock-zoho-token'
    ]);

    Http::fake([
        '*/calendar/v3/calendars/primary/events*' => Http::response([
            'items' => [
                [
                    'id' => 'google_event_1',
                    'summary' => 'Team Sync',
                    'start' => ['dateTime' => '2026-04-10T10:00:00Z'],
                    'end' => ['dateTime' => '2026-04-10T11:00:00Z'],
                ]
            ]
        ]),
        '*/sessions.json*' => Http::response([
            'session' => [
                [
                    'meetingKey' => 'zoho_meeting_1',
                    'topic' => 'Client Review',
                    'startTime' => '10-Apr-2026 14:00:00', // Assuming DD-MMM-YYYY format
                    'duration' => 2 // 2 hours
                ]
            ]
        ]),
        // Mock Zoho token refresh just in case
        '*/oauth/v2/token*' => Http::response(['access_token' => 'mock-zoho-access-token'])
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer $token")
        ->postJson('/api/user/meetings/sync');

    $response->assertStatus(200);

    expect(Meeting::count())->toBe(2);
    
    $googleMeeting = Meeting::where('source', 'google')->first();
    expect($googleMeeting->remote_id)->toBe('google_event_1');
    expect($googleMeeting->title)->toBe('Team Sync');

    $zohoMeeting = Meeting::where('source', 'zoho')->first();
    expect($zohoMeeting->remote_id)->toBe('zoho_meeting_1');
    expect($zohoMeeting->title)->toBe('Client Review');
});
