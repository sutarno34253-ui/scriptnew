<?php
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$req_uri = $_SERVER['REQUEST_URI'] ?? '';

// Izinkan bypass jika ini adalah request CLI (Command Line) atau webhook (folder api/)
if (php_sapi_name() === 'cli' || strpos($req_uri, '/api/') !== false || strpos($req_uri, 'telehook.php') !== false) {
    return;
}

$blocked_agents = [
    'curl', 'wget', 'postman', 'insomnia', 'python', 'java', 'urllib', 'httpclient', 
    'scrapy', 'bot', 'spider', 'crawler', 'go-http-client', 'php', 'guzzle', 'node'
];

if (empty($ua)) {
    http_response_code(403);
    die("Access Denied: Empty User-Agent not allowed.");
}

foreach ($blocked_agents as $agent) {
    if (stripos($ua, $agent) !== false) {
        http_response_code(403);
        die("Access Denied: Automated/Bot requests are not allowed.");
    }
}
?>
