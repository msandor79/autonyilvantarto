<?php

require_once __DIR__ . "/../kapcsolat.php";

/* a POST önmagában még nem teljes védelem egy másik veboldal is megpróbálhat
olyan kérést küldeni, amely törlést kezdemémyez és ezzel ellenőrizzük,
hogy a kérés valóban a saját alkalmazásunkból indult-e */


// 1. Munkamenet indítása
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Csak POST-kérést fogadunk el
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");
    die("Nem engedélyezett kérés!");
}

// 3. CSRF biztonsági token ellenőrzése
$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    die("Érvénytelen biztonsági token!");
}

// 4. Az autó azonosítójának ellenőrzése
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    die("Érvénytelen autóazonosító!");
}

// 5. A kiválasztott autó törlése
$sql = "DELETE FROM autok WHERE id = :id";

$lekerdezes = $pdo->prepare($sql);

$lekerdezes->execute([
    "id" => $id
]);

// 6. A törlés eredményének ellenőrzése
if ($lekerdezes->rowCount() === 0) {
    http_response_code(404);
    die("A törölni kívánt autó nem található!");
}

// 7. Visszatérés az autók listájához
header("Location: lista.php");
exit;
