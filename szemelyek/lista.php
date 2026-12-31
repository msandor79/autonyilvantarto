<?php
//betölti a már elkészített adatbázis-kapcsolati fájlunkat
//../ azt jelenti, hogy egy könyvtárszinttel feljebb lépünk
require_once __DIR__ . "/../kapcsolat.php";

require_once __DIR__ . "/../fuggvenyek.php";

// 1. Munkamenet indítása
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. CSRF-token létrehozása
//véletlenszerű adatok előállítása a biztonsági tokenhez
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// 3. Visszajelzések beolvasása
//a sikeres és sikertelen műveletek tárolása
$siker = $_SESSION["siker"] ?? "";
$hiba = $_SESSION["hiba"] ?? "";

//már beolvasott üzenetek eltávolítása
unset($_SESSION["siker"], $_SESSION["hiba"]);

// 4. Keresési kifejezés beolvasása
$kereses = $_GET["kereses"] ?? "";

//keresési paraméter típusának ellenőrzése
$kereses = is_string($kereses) ? trim($kereses) : "";

// 5. Személyek és autóik lekérdezése
$sql = "SELECT
            szemelyek.id,
            szemelyek.nev,
            szemelyek.email,
            szemelyek.telefonszam,
            COUNT(autok.id) AS autok_szama
        FROM szemelyek
        LEFT JOIN autok
            ON szemelyek.id = autok.szemely_id";

// 6. Keresési feltételek
if ($kereses !== "") {

    $sql .= " WHERE szemelyek.nev LIKE :nev
              OR szemelyek.email LIKE :email
              OR szemelyek.telefonszam LIKE :telefon";

}

// 7. Csoportosítás és rendezés személyenként
$sql .= " GROUP BY
            szemelyek.id,
            szemelyek.nev,
            szemelyek.email,
            szemelyek.telefonszam
          ORDER BY szemelyek.nev ASC";

// 8. Lekérdezés előkészítése
$lekerdezes = $pdo->prepare($sql);

// 9. Lekérdezés végrehajtása
if ($kereses !== "") {

    $minta = "%" . $kereses . "%";

    $lekerdezes->execute([
        "nev" => $minta,
        "email" => $minta,
        "telefon" => $minta
    ]);

} else {

    $lekerdezes->execute();

}

// 10. Adatok betöltése
//fetchAll():Az összes hátralévő rekordot egy tömbbe gyűjti
//PDO::FETCH_ASSOC  Az oszlopneveket használja tömbkulcsként
$szemelyek = $lekerdezes->fetchAll(PDO::FETCH_ASSOC);

// 11. Statisztikák
//az adatbázisban számolja meg az összes személyt
$szemelyekSzama = $pdo->query(
    "SELECT COUNT(*) FROM szemelyek"
)->fetchColumn();

$talalatokSzama = count($szemelyek);

?>




<!DOCTYPE html>
<html lang="hu">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Autónyilvántartó - Személyek</title>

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

                    <h1>Személyek listája</h1>

                    <p>A nyilvántartott tulajdonosok adatai.</p>

                </div>
                <a href="uj.php" class="add-button">+ Új személy felvétele</a>

            </div>


                <?php if ($siker !== ""): ?>

                    <div class="alert-success">
                        <?= e($siker) ?>
                    </div>

                <?php endif; ?>

                <?php if ($hiba !== ""): ?>

                    <div class="alert-error">
                        <?= e($hiba) ?>
                    </div>

                <?php endif; ?>


            <div class="statistics">

            <div class="stat-card">

                <h3>Nyilvántartott személyek</h3>

                <p><?= (int)$szemelyekSzama ?></p>

        </div>

        <div class="stat-card">

            <h3>Keresési találatok</h3>

            <p><?= (int)$talalatokSzama ?></p>

        </div>

        </div>


        <form method="GET"
              action="lista.php"
              class="search-form">

            <!--a value keresési művelet után is megjeleníti a felhasználó által 
            beírt keresési kifejezést -->    
            <input
                type="text"
                name="kereses"
                placeholder="Keresés név, e-mail vagy telefon alapján..."
                value="<?= e($kereses) ?>"
            >

            <button type="submit">
                Keresés
            </button>

            <a href="lista.php">
                Összes személy
            </a>

        </form>



            <div class="table-container">

                <table>

                    <thead>

                        <tr>

                            <th>Azonosító</th>
                            <th>Név</th>
                            <th>E-mail</th>
                            <th>Telefonszám</th>
                            <th>Autók száma</th>
                            <th>Műveletek</th>

                        </tr>

                    </thead>

                    
                    <tbody>

                        <?php if (empty($szemelyek)): ?>

                            <tr>
                                <td colspan="6">

                                    <?php if ($kereses !== ""): ?>

                                        Nincs a keresésnek megfelelő személy.

                                    <?php else: ?>

                                        Nincs nyilvántartott személy.

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($szemelyek as $szemely): ?>

                                <tr>

                                    <td>
                                        <?= (int)$szemely["id"] ?>
                                    </td>

                                    <td>
                                        <?= e($szemely["nev"] ?? "") ?>
                                    </td>

                                    <td>
                                        <?= e($szemely["email"] ?? "") ?>
                                    </td>

                                    <td>
                                        <?= e($szemely["telefonszam"] ?? "") ?>
                                    </td>

                                    <td>
                                        <span class="car-count">
                                            <?= (int)$szemely["autok_szama"] ?>
                                        </span>
                                    </td>

                                    <td>

                                        <a href="szerkeszt.php?id=<?= (int)$szemely["id"] ?>"
                                            class="edit-link">

                                            Módosítás

                                        </a>
                                        <!--Ez a feltétel dönti el, hogy megjelenjen-e a törlési űrlap-->
                                        <?php if ((int)$szemely["autok_szama"] === 0): ?>

                                            <form method="POST"
                                                  action="torles.php"
                                                  onsubmit="return confirm('Biztosan törölni szeretnéd ezt a személyt?');"
                                                  style="display: inline;">

                                                <input type="hidden"
                                                        name="id"
                                                        value="<?= (int)$szemely["id"] ?>">

                                                <input type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION["csrf_token"]) ?>">

                                                <button type="submit"
                                                        class="delete-button">

                                                        Törlés

                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="delete-disabled"
                                                    title="A személyhez autó tartozik.">

                                                    Törlés tiltva

                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>


                </table>

            </div>

        </section>

    </main>

</div>

</body>

</html>
