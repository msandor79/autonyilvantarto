<?php
// 1. Kapcsolódás az adatbázishoz
//../ egy szintel feljebb lépünk a mapparendszerben
require_once __DIR__ . "/../kapcsolat.php";

require_once __DIR__ . "/../fuggvenyek.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Keresési érték átvétele
//$_GET: a böngésző címsorából
// érkező keresési értéket olvassa ki
$kereses = szovegesBemenet($_GET, "kereses");

// Autók és tulajdonosok lekérdezése
$sql = "SELECT
            autok.id,
            autok.marka,
            autok.tipus,
            autok.rendszam,
            autok.evjarat,
            szemelyek.nev AS tulajdonos
        FROM autok
        /*Ez összekapcsolja az autókat a tulajdonosokkal*/
        INNER JOIN szemelyek
            ON autok.szemely_id = szemelyek.id";

if ($kereses !== "") {
//LIKE: részleges egyezés alapján keres az adatbázisban
    $sql .= " WHERE autok.marka LIKE :marka
              OR autok.tipus LIKE :tipus
              OR autok.rendszam LIKE :rendszam";
}

$sql .= " ORDER BY autok.id";

$lekerdezes = $pdo->prepare($sql);

if ($kereses !== "") {
    $minta = "%" . $kereses . "%";

    $lekerdezes->execute([
        "marka" => $minta,
        "tipus" => $minta,
        "rendszam" => $minta
    ]);
} else {
    $lekerdezes->execute();
}

$autok = $lekerdezes->fetchAll();

// Autók számának lekérdezése
//COUNT(*): megszámolja a táblában található rekordokat
$autokSzama = $pdo->query(
    "SELECT COUNT(*) FROM autok"
)->fetchColumn();

// Személyek számának lekérdezése
$szemelyekSzama = $pdo->query(
    "SELECT COUNT(*) FROM szemelyek"
)->fetchColumn();

?>


<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Autónyilvántartó - Autók</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="dashboard">

    <!-- Bal oldali menü -->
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


    <!-- Fő tartalom -->
    <main class="main-content">

        <header class="topbar">
            <h2>Autónyilvántartó rendszer</h2>
            <span>Adminisztráció</span>
        </header>


        <section class="content">

            
            <div class="page-heading">
                <div>
                     <h1>Autók listája</h1>
                    <p>A nyilvántartott gépjárművek adatai.</p>
                </div>

                    <a href="uj.php" class="add-button">
                        + Új autó felvétele
                    </a>
                </div>

            <!-- Statisztikai kártyák -->

            <div class="statistics">

                <div class="stat-card">
                    <h3>Nyilvántartott autók</h3>
                    <p><?= e((string)$autokSzama) ?></p>
                </div>

            <div class="stat-card">
                <h3>Nyilvántartott személyek</h3>
                 <p><?= e((string)$szemelyekSzama) ?></p>
            </div>

            </div>

            <!-- Keresőmező -->

            <form method="GET" action="lista.php" class="search-form">

                <input
                    type="text"
                    name="kereses"
                    placeholder="Keresés rendszám, márka vagy típus alapján..."
                    value="<?= e($kereses) ?>"
                >

                <button type="submit">Keresés</button>

                <a href="lista.php">Összes autó</a>

            </form>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Azonosító</th>
                            <th>Márka</th>
                            <th>Típus</th>
                            <th>Rendszám</th>
                            <th>Évjárat</th>
                            <th>Tulajdonos</th>
                            <th>Műveletek</th>
                        </tr>
                    </thead>

                    <tbody>
                    <!--  Az adatok megjelenítése
                    addig fut míg van lekérdezési eredmény-->
                    <?php if (empty($autok)): ?>
                        <tr>
                            <td colspan="7"><?= $kereses !== "" ? "Nincs a keresésnek megfelelő autó." : "Nincs nyilvántartott autó." ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($autok as $auto): ?>

                        <tr>
                            <!--a függvény biztonságosabbá teszi
                             a HTML-ben megjelenített adatokat-->
                            <td><?= e($auto["id"]) ?></td>
                            <td><?= e($auto["marka"]) ?></td>
                            <td><?= e($auto["tipus"]) ?></td>
                            <td><?= e($auto["rendszam"]) ?></td>
                            <td><?= e($auto["evjarat"]) ?></td>
                            <td><?= e($auto["tulajdonos"]) ?></td>
                            <td><a href="szerkeszt.php?id=<?= (int)$auto["id"] ?>"
                                class="edit-link">
                                Módosítás </a> 
                                <!--az adatokat POST-kéréssel küldjük el--> 
                                <form method="POST" action="torles.php"
                                      onsubmit="return confirm('Biztosan törölni szeretnéd ezt az autót?');"
                                      style="display: inline;">
                                    
                                    <!--az autó azonosítóját rejtett mezőben adjuk át -->   
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$auto["id"] ?>"
                                    >
                                    <!--csrf_token:kérés biztonsági ellenőrzéséhez szükséges token-->
                                    <input
                                        type="hidden"
                                        name="csrf_token" 
                                         value="<?= e($_SESSION["csrf_token"]) ?>"
                                    >

                                    <button type="submit" class="delete-button">
                                        Törlés
                                    </button>
                                    

                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
