<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request; // <--- THIS LINE IS THE FIX
use App\Services\ZohoMeetingService;
use Illuminate\Support\Facades\Http;

class MeetingApiController extends Controller
{
    protected $zohoService;

    public function __construct(ZohoMeetingService $zohoService)
    {
        $this->zohoService = $zohoService;
    }

    // In MeetingApiController.php
    public function createMeeting(Request $request)
    {
        // Debugging step: if you want to see what is coming in, uncomment the next line:
        // dd($request->all()); 

        // Capture the session data
        $sessionData = $request->input('session');

        if (!$sessionData) {
            // This is where your error is currently being triggered
            return response()->json([
                'error' => 'No session data provided',
                'received' => $request->all() // This will help you see what Laravel actually sees
            ], 400);
        }

        $result = $this->zohoService->createMeeting($sessionData);
        return response()->json($result);
    }

    /**
     * Summary of reschedule
     * @param Request $request
     * @param mixed $sessionKey
     * @return \Illuminate\Http\JsonResponse
     */
    public function rescheduleMeeting($uid, $newStartTime)
    {
        $accessToken = $this->getFreshAccessToken();
        $zsoid = "60067243553";

        // The endpoint MUST end in .json and use the long UID
        $url = "https://meeting.zoho.in/api/v2/$zsoid/sessions/$uid.json";

        $payload = [
            'session' => [
                'startTime' => \Carbon\Carbon::parse($newStartTime)->format('M d, Y h:i A'),
                'timezone'  => 'Asia/Kolkata'
            ]
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Zoho-oauthtoken ' . $accessToken,
            'Content-Type'  => 'application/json'
        ])->put($url, $payload);

        return $response->json();
    }
    // In MeetingApiController.php

    public function reschedule(Request $request, $uid)
    {
        $newStartTime = $request->input('startTime');

        if (!$newStartTime) {
            return response()->json(['error' => 'startTime is required'], 400);
        }

        // Call the service method
        $result = $this->zohoService->rescheduleMeeting($uid, $newStartTime);

        return response()->json($result);
    }

    public function meetings(Request $request)
    {
        $listType = $request->query('listtype', 'all');
        $index = (int) $request->query('index', 1);
        $count = (int) $request->query('count', 100);

        $result = $this->zohoService->listMeetings($listType, $index, $count);
        return response()->json($result);
    }

    /**
     * Summary of cancel
     * @param mixed $meetingKey
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancel($meetingKey)
    {
        $result = $this->zohoService->cancelMeeting($meetingKey);
        return response()->json($result);
    }

    /**
     * 
     * @param Request $request
     * @param mixed $meetingKey
     * @return \Illuminate\Http\JsonResponse
     */
    public function participants(Request $request, $meetingKey)
    {
        $index = (int) $request->query('index', 1);
        $count = (int) $request->query('count', 100);

        $result = $this->zohoService->getParticipants($meetingKey, $index, $count);
        return response()->json($result);
    }

    public function recordings()
    {
        $result = $this->zohoService->getRecordings();
        return response()->json($result);
    }

    public function recording($meetingKey)
    {
        $result = $this->zohoService->getMeetingRecording($meetingKey);
        return response()->json($result);
    }
}
