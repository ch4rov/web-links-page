<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Load environment variables from .env file
$env_file = '/usr/share/nginx/html/.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

$client_id = $_ENV['TWITCH_CLIENT_ID'] ?? '';
$client_secret = $_ENV['TWITCH_CLIENT_SECRET'] ?? '';
$username = $_ENV['TWITCH_USERNAME'] ?? '';

if (empty($client_id) || empty($client_secret) || empty($username)) {
    http_response_code(500);
    echo json_encode(['error' => 'Missing Twitch credentials', 'isLive' => false]);
    exit;
}

try {
    // Get OAuth token
    $token_url = 'https://id.twitch.tv/oauth2/token';
    $token_data = http_build_query([
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'grant_type' => 'client_credentials'
    ]);
    
    $token_context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $token_data,
            'timeout' => 5
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    $token_response = @file_get_contents($token_url, false, $token_context);
    
    if ($token_response === false) {
        echo json_encode(['error' => 'Failed to get OAuth token', 'isLive' => false]);
        exit;
    }
    
    $token_data = json_decode($token_response, true);
    $access_token = $token_data['access_token'] ?? '';
    
    if (empty($access_token)) {
        echo json_encode(['error' => 'Invalid OAuth token', 'isLive' => false]);
        exit;
    }
    
    // Check if stream is live
    $stream_url = 'https://api.twitch.tv/helix/streams?user_login=' . urlencode($username);
    
    $stream_context = stream_context_create([
        'http' => [
            'header' => "Client-ID: $client_id\r\nAuthorization: Bearer $access_token\r\n",
            'timeout' => 5
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    $stream_response = @file_get_contents($stream_url, false, $stream_context);
    
    if ($stream_response === false) {
        echo json_encode(['error' => 'Twitch API unavailable', 'isLive' => false]);
        exit;
    }
    
    $stream_data = json_decode($stream_response, true);
    $is_live = !empty($stream_data['data']);
    
    echo json_encode([
        'isLive' => $is_live,
        'data' => $stream_data['data'][0] ?? null
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage(), 'isLive' => false]);
}
