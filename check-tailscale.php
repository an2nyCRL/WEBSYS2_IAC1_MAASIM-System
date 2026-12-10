<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$command = [
    'docker', 'exec', 'maasim-web-relay', 'wget', '-q', '-T', '20', '-O', '-',
    '--header=Host: maasim-proxy-check.test',
    '--header=X-Forwarded-Host: maasim-proxy-check.test',
    '--header=X-Forwarded-Proto: https',
    'http://127.0.0.1:9090/login',
];

$process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, __DIR__);

if (! is_resource($process)) {
    fwrite(STDERR, "Could not run Docker. Open Docker Desktop and try again.\n");
    exit(1);
}

fclose($pipes[0]);
$html = stream_get_contents($pipes[1]);
$error = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$status = proc_close($process);

if ($status === 0 && str_contains($html, 'action="https://maasim-proxy-check.test/login"')) {
    echo "MAASIM connection: OK. Docker can reach the app and HTTPS links are correct.\n";
    exit;
}

fwrite(STDERR, "MAASIM connection check failed. Keep php serve.php 8000 running and check the MAASIM containers.\n");
if ($error !== '') {
    fwrite(STDERR, trim($error)."\n");
}
if ($status === 0) {
    fwrite(STDERR, "The app responded, but its login address was not the expected HTTPS address. Apply the included bootstrap/app.php update and clear Laravel's cached configuration.\n");
}
exit(1);
