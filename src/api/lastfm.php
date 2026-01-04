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

$api_key = $_ENV['LASTFM_API_KEY'] ?? '';
$username = $_ENV['LASTFM_USERNAME'] ?? '';

if (empty($api_key) || empty($username)) {
    http_response_code(500);
    echo json_encode(['error' => 'Missing Last.fm credentials']);
    exit;
}

try {
    $url = 'https://ws.audioscrobbler.com/2.0/?method=user.getrecenttracks&user=' . urlencode($username) . '&api_key=' . urlencode($api_key) . '&format=json&limit=1';
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 5,
            'ignore_errors' => true
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        http_response_code(503);
        echo json_encode(['error' => 'Last.fm API unavailable']);
        exit;
    }
    
    echo $response;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
