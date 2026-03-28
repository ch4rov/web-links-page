<?php
header('Content-Type: application/json');

function loadEnvFile($path) {
    if (!file_exists($path)) {
        return [];
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];

    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }

    return $env;
}

function getBaseUrl() {
    $https = false;

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $https = true;
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        $https = true;
    }

    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host;
}

function sendJson($payload, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

$env = loadEnvFile('/usr/share/nginx/html/.env');

$clientId = $env['SPOTIFY_CLIENT_ID'] ?? '';
$clientSecret = $env['SPOTIFY_CLIENT_SECRET'] ?? '';
$redirectUri = $env['SPOTIFY_REDIRECT_URI'] ?? (getBaseUrl() . '/callback');
$scopes = 'user-read-currently-playing user-read-playback-state';

if (empty($clientId) || empty($clientSecret)) {
    sendJson(['error' => 'Spotify credentials missing in .env'], 500);
}

$action = $_GET['action'] ?? '';

if ($action === 'start') {
    $authUrl = 'https://accounts.spotify.com/authorize?' . http_build_query([
        'client_id' => $clientId,
        'response_type' => 'code',
        'redirect_uri' => $redirectUri,
        'scope' => $scopes,
    ]);

    sendJson([
        'url' => $authUrl,
        'redirect_uri' => $redirectUri,
    ]);
}

if ($action === 'exchange') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJson(['error' => 'Method not allowed'], 405);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $code = $input['code'] ?? '';

    if (empty($code)) {
        sendJson(['error' => 'Authorization code is required'], 400);
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://accounts.spotify.com/api/token');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $redirectUri,
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Basic ' . base64_encode($clientId . ':' . $clientSecret),
        'Content-Type: application/x-www-form-urlencoded',
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        sendJson([
            'error' => 'Failed to exchange token',
            'spotify_status' => $httpCode,
        ], 502);
    }

    $data = json_decode($response, true);

    if (empty($data['refresh_token'])) {
        sendJson([
            'error' => 'No refresh token returned',
            'spotify_response' => $data,
        ], 502);
    }

    sendJson([
        'refresh_token' => $data['refresh_token'],
    ]);
}

sendJson(['error' => 'Unknown action'], 400);
?>