<?php

require_once __DIR__ . "/../kapcsolat.php";

csrfInditas();

// Az autó azonosítójának átvétele
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    die("Érvénytelen autóazonosító!");
}

// Az autó adatainak lekérdezése
$sql = "SELECT * FROM autok WHERE id = :id";
$lekerdezes = $pdo->prepare($sql);
$lekerdezes->execute(["id" => $id]);

$auto = $lekerdezes->fetch(PDO::FETCH_ASSOC);

if (!$auto) {
    http_response_code(404);
    die("A keresett autó nem található!");
}

// Személyek lekérdezése
$szemelyek = $pdo->query(
    "SELECT id, nev FROM szemelyek ORDER BY nev"
)->fetchAll(PDO::FETCH_ASSOC);

$hibak = [];

// Űrlap feldolgozása
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrfEllenorzes();

    $marka = szovegesBemenet($_POST, "marka");
    $tipus = szovegesBemenet($_POST, "tipus");
    $rendszam = mb_strtoupper(szovegesBemenet($_POST, "rendszam"), "UTF-8");
    $evjarat = szovegesBemenet($_POST, "evjarat");
    $szemely_id = szovegesBemenet($_POST, "szemely_id");

    if ($marka === "") {
        $hibak[] = "A márka megadása kötelező!";
    } elseif (mb_strlen($marka, "UTF-8") > 50) {
        $hibak[] = "A márka legfeljebb 50 karakter lehet!";
    }

    if ($tipus === "") {
        $hibak[] = "A típus megadása kötelező!";
    } elseif (mb_strlen($tipus, "UTF-8") > 50) {
        $hibak[] = "A típus legfeljebb 50 karakter lehet!";
    }

    if (!preg_match('/^[A-Z0-9][A-Z0-9 -]{3,13}[A-Z0-9]$/D', $rendszam)) {
        $hibak[] = "A rendszám 5–15 karakterből állhat (betű, szám, kötőjel, szóköz).";
    }

    if (
        !ctype_digit($evjarat) ||
        (int)$evjarat < 1886 ||
        (int)$evjarat > 2100
    ) {
        $hibak[] = "Adj meg érvényes évjáratot!";
    }

    $ervenyesTulajdonos = false;

    foreach ($szemelyek as $szemely) {
        if ((string)$szemely["id"] === $szemely_id) {
            $ervenyesTulajdonos = true;
            break;
        }
    }

    if (!$ervenyesTulajdonos) {
        $hibak[] = "Válassz érvényes tulajdonost!";
    }

    // A rendszám egyedisége (módosításkor a saját rekord nem számít).
    if (empty($hibak)) {
        $ellenorzes = $pdo->prepare("SELECT COUNT(*) FROM autok WHERE rendszam = :rendszam AND id <> :id");
        $ellenorzes->execute(["rendszam" => $rendszam, "id" => $id]);
        if ((int)$ellenorzes->fetchColumn() > 0) {
            $hibak[] = "Ez a rendszám már szerepel a nyilvántartásban!";
        }
    }

    // Adatok módosítása
    if (empty($hibak)) {

        $sql = "UPDATE autok SET
                    marka = :marka,
                    tipus = :tipus,
                    rendszam = :rendszam,
                    evjarat = :evjarat,
                    szemely_id = :szemely_id
                WHERE id = :id";

        try {
            $lekerdezes = $pdo->prepare($sql);

            $lekerdezes->execute([
                "marka" => $marka,
                "tipus" => $tipus,
                "rendszam" => $rendszam,
                "evjarat" => (int)$evjarat,
                "szemely_id" => (int)$szemely_id,
                "id" => $id
            ]);

            header("Location: lista.php");
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $hibak[] = (int)($e->errorInfo[1] ?? 0) === 1062
                ? "Ez a rendszám már szerepel a nyilvántartásban!"
                : "Az autó mentése sikertelen.";
        }
    }

} else {

    // Az eredeti adatok megjelenítése
    $marka = $auto["marka"];
    $tipus = $auto["tipus"];
    $rendszam = $auto["rendszam"];
    $evjarat = (string)$auto["evjarat"];
    $szemely_id = (string)$auto["szemely_id"];
}

?>

<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Autó adatainak módosítása</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard">

    <aside class="sidebar">
        <div class="logo">
            <h2>Autónyilvántartó</h2>
        </div>

        <nav>
            <a href="../index.php">Áttekintés</a>
            <a href="lista.php" class="active">Autók</a>
            <a href="../szemelyek/lista.php">Személyek</a>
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
                    <h1>Autó adatainak módosítása</h1>
                    <p>Módosítsd a kiválasztott gépjármű adatait.</p>
                </div>
            </div>

            <div class="form-container">

                <?php foreach ($hibak as $hiba): ?>
                    <p class="error-message">
                        <?= e($hiba) ?>
                    </p>
                <?php endforeach; ?>

                <form method="POST" action="szerkeszt.php?id=<?= (int)$id ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">

                    <label>Márka</label>
                    <input
                        type="text"
                        name="marka"
                        maxlength="50"
                        value="<?= e($marka) ?>"
                        required
                    >

                    <label>Típus</label>
                    <input
                        type="text"
                        name="tipus"
                        maxlength="50"
                        value="<?= e($tipus) ?>"
                        required
                    >

                    <label>Rendszám</label>
                    <input
                        type="text"
                        name="rendszam"
                        maxlength="15"
                        value="<?= e($rendszam) ?>"
                        required
                    >

                    <label>Évjárat</label>
                    <input
                        type="number"
                        name="evjarat"
                        value="<?= e($evjarat) ?>"
                        min="1886"
                        max="2100"
                        required
                    >

                    <label>Tulajdonos</label>

                    <select name="szemely_id" required>
                        <option value="">Válassz tulajdonost</option>

                        <?php foreach ($szemelyek as $szemely): ?>
                            <option
                                value="<?= (int)$szemely["id"] ?>"
                                <?= (string)$szemely_id === (string)$szemely["id"] ? "selected" : "" ?>
                            >
                                <?= e($szemely["nev"]) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <div class="form-buttons">

                        <button type="submit" class="add-button">
                            Módosítás mentése
                        </button>

                        <a href="lista.php" class="cancel-button">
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
