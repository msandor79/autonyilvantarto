<?php

require_once __DIR__ . "/../kapcsolat.php";

// 1. Munkamenet indítása
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. CSRF-token létrehozása
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// 3. A személy azonosítójának ellenőrzése
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {

    http_response_code(400);
    die("Érvénytelen személyazonosító!");

}

// 4. A kiválasztott személy lekérdezése
$sql = "SELECT id, nev, email, telefonszam
        FROM szemelyek
        WHERE id = :id";

$lekerdezes = $pdo->prepare($sql);

$lekerdezes->execute([
    "id" => $id
]);

$szemely = $lekerdezes->fetch(PDO::FETCH_ASSOC);

// 5. Létezik-e a személy?
if (!$szemely) {

    http_response_code(404);
    die("A keresett személy nem található!");

}

// 6. Kezdeti változók
$hibak = [];
//űrlapkitöltése a három változóba betöltjük az 
//adatbázisból lekérdezett értékeket
$nev = $szemely["nev"] ?? "";
$email = $szemely["email"] ?? "";
$telefonszam = $szemely["telefonszam"] ?? "";

// 7. Az űrlap feldolgozása
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF-token ellenőrzése
    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)) {

        http_response_code(403);
        die("Érvénytelen biztonsági token!");

    }

    // Módosított adatok beolvasása
    $nev = szovegesBemenet($_POST, "nev");

    $email = szovegesBemenet($_POST, "email");

    $telefonszam = szovegesBemenet($_POST, "telefonszam");

    // 8. Adatellenőrzés
    if ($nev === "") {

        $hibak[] = "A név megadása kötelező!";

    } elseif (mb_strlen($nev) > 100) {

        $hibak[] = "A név túl hosszú!";

    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $hibak[] = "Adj meg érvényes e-mail-címet!";

    } elseif (mb_strlen($email) > 100) {

        $hibak[] = "Az e-mail-cím túl hosszú!";

    }

    if (strlen($telefonszam) > 20 ||
        !preg_match('/^\+?[0-9 ()-]{6,20}$/D', $telefonszam) ||
        strlen(preg_replace('/\D/', '', $telefonszam)) < 6) {

        $hibak[] = "Adj meg érvényes telefonszámot!";

    }

    // 9. A módosított adatok mentése
    if (empty($hibak)) {

        $sql = "UPDATE szemelyek
                SET nev = :nev,
                    email = :email,
                    telefonszam = :telefonszam
                WHERE id = :id";

        try {

            $lekerdezes = $pdo->prepare($sql);

            $lekerdezes->execute([
                "nev" => $nev,
                "email" => $email,
                "telefonszam" => $telefonszam,
                "id" => $id
            ]);

            // 10. Visszatérés a listához
            header("Location: lista.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $hibak[] = "Az adatok módosítása sikertelen.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="hu">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Autónyilvántartó - Személy módosítása</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

<div class="dashboard">

    <aside class="sidebar">

        <div class="logo">
            <h2>Autónyilvántartó</h2>
        </div>

        <nav>

            <a href="../index.php">
                Áttekintés
            </a>

            <a href="../autok/lista.php">
                Autók
            </a>

            <a href="lista.php" class="active">
                Személyek
            </a>

        </nav>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <h2>Autónyilvántartó rendszer</h2>

            <span>Adminisztráció</span>

        </header>

        <section class="content">

            <div class="page-heading">

                <div>

                    <h1>Személy adatainak módosítása</h1>

                    <p>A kiválasztott tulajdonos adatainak szerkesztése.</p>

                </div>

            </div>

            <div class="form-container">

                <?php foreach ($hibak as $hiba): ?>

                    <p class="error-message">
                        <?= e($hiba) ?>
                    </p>

                <?php endforeach; ?>

                <form method="POST"
                      action="szerkeszt.php?id=<?= (int)$id ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">

                    <label for="nev">Név</label>

                    <input type="text"
                           id="nev"
                           name="nev"
                           maxlength="100"
                           value="<?= e($nev) ?>"
                           required>

                    <label for="email">E-mail-cím</label>

                    <input type="email"
                           id="email"
                           name="email"
                           maxlength="100"
                           value="<?= e($email) ?>"
                           required>

                    <label for="telefonszam">Telefonszám</label>

                    <input type="tel"
                           id="telefonszam"
                           name="telefonszam"
                           maxlength="20"
                           value="<?= e($telefonszam) ?>"
                           required>

                    <div class="form-buttons">

                        <button type="submit"
                                class="add-button">

                            Módosítás mentése

                        </button>

                        <a href="lista.php"
                           class="cancel-button">

                            Mégse

                        </a>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

</body>

</html>
