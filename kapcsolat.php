<?php

require_once __DIR__ . "/fuggvenyek.php";

// Az alkalmazás ne jelenítsen meg belső adatbázis-hibákat a böngészőben.
ini_set("display_errors", "0");
ini_set("log_errors", "1");
set_exception_handler(function (Throwable $e): void {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Váratlan alkalmazáshiba történt.");
});

// A helyi beállítások nem kerülnek a GitHubra.
// XAMPP alapbeállításokkal a mintafájl külön konfigurálás nélkül működik.
$helyiKonfig = __DIR__ . "/config.local.php";
$config = require (is_file($helyiKonfig) ? $helyiKonfig : __DIR__ . "/config.example.php");

try {
    $pdo = new PDO(
        "mysql:host=" . $config["host"] . ";dbname=" . $config["dbname"] . ";charset=utf8mb4",
        $config["username"],
        $config["password"],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Az adatbázis-kapcsolat sikertelen. Ellenőrizd a beállításokat és az adatbázist.");
}
