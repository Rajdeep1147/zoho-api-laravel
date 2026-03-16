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
}
