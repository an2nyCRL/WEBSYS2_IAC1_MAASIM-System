<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

/** Local setup never resets or deletes an existing database. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (in_array('--help', $argv, true)) {
    echo "Usage: php setup.php [--no-seed] [--sqlite]\n\n";
    echo "Default: prepare Supabase PostgreSQL from .env.example. Fill in your project's connection values first.\n";
    echo "--no-seed  Apply migrations without installing demo accounts or sample records.\n";
    echo "--sqlite   Create an offline demo configuration only when no .env exists.\n";
    echo "An existing .env is always preserved. Setup never resets or deletes database records.\n";
    exit(0);
}

foreach (array_slice($argv, 1) as $argument) {
    if (! in_array($argument, ['--no-seed', '--sqlite'], true)) {
        fwrite(STDERR, "Unknown option. Run php setup.php --help for the supported options.\n");
        exit(1);
    }
}

if (version_compare(PHP_VERSION, '8.4.1', '<')) {
    fwrite(STDERR, "MAASIM needs PHP 8.4.1 or newer for the bundled dependencies. PHP 8.5 is recommended.\n");
    exit(1);
}

chdir(__DIR__);
if (! is_file(__DIR__.'/vendor/autoload.php')) {
    fwrite(STDERR, "Dependencies are missing. Run composer install, then run php setup.php again.\n");
    exit(1);
}

foreach (['mbstring', 'fileinfo', 'openssl', 'pdo', 'xml', 'ctype', 'tokenizer'] as $extension) {
    if (! extension_loaded($extension)) {
        fwrite(STDERR, "Enable the PHP {$extension} extension before continuing.\n");
        exit(1);
    }
}

foreach (['storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $directory) {
    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
}

if (! is_file('.env')) {
    $template = in_array('--sqlite', $argv, true) ? '.env.sqlite.example' : '.env.example';
    if (! copy($template, '.env')) {
        fwrite(STDERR, "Could not create .env. Check the project folder's write permissions.\n");
        exit(1);
    }
    echo $template === '.env.sqlite.example'
        ? "Created the optional local SQLite demo configuration.\n"
        : "Created Supabase configuration. Add your project's Session pooler connection values to .env.\n";
}

function runArtisan(array $arguments): void
{
    $process = proc_open([PHP_BINARY, __DIR__.'/artisan', ...$arguments, '--no-interaction'], [STDIN, STDOUT, STDERR], $pipes, __DIR__);
    if (! is_resource($process) || proc_close($process) !== 0) {
        fwrite(STDERR, "Setup stopped. Correct the message above and rerun php setup.php. Existing records were not reset.\n");
        exit(1);
    }
}

runArtisan(['config:clear']);
runArtisan(['package:discover']);
preg_match('/^APP_KEY=(.*)$/m', file_get_contents('.env'), $keyMatch);
if (trim($keyMatch[1] ?? '', " \t\r\n\"'") === '') {
    runArtisan(['key:generate']);
}

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = config('database.default');

if (in_array('--sqlite', $argv, true) && $connection !== 'sqlite') {
    fwrite(STDERR, "Your existing .env uses a different database and has been preserved. Run php setup.php without --sqlite to use it.\n");
    exit(1);
}

if ($connection === 'sqlite') {
    if (! extension_loaded('pdo_sqlite')) {
        fwrite(STDERR, "Enable pdo_sqlite for the optional offline demo, or configure Supabase PostgreSQL in .env.\n");
        exit(1);
    }
    $database = config('database.connections.sqlite.database');
    if ($database !== ':memory:' && ! is_file($database)) {
        if (! is_dir(dirname($database))) {
            mkdir(dirname($database), 0755, true);
        }
        touch($database);
    }
} elseif ($connection === 'pgsql') {
    if (! extension_loaded('pdo_pgsql')) {
        fwrite(STDERR, "Enable the PHP pdo_pgsql extension for Supabase PostgreSQL, then run php setup.php again.\n");
        exit(1);
    }

    try {
        $database = DB::connection();
        $settings = $database->getConfig();
    } catch (Throwable) {
        fwrite(STDERR, "The PostgreSQL connection configuration is invalid. Check your .env values; do not use a Supabase API key as the database password.\n");
        exit(1);
    }

    if (($settings['driver'] ?? '') !== 'pgsql') {
        fwrite(STDERR, "DB_URL must be a PostgreSQL URL when DB_CONNECTION=pgsql. Remove an old MySQL or SQLite URL before configuring Supabase.\n");
        exit(1);
    }

    foreach (['host', 'database', 'username'] as $setting) {
        if (! is_string($settings[$setting] ?? null) || trim($settings[$setting]) === '') {
            fwrite(STDERR, "Supabase connection details are missing. Open your project > Connect > Session pooler > View parameters.\n");
            fwrite(STDERR, "Set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env, then run php setup.php again.\n");
            fwrite(STDERR, "Use the database password, not the anon or service-role API key. Keep DB_SSLMODE=require.\n");
            exit(1);
        }
    }

    $schema = $settings['search_path'] ?? 'maasim';
    if (! is_string($schema) || ! preg_match('/^[a-z_][a-z0-9_]{0,62}$/D', $schema)
        || str_starts_with($schema, 'pg_')
        || in_array($schema, ['public', 'auth', 'storage', 'extensions', 'realtime', 'supabase_functions', 'supabase_migrations', 'vault', 'graphql', 'graphql_public', 'information_schema'], true)) {
        fwrite(STDERR, "Set DB_SCHEMA to a private application schema such as maasim. Use lowercase letters, numbers and underscores; do not use public or a Supabase system schema.\n");
        exit(1);
    }

    $supabaseHost = str_ends_with($settings['host'], '.supabase.com') || str_ends_with($settings['host'], '.supabase.co');
    if ($supabaseHost && (string) ($settings['port'] ?? '') === '6543') {
        fwrite(STDERR, "Use the Supabase Session pooler (normally port 5432), not the transaction pooler, for this Laravel installation. Copy its matching host, port and username from Connect.\n");
        exit(1);
    }

    if ($supabaseHost && (! in_array($settings['sslmode'] ?? '', ['require', 'verify-ca', 'verify-full'], true) || ($settings['password'] ?? '') === '')) {
        fwrite(STDERR, "Supabase requires your database password and encrypted connections. Set DB_PASSWORD and DB_SSLMODE=require (or verify-full with DB_SSLROOTCERT).\n");
        exit(1);
    }

    try {
        $database->getPdo();
    } catch (Throwable) {
        fwrite(STDERR, "Could not connect to PostgreSQL. Check the project is running, your connection values and password are correct, and your network allows the database port.\n");
        fwrite(STDERR, "For Supabase on an IPv4 network, use the Session pooler details from Connect (normally port 5432). No migrations were run.\n");
        exit(1);
    }

    try {
        $database->statement('CREATE SCHEMA IF NOT EXISTS "'.$schema.'"');
        $database->statement('REVOKE ALL ON SCHEMA "'.$schema.'" FROM PUBLIC');
        foreach (['anon', 'authenticated'] as $role) {
            if ($database->selectOne('SELECT 1 FROM pg_roles WHERE rolname = ?', [$role])) {
                $database->statement('REVOKE ALL ON SCHEMA "'.$schema.'" FROM "'.$role.'"');
            }
        }
    } catch (Throwable) {
        fwrite(STDERR, "Could not prepare the private application schema. Use the project database owner's connection for setup, then rerun it. Existing tables were not reset.\n");
        exit(1);
    }

    echo "PostgreSQL connection verified. Application tables use the private {$schema} schema.\n";
} elseif (in_array($connection, ['mysql', 'mariadb'], true) && ! extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "Enable pdo_mysql and configure your database connection in .env.\n");
    exit(1);
}

runArtisan(['migrate', '--force']);
if (! in_array('--no-seed', $argv, true)) {
    runArtisan(['db:seed', '--force']);
}
runArtisan(['view:clear']);
echo "\nMAASIM is ready. Run php serve.php and open http://127.0.0.1:8000\n";
if (in_array('--no-seed', $argv, true)) {
    echo "For a new empty installation, create the first administrator with php artisan maasim:create-admin\n";
}
