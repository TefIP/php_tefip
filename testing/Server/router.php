<?php

declare(strict_types=1);

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($uri) ? $uri : '/', \PHP_URL_PATH);

if ($path === '/redirect') {
    header('Location: /target', true, 307);
    echo 'redirect';

    return true;
}

if ($path === '/target') {
    echo 'target';

    return true;
}

if ($path === '/hang') {
    sleep(1);
    echo 'late';

    return true;
}

if ($path === '/stream') {
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    header('Content-Type: text/event-stream');
    echo "a\n";
    flush();
    usleep(1500000);
    echo "b\n";

    return true;
}

if ($path === '/status') {
    http_response_code(503);
    echo '{"code":503,"message":"busy"}';

    return true;
}

header('Content-Type: application/json');
http_response_code(201);
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'headerA' => $_SERVER['HTTP_X_A'] ?? null,
    'expect' => $_SERVER['HTTP_EXPECT'] ?? null,
    'contentType' => $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? null,
    'contentLength' => $_SERVER['CONTENT_LENGTH'] ?? $_SERVER['HTTP_CONTENT_LENGTH'] ?? null,
    'body' => file_get_contents('php://input'),
    'remotePort' => $_SERVER['REMOTE_PORT'] ?? null,
], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);

return true;
