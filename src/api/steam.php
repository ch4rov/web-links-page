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

$api_key = $_ENV['STEAM_API_KEY'] ?? '';
$steam_id = $_ENV['STEAM_ID'] ?? '';

if (empty($api_key) || empty($steam_id)) {
    http_response_code(500);
    echo json_encode(['error' => 'Missing Steam credentials', 'isPlaying' => false]);
    exit;
}

try {
    $url = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?key=' . urlencode($api_key) . '&steamids=' . urlencode($steam_id);
    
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
        echo json_encode(['error' => 'Steam API unavailable', 'isPlaying' => false]);
        exit;
    }
    
    $data = json_decode($response, true);
    
    if (!isset($data['response']['players'][0])) {
        echo json_encode(['error' => 'Player not found', 'isPlaying' => false]);
        exit;
    }
    
    $player = $data['response']['players'][0];
    $is_playing = isset($player['gameextrainfo']) && !empty($player['gameextrainfo']);
    
    // Blacklist of known non-game applications
    $blacklist = [
        'ShareX',
        'Discord',
        'Spotify',
        'OBS Studio',
        'Streamlabs OBS',
        'Steam',
        'GeForce Experience',
        'NVIDIA GeForce Experience',
        'MSI Afterburner',
        'Chrome',
        'Firefox',
        'Visual Studio Code',
        'Notepad++',
        'TeamViewer',
        'AnyDesk'
    ];
    
    // Check if current game is in blacklist
    if ($is_playing) {
        $game_name = $player['gameextrainfo'];
        foreach ($blacklist as $blocked) {
            if (stripos($game_name, $blocked) !== false) {
                $is_playing = false;
                break;
            }
        }
    }
    
    echo json_encode([
        'isPlaying' => $is_playing,
        'gameName' => $player['gameextrainfo'] ?? null,
        'gameId' => $player['gameid'] ?? null,
        'personaState' => $player['personastate'] ?? 0,
        'profileUrl' => $player['profileurl'] ?? null
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage(), 'isPlaying' => false]);
}
