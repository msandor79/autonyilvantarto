<?php

// 1. Adatbázis-kapcsolat betöltése
//__DIR__az aktuális PHP-fájl könyvtárának elérési útvonalát adja vissza
require_once __DIR__ . "/kapcsolat.php";

require_once __DIR__ . "/fuggvenyek.php";

// 2. Nyilvántartott autók száma
$autokSzama = (int)$pdo->query(
    "SELECT COUNT(*) FROM autok"
)->fetchColumn();

// 3. Nyilvántartott személyek száma
$szemelyekSzama = (int)$pdo->query(
    "SELECT COUNT(*) FROM szemelyek"
)->fetchColumn();

// 4. Autóval rendelkező személyek száma
$tulajdonosokSzama = (int)$pdo->query(
    "SELECT COUNT(DISTINCT szemely_id)
     FROM autok"
)->fetchColumn();

// 5. Autó nélküli személyek száma
$autoNelkuliekSzama = (int)$pdo->query(
    "SELECT COUNT(*)
     FROM szemelyek
     WHERE NOT EXISTS (
         SELECT 1
         FROM autok
         WHERE autok.szemely_id = szemelyek.id
     )"
)->fetchColumn();

// 6. Autók megoszlása tulajdonosonként
$sql = "SELECT
            szemelyek.id,
            szemelyek.nev,
            COUNT(autok.id) AS autok_szama
        FROM szemelyek
        LEFT JOIN autok
            ON szemelyek.id = autok.szemely_id
        GROUP BY szemelyek.id, szemelyek.nev
        ORDER BY autok_szama DESC,
                 szemelyek.nev ASC";

$lekerdezes = $pdo->query($sql);

// 7. Az eredmények betöltése tömbbe
$tulajdonosok = $lekerdezes->fetchAll(
    PDO::FETCH_ASSOC
);

?>


<!DOCTYPE html>
<html lang="hu">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Autónyilvántartó - Áttekintés</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="dashboard">

    <!-- Bal oldali navigáció -->

    <aside class="sidebar">

        <div class="logo">
            <h2>Autónyilvántartó</h2>
        </div>

        <nav>

            <a href="index.php" class="active">
                Áttekintés
            </a>

            <a href="autok/lista.php">
                Autók
            </a>

            <a href="szemelyek/lista.php">
                Személyek
            </a>

        </nav>

    </aside>

    <!-- Fő tartalom -->

    <main class="main-content">

        <header class="topbar">

            <h2>Autónyilvántartó rendszer</h2>

            <span>Adminisztráció</span>

        </header>

        <section class="content">

            <div class="page-heading">

                <div>

                    <h1>Áttekintés</h1>

                    <p>A nyilvántartás legfontosabb adatai.</p>

                </div>

            </div>

            <!-- Statisztikai kártyák -->

            <div class="dashboard-statistics">

                <div class="stat-card">

                    <h3>Nyilvántartott autók</h3>

                    <p><?= $autokSzama ?></p>

                </div>

                <div class="stat-card">

                    <h3>Nyilvántartott személyek</h3>

                    <p><?= $szemelyekSzama ?></p>

                </div>

                <div class="stat-card">

                    <h3>Autóval rendelkező személyek</h3>

                    <p><?= $tulajdonosokSzama ?></p>

                </div>

                <div class="stat-card">

                    <h3>Autó nélküli személyek</h3>

                    <p><?= $autoNelkuliekSzama ?></p>

                </div>

            </div>

            <!-- Tulajdonosonkénti grafikus összesítés -->

            <div class="chart-container">

                <h2 class="section-title">
                    Autók megoszlása tulajdonosonként
                </h2>

                <?php if (empty($tulajdonosok)): ?>

                    <p class="empty-message">
                        Nincs nyilvántartott személy.
                    </p>

                <?php else: ?>

                    <?php foreach ($tulajdonosok as $tulajdonos): ?>

                        <?php

                        $darab = (int)$tulajdonos["autok_szama"];

                        if ($autokSzama > 0) {

                            $szazalek = ($darab / $autokSzama) * 100;

                        } else {

                            $szazalek = 0;

                        }

                        ?>

                        <div class="chart-item">

                            <div class="chart-info">

                                <span class="chart-name">

                                    <?= e($tulajdonos["nev"]) ?>

                                </span>

                                <span class="chart-value">

                                    <?= $darab ?> autó ·

                                    <?= number_format($szazalek, 2, ",", " ") ?>%

                                </span>

                            </div>

                            <div class="chart-track">

                                <div class="chart-fill"
                                    style="width: <?= number_format($szazalek, 2, ".", "") ?>%;">
                                </div>

                            </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

            </div>

        <!-- Gyors műveletek -->

        <div class="quick-actions-container">

            <h2 class="section-title">
                Gyors műveletek
            </h2>

            <div class="quick-actions">

                <a href="autok/uj.php"
                    class="quick-action primary-action">

                    + Új autó felvétele

                </a>

                <a href="szemelyek/uj.php"
                    class="quick-action primary-action">

                    + Új személy felvétele

                </a>

                <a href="autok/lista.php"
                    class="quick-action secondary-action">

                    Autók listája

                </a>

                <a href="szemelyek/lista.php"
                    class="quick-action secondary-action">

                    Személyek listája

                </a>

            </div>

        </div>
                




        </section>

    </main>

</div>

</body>

</html>
