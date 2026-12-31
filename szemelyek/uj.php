<?php

require_once __DIR__ . "/../kapcsolat.php";

// 1. Munkamenet indítása
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Biztonsági token létrehozása
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// 3. Kezdeti változók
$hibak = [];

$nev = "";
$email = "";
$telefonszam = "";

// 4. Az űrlap feldolgozása
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Biztonsági token ellenőrzése
    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)) {

        http_response_code(403);
        die("Érvénytelen biztonsági token!");

    }

    // 5. Adatok beolvasása
    $nev = szovegesBemenet($_POST, "nev");
    $email = szovegesBemenet($_POST, "email");
    $telefonszam = szovegesBemenet($_POST, "telefonszam");

    // 6. Adatok ellenőrzése
    if ($nev === "") {

        $hibak[] = "A név megadása kötelező!";

    } elseif (mb_strlen($nev) > 100) {

        $hibak[] = "A név túl hosszú!";

    }

    //e-mail cím formátumának ellenőrzése
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $hibak[] = "Adj meg érvényes e-mail-címet!";

        //szöveg hosszának ellenőrzése varchar(100) a felhasználó ne adhasson meg 
        //ennél hosszab nevet és az ékezerzes karaktereket is karakter ként számolja
    } elseif (mb_strlen($email) > 100) {

        $hibak[] = "Az e-mail-cím túl hosszú!";

    }

    //telefonszám elleőrzése
    if (strlen($telefonszam) > 20 ||
    !preg_match('/^\+?[0-9 ()-]{6,20}$/D', $telefonszam) ||
    strlen(preg_replace('/\D/', '', $telefonszam)) < 6) {

    $hibak[] = "Adj meg érvényes telefonszámot!";

    }

    // 7. Mentés az adatbázisba
    if (empty($hibak)) {

    //a három mező három paraméter segítségével mentjük az adatokat
        $sql = "INSERT INTO szemelyek
                    (nev, email, telefonszam)
                VALUES
                    (:nev, :email, :telefonszam)";

        try {

            $lekerdezes = $pdo->prepare($sql);

            $lekerdezes->execute([
                "nev" => $nev,
                "email" => $email,
                "telefonszam" => $telefonszam
            ]);

            // 8. Visszatérés a listához
            //előnye, hogy sikeres mentés után a listázó oldal frissítése nem küldi 
            //ismét a korábbi POST- kérést
            header("Location: lista.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $hibak[] = "Az adatbázisba történő mentés sikertelen.";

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

    <title>Autónyilvántartó - Új személy</title>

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

                    <h1>Új személy felvétele</h1>

                    <p>Új tulajdonos rögzítése a nyilvántartásban.</p>

                </div>

            </div>

            <div class="form-container">

                <?php foreach ($hibak as $hiba): ?>

                    <p class="error-message">
                        <?= e($hiba) ?>
                    </p>

                <?php endforeach; ?>

                <form method="POST" action="uj.php">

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

                            Személy mentése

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
