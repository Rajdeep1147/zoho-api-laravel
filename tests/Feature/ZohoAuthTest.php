<?php

use Illuminate\Support\Facades\Http;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('zoho redirect returns json url', function () {
    $response = $this->get('/api/auth/zoho');

    $response->assertStatus(200);
    $response->assertJsonStructure(['url']);
    $url = $response->json('url');
    expect($url)->toContain('accounts.zoho');
    expect($url)->toContain('client_id');
});

test('zoho callback creates user and returns token', function () {
    Http::fake([
        '*/oauth/v2/token' => Http::response([
            'access_token' => 'mock-access-token',
            'refresh_token' => 'mock-refresh-token',
            'expires_in' => 3600
        ]),
        '*/oauth/user/info' => Http::response([
            'Email' => 'test@example.com',
            'Display_Name' => 'Test User',
            'ZUID' => '12345',
            'User_Photo_URL' => 'https://example.com/photo.jpg'
        ])
    ]);

    $response = $this->get('/api/auth/zoho/callback?code=mock-code&state=login');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'user',
        'access_token',
        'token_type',
        'zoho_tokens'
    ]);

    $user = User::where('email', 'test@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->zoho_id)->toBe('12345');
    expect($user->zoho_refresh_token)->toBe('mock-refresh-token');
});

test('logout revokes sanctum token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer $token")
        ->postJson('/api/auth/logout');

    $response->assertStatus(200);
    expect($user->tokens()->count())->toBe(0);
});
