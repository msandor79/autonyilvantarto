-- Kizárólag új, üres autonyilvantarto_beadas adatbázishoz. Egy alkalommal futtasd!
-- Minden adat szemléltető, kitalált adat.
USE autonyilvantarto_beadas;
START TRANSACTION;
INSERT INTO szemelyek (nev, email, telefonszam)
VALUES ('Teszt Péter', 'peter@example.com', '+36 00 000 0001');
SET @peter_id = LAST_INSERT_ID();
INSERT INTO szemelyek (nev, email, telefonszam)
VALUES ('Teszt Anna', 'anna@example.com', '+36 00 000 0002');
SET @anna_id = LAST_INSERT_ID();

INSERT INTO autok (marka, tipus, rendszam, evjarat, szemely_id) VALUES
    ('BMW', '320d', 'ABC-123', 2015, @peter_id),
    ('Audi', 'A4', 'DEF-456', 2018, @peter_id),
    ('Opel', 'Astra', 'GHI-789', 2012, @anna_id);
COMMIT;
