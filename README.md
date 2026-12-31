# Autónyilvántartó rendszer

PHP és MySQL alapú egyetemi beadandó. A webalkalmazás gépjárművek és tulajdonosaik nyilvántartását teszi lehetővé egy modern, magyar nyelvű adminisztrációs felületen.

## A beadandó követelményei

| Követelmény | Megvalósítás |
| --- | --- |
| Webszerver | Apache (XAMPP) |
| Adatbázis | MySQL vagy MariaDB |
| Adatbázishoz kapcsolódó webes szolgáltatás | PHP, PDO, HTML5 és CSS |

## Funkciók

- Áttekintő oldal: négy statisztikai kártya és tulajdonosonkénti grafikus megoszlás.
- Autók listázása, keresése, hozzáadása, módosítása és törlése.
- Személyek listázása, keresése, hozzáadása, módosítása és törlése.
- Tulajdonos és autó összekapcsolása; autóval rendelkező tulajdonos nem törölhető.
- Szerveroldali adatellenőrzés, egyedi rendszám, előkészített PDO-lekérdezések, HTML-kimenet kódolása és CSRF-token a módosító űrlapokon.

## Telepítés Windows 10-en (XAMPP)

1. Telepítsd az XAMPP-ot (PHP 8.x, PDO MySQL és mbstring bővítmény szükséges).
2. Másold a teljes projektmappát a `C:\xampp\htdocs\autonyilvantarto_beadas` mappába. Az `index.php` közvetlenül ebben a mappában legyen.
3. A XAMPP Control Panelben indítsd el az Apache és MySQL szolgáltatást.
4. Nyisd meg a [phpMyAdmin](http://localhost/phpmyadmin/) felületet, válaszd az Importálás fület és importáld az `adatbazis/adatbazis.sql` fájlt. Ez létrehozza az `autonyilvantarto_beadas` adatbázist.
5. Bemutatóadatokhoz új, üres adatbázis esetén egyszer importáld az `adatbazis/mintaadatok.sql` fájlt. A minta 2 tulajdonost és 3 autót tartalmaz. Ezt a lépést kihagyhatod, ha üres nyilvántartást szeretnél.
6. Nyisd meg: [http://localhost/autonyilvantarto_beadas/](http://localhost/autonyilvantarto_beadas/).

Alapértelmezett helyi XAMPP-beállítás: localhost, root felhasználó, üres jelszó. Ha ettől eltér a saját beállításod, másold a `config.example.php` fájlt `config.local.php` néven, és utóbbiban módosítsd a kapcsolat adatait. A helyi beállításokat a Git nem követi.

**Fontos:** a telepítés külön adatbázist használ, nem írja felül az eredeti `autonyilvantarto` vagy `autonyilvantarto_teszt` adatbázist. A mintafájlokat új, üres adatbázissal használd. A meglévő adatbázisra átállás előtt ellenőrizd a sémát és készíts mentést.

## Adatbázis

```mermaid
erDiagram
    SZEMELYEK ||--o{ AUTOK : tulajdonosa
    SZEMELYEK {
        int id PK
        varchar nev
        varchar email
        varchar telefonszam
    }
    AUTOK {
        int id PK
        varchar marka
        varchar tipus
        varchar rendszam UK
        int evjarat
        int szemely_id FK
    }
```

A kapcsolat 1:N: egy személyhez nulla vagy több autó tartozhat, egy autóhoz pontosan egy tulajdonos. Az `autok.szemely_id` idegen kulcs a `szemelyek.id` oszlopra hivatkozik. A törlés szabálya RESTRICT, a kulcs módosításáé CASCADE.

## Projekt felépítése

```text
autonyilvantarto_beadas/
├── index.php                 # Áttekintő oldal
├── kapcsolat.php             # PDO-kapcsolat
├── config.example.php        # Helyi mintakonfiguráció
├── fuggvenyek.php             # Közös segédfüggvények
├── autok/                    # Autók CRUD-műveletei
├── szemelyek/                # Személyek CRUD-műveletei
├── css/style.css             # Megjelenés
├── adatbazis/
│   ├── adatbazis.sql         # Adatbázis és táblák
│   └── mintaadatok.sql       # Kitalált bemutatóadatok
├── .gitignore
└── README.md
```

## Gyors kézi ellenőrzés

- Áttekintés: mintaadatokkal a kártyák értékei: 3, 2, 2, 0.
- Autók: keresés (BMW), új autó, módosítás, törlés.
- Személyek: új személy, módosítás, keresés, autó nélküli személy törlése.
- Azonos rendszám ismételt mentése elutasításra kerül; autóval rendelkező tulajdonos törlése tiltott.

## Korlátok

A projekt helyi oktatási célú alkalmazás, felhasználói bejelentkezés és jogosultságkezelés nélkül. Nyilvános szerverre ebben a formában nem ajánlott telepíteni, és valódi személyes adatokat ne tölts fel GitHubra. A GitHub-tároló a forráskódot tárolja; az alkalmazás futtatásához PHP és adatbázis-kiszolgáló szükséges.
