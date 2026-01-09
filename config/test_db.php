<?php
declare(strict_types=1);

$host = 'mysql-1205a221-gmoon-f51ff.g.aivencloud.com';
$port = 18936;
$db   = 'if0_40835904_demo';
$user = 'avnadmin';
$pass = '여기에비번'; // config랑 동일

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "OK: connected<br>";
    echo "server=" . $pdo->query("SELECT VERSION() v")->fetch()['v'] . "<br>";
    echo "now=" . $pdo->query("SELECT NOW() n")->fetch()['n'] . "<br>";
} catch (Throwable $e) {
    echo "<pre>";
    echo "FAIL\n";
    echo $e->getMessage();
    echo "\n</pre>";
}
