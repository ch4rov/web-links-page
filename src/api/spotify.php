<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Загрузка переменных из .env
function loadEnv($path) {
    if (!file_exists($path)) {
        return [];
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        
        list($name, $value) = explode('=', $line, 2);
        $env[trim($name)] = trim($value);
    }
    
    return $env;
}

$env = loadEnv(__DIR__ . '/../.env');

$clientId = $env['SPOTIFY_CLIENT_ID'] ?? '';
$clientSecret = $env['SPOTIFY_CLIENT_SECRET'] ?? '';
$refreshToken = $env['SPOTIFY_REFRESH_TOKEN'] ?? '';

if (empty($clientId) || empty($clientSecret) || empty($refreshToken)) {
    echo json_encode([
        'is_playing' => false,
        'error' => 'Spotify API не настроен. Проверьте .env файл.'
    ]);
    exit;
}

// Получение access token из refresh token
function getAccessToken($clientId, $clientSecret, $refreshToken) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, 'https://accounts.spotify.com/api/token');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'refresh_token',
        'refresh_token' => $refreshToken,
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Basic ' . base64_encode($clientId . ':' . $clientSecret),
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return null;
    }
    
    $tokenData = json_decode($response, true);
    return $tokenData['access_token'] ?? null;
}

// Получение текущей играющей песни
function getCurrentlyPlaying($accessToken) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, 'https://api.spotify.com/v1/me/player/currently-playing');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // 204 = ничего не играет
    if ($httpCode === 204) {
        return json_encode(['is_playing' => false]);
    }
    
    // 200 = есть данные
    if ($httpCode === 200) {
        return $response;
    }
    
    // Ошибка
    return json_encode(['is_playing' => false, 'error' => 'API error: ' . $httpCode]);
}

// Основная логика
$accessToken = getAccessToken($clientId, $clientSecret, $refreshToken);

if (!$accessToken) {
    echo json_encode([
        'is_playing' => false,
        'error' => 'Не удалось получить access token'
    ]);
    exit;
}

$nowPlaying = getCurrentlyPlaying($accessToken);
echo $nowPlaying;
?>
