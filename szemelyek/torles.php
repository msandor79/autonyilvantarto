<?php

require_once __DIR__ . "/../kapcsolat.php";

// 1. Munkamenet indítása
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Csak POST-kérés engedélyezett
//megakadályozza, hogy valaki egyszerűen egy URL megnyitásával 
//törlési műveletet kezdeményezzen
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);
    header("Allow: POST");

    die("Nem engedélyezett kérés!");

}

// 3. CSRF-token ellenőrzése
$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {

    http_response_code(403);

    die("Érvénytelen biztonsági token!");

}

// 4. A személy azonosítójának ellenőrzése
$id = filter_input(
    INPUT_POST,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    $_SESSION["hiba"] = "Érvénytelen személyazonosító!";

    header("Location: lista.php");
    exit;

}

try {

    // 5. Kapcsolódó autók megszámlálása
    $sql = "SELECT COUNT(*)
            FROM autok
            WHERE szemely_id = :id";

    $lekerdezes = $pdo->prepare($sql);

    $lekerdezes->execute([
        "id" => $id
    ]);

    $autokSzama = (int)$lekerdezes->fetchColumn();

    // 6. Autóval rendelkező személy védelme
    if ($autokSzama > 0) {

        $_SESSION["hiba"] =
            "A személy nem törölhető, mert "
            . $autokSzama .
            " autó tartozik hozzá.";

        header("Location: lista.php");
        exit;

    }

    // 7. A személy törlése
    $sql = "DELETE FROM szemelyek
            WHERE id = :id";

    $lekerdezes = $pdo->prepare($sql);

    $lekerdezes->execute([
        "id" => $id
    ]);

    // 8. A törlés eredményének ellenőrzése
    //DELETE művelet után megadja, hogy hány rekordot érintett az utasítás
    if ($lekerdezes->rowCount() === 0) {

        $_SESSION["hiba"] =
            "A törölni kívánt személy nem található!";

    } else {

        $_SESSION["siker"] =
            "A személy törlése sikeres.";

    }

} catch (PDOException $e) {

    // 9. Adatbázishibák kezelése
    error_log($e->getMessage());

    //1451-es hibakódja akkor jelentkezhet, ha egy kapcsolódó rekordokkal 
    //rendelkező szülőrekord törlését vagy módosítását az idegen kulcs megakadályozza
    if ((int)($e->errorInfo[1] ?? 0) === 1451) {

        $_SESSION["hiba"] =
            "A személy nem törölhető, mert kapcsolódó rekord tartozik hozzá.";

    } else {

        $_SESSION["hiba"] =
            "A személy törlése sikertelen.";

    }

}

// 10. Visszatérés a listához
header("Location: lista.php");
exit;
