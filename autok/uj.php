<?php

require_once __DIR__ . "/../kapcsolat.php";

csrfInditas();

$hibak = [];

$marka = "";
$tipus = "";
$rendszam = "";
$evjarat = "";
$szemely_id = "";

// Személyek lekérdezése az adatbázisból
$szemelyek = $pdo->query(
    "SELECT id, nev FROM szemelyek ORDER BY nev"
)->fetchAll(PDO::FETCH_ASSOC);

// Űrlap feldolgozása
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    csrfEllenorzes();

    $marka = szovegesBemenet($_POST, "marka");
    $tipus = szovegesBemenet($_POST, "tipus");
    $rendszam = mb_strtoupper(szovegesBemenet($_POST, "rendszam"), "UTF-8");
    $evjarat = szovegesBemenet($_POST, "evjarat");
    $szemely_id = szovegesBemenet($_POST, "szemely_id");

    // Ellenőrzések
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
        $ellenorzes = $pdo->prepare("SELECT COUNT(*) FROM autok WHERE rendszam = :rendszam");
        $ellenorzes->execute(["rendszam" => $rendszam]);
        if ((int)$ellenorzes->fetchColumn() > 0) {
            $hibak[] = "Ez a rendszám már szerepel a nyilvántartásban!";
        }
    }

    // Ha nincs hiba, mentés az adatbázisba
    if (empty($hibak)) {

        $sql = "INSERT INTO autok
                (marka, tipus, rendszam, evjarat, szemely_id)
                VALUES
                (:marka, :tipus, :rendszam, :evjarat, :szemely_id)";

        try {
            $lekerdezes = $pdo->prepare($sql);

            $lekerdezes->execute([
                "marka" => $marka,
                "tipus" => $tipus,
                "rendszam" => $rendszam,
                "evjarat" => (int)$evjarat,
                "szemely_id" => (int)$szemely_id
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
}

?>

<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Új autó felvétele</title>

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
                    <h1>Új autó felvétele</h1>
                    <p>Adja meg a gépjármű adatait.</p>
                </div>
            </div>

            <div class="form-container">

                <?php foreach ($hibak as $hiba): ?>
                    <p class="error-message">
                        <?= e($hiba) ?>
                    </p>
                <?php endforeach; ?>

                <form method="POST" action="uj.php">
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
                                value="<?= e($szemely["id"]) ?>"
                                <?= (string)$szemely_id === (string)$szemely["id"] ? "selected" : "" ?>
                            >
                                <?= e($szemely["nev"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <div class="form-buttons">

                        <button type="submit" class="add-button">
                            Autó mentése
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
