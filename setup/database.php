<?php

// Use local XAMPP defaults only for the initial installation.
chdir(dirname(__DIR__));
if (is_file('.env')) {
    throw new RuntimeException('Existing .env left untouched.');
}
$user = trim(getenv('PHARMACY_DB_USER') ?: 'root');
$port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
$password = (string) getenv('PHARMACY_DB_PASSWORD');
if (! preg_match('/^[a-zA-Z0-9_.-]+$/D', $user) || $port < 1 || $port > 65535) {
    throw new RuntimeException('Check your MySQL username and port.');
}
$db = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", $user, $password);
$db->exec('CREATE DATABASE IF NOT EXISTS '.chr(96).'pharmacy mis'.chr(96).' CHARACTER SET utf8mb4');
if ($db->query("SELECT count(*) FROM information_schema.tables WHERE table_schema='pharmacy mis'")->fetchColumn()) {
    throw new RuntimeException('Database contains tables. Restore the matching .env for an existing installation or use an empty database.');
}
$env = str_replace(['DB_USERNAME=root', 'DB_PORT=3306', 'DB_PASSWORD='], [
    "DB_USERNAME=$user", "DB_PORT=$port", 'DB_PASSWORD="'.addcslashes($password, '\\"$').'"',
], file_get_contents('.env.example'));
require 'vendor/autoload.php';
$parsed = Dotenv\Dotenv::parse($env);
if (($parsed['DB_PASSWORD'] ?? null) !== $password) {
    throw new RuntimeException('Could not encode the local password.');
}
if (! file_put_contents('.env', $env, LOCK_EX)) {
    exit(1);
}
