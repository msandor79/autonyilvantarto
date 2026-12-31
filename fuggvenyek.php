<?php

// HTML-kimenet biztonságos megjelenítése.
function e(string $ertek): string
{
    return htmlspecialchars($ertek, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

// Tömbként küldött vagy hiányzó bemenet kezelése.
function szovegesBemenet(array $adatok, string $kulcs): string
{
    $ertek = $adatok[$kulcs] ?? "";
    return is_string($ertek) ? trim($ertek) : "";
}

function csrfInditas(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
}

function csrfEllenorzes(): void
{
    $token = $_POST["csrf_token"] ?? "";
    if (empty($_SESSION["csrf_token"]) ||
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Érvénytelen biztonsági token!");
    }
}
