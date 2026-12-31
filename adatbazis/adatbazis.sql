-- Autónyilvántartó – új helyi adatbázis, nem töröl meglévő adatokat.
CREATE DATABASE IF NOT EXISTS autonyilvantarto_beadas
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autonyilvantarto_beadas;

CREATE TABLE IF NOT EXISTS szemelyek (
    id INT NOT NULL AUTO_INCREMENT,
    nev VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telefonszam VARCHAR(20) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS autok (
    id INT NOT NULL AUTO_INCREMENT,
    marka VARCHAR(50) NOT NULL,
    tipus VARCHAR(50) NOT NULL,
    rendszam VARCHAR(15) NOT NULL,
    evjarat INT NOT NULL,
    szemely_id INT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_autok_rendszam (rendszam),
    KEY idx_autok_szemely_id (szemely_id),
    CONSTRAINT fk_autok_szemelyek FOREIGN KEY (szemely_id)
        REFERENCES szemelyek (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
