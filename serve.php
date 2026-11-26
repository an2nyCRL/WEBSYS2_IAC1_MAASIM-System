<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (version_compare(PHP_VERSION, '8.4.1', '<')) {
    fwrite(STDERR, "MAASIM needs PHP 8.4.1 or newer. PHP 8.5 is recommended.\n");
    exit(1);
}
if (! is_file(__DIR__.'/.env') || ! is_file(__DIR__.'/vendor/autoload.php')) {
    fwrite(STDERR, "Run php setup.php before starting MAASIM.\n");
    exit(1);
}
$port = $argv[1] ?? '8000';
if (! ctype_digit($port) || (int) $port < 1024 || (int) $port > 65535) {
    fwrite(STDERR, "Choose a port between 1024 and 65535, for example php serve.php 8080\n");
    exit(1);
}
$address = '127.0.0.1:'.$port;
echo "MAASIM: http://{$address}\nUploads: up to 50 MiB. Press Ctrl+C to stop.\n";
$command = [PHP_BINARY, '-d', 'upload_max_filesize=50M', '-d', 'post_max_size=64M', '-d', 'memory_limit=256M', '-S', $address, '-t', __DIR__.'/public', __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'];
$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, __DIR__.'/public');
exit(is_resource($process) ? proc_close($process) : 1);
