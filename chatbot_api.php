<?php
// ====================================================================================
// CHATBOT API ENDPOINT (chatbot_api.php)
// ====================================================================================

// 1. Konfigurasi API
// PENTING: Ganti dengan API Key DeepSeek Anda yang valid.
$API_KEY = 'sk-58756c8e562040cb8e444e56af76ef91'; 
$API_URL = 'https://api.deepseek.com/v1/chat/completions';
$MODEL = 'deepseek-chat';

// 2. Set CORS Headers
// Ini bagian yang diperbaiki untuk secara eksplisit mengizinkan domain Anda.
header('Content-Type: application/json' );
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle pre-flight request (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200 );
    exit();
}

// Hanya izinkan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405 );
    echo json_encode(['error' => 'Method Not Allowed']);
    exit();
}

// 3. Ambil data dari request body
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['conversationHistory'])) {
    http_response_code(400 );
    echo json_encode(['error' => 'Bad Request: Missing conversationHistory']);
    exit();
}

$conversationHistory = $data['conversationHistory'];

// 4. Siapkan pesan untuk dikirim ke API
$systemMessage = [
    'role' => 'system',
    'content' => 'Anda adalah AI Assistant yang helpful, friendly, dan berbahasa Indonesia. Anda adalah asisten virtual untuk Rifiansyh Femas, seorang Web Developer & Trading Analyst. Jawab pertanyaan dengan jelas, singkat, dan informatif. Fokuskan jawaban pada keahlian Femas (Web Development, Desain, Trading/Investasi).'
];

$messages = array_merge([$systemMessage], $conversationHistory);

// 5. Siapkan request cURL
$ch = curl_init($API_URL);

$payload = json_encode([
    'model' => $MODEL,
    'messages' => $messages,
    'temperature' => 0.7,
    'max_tokens' => 1000
]);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $API_KEY
]);

// 6. Eksekusi cURL
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE );
$curl_error = curl_error($ch);
curl_close($ch);

// 7. Handle error cURL
if ($curl_error) {
    http_response_code(500 );
    echo json_encode(['error' => 'cURL Error: ' . $curl_error]);
    exit();
}

// 8. Handle respons dari API
$responseData = json_decode($response, true);

if ($http_code !== 200 ) {
    http_response_code($http_code );
    // Kirim pesan error dari API jika ada, jika tidak kirim respons mentah
    if (isset($responseData['error']['message'])) {
        echo json_encode(['error' => 'API Error: ' . $responseData['error']['message']]);
    } else {
        echo $response;
    }
    exit();
}

// 9. Kirim respons yang berhasil ke frontend
if (isset($responseData['choices'][0]['message']['content'])) {
    echo json_encode([
        'response' => $responseData['choices'][0]['message']['content']
    ]);
} else {
    http_response_code(500 );
    echo json_encode(['error' => 'Invalid API response format']);
}

?>
