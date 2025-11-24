<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$apiKey = getenv('GOOGLE_CLOUD_API_KEY');
$input = json_decode(file_get_contents('php://input'), true);
$question = trim($input['question'] ?? '');

if (!$apiKey || !$question) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing API key or question']);
    exit;
}

// Usar endpoint con API key en query (modelo gemini-2.5-flash-lite)
$baseUrl = 'https://aiplatform.googleapis.com/v1/publishers/google/models/gemini-2.5-flash-lite:generateContent';
$url = $baseUrl . '?key=' . urlencode($apiKey);

$payload = [
    'contents' => [
        [
            'role' => 'user',
            'parts' => [
                ['text' => $question]
            ]
        ]
    ],
    'generationConfig' => [
        'maxOutputTokens' => 512,
        'temperature' => 1,
        'topP' => 0.95
    ]
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($payload)
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($response === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Request failed', 'details' => $error]);
    exit;
}

http_response_code($httpCode ?: 200);
echo $response;
