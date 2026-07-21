-- ============================================
-- kino.sql
-- Beispiel-Datenbank fuer ein Kino-Reservierungssystem
-- ============================================

DROP DATABASE IF EXISTS kino;
CREATE DATABASE kino;
USE kino;

-- ---------------------------------------------
-- Kinos
-- ---------------------------------------------
CREATE TABLE Kinos (
  KinoId INT NOT NULL AUTO_INCREMENT,
  Name VARCHAR(100) NOT NULL,
  Ort VARCHAR(100) NOT NULL,
  PRIMARY KEY (KinoId)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- Saele (gehoert zu einem Kino)
-- ---------------------------------------------
CREATE TABLE Saele (
  SaalId INT NOT NULL AUTO_INCREMENT,
  Name VARCHAR(45) NOT NULL,
  Kino INT NOT NULL,
  PRIMARY KEY (SaalId),
  CONSTRAINT fk_Saele_Kino FOREIGN KEY (Kino) REFERENCES Kinos(KinoId)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- Sitzplaetze (gehoert zu einem Saal)
-- ---------------------------------------------
CREATE TABLE Sitzplaetze (
  SitzplatzId INT NOT NULL AUTO_INCREMENT,
  Reihe INT NOT NULL,
  Nummer INT NOT NULL,
  Saal INT NOT NULL,
  PRIMARY KEY (SitzplatzId),
  CONSTRAINT fk_Sitzplaetze_Saal FOREIGN KEY (Saal) REFERENCES Saele(SaalId)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- Filme
-- ---------------------------------------------
CREATE TABLE Filme (
  FilmId INT NOT NULL AUTO_INCREMENT,
  Titel VARCHAR(100) NOT NULL,
  LaengeMinuten INT NOT NULL,
  PRIMARY KEY (FilmId)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- Vorstellungen (Film laeuft in einem bestimmten Saal)
-- ---------------------------------------------
CREATE TABLE Vorstellungen (
  VorstellungId INT NOT NULL AUTO_INCREMENT,
  Film INT NOT NULL,
  Saal INT NOT NULL,
  Beginn DATETIME NOT NULL,
  PRIMARY KEY (VorstellungId),
  CONSTRAINT fk_Vorstellungen_Film FOREIGN KEY (Film) REFERENCES Filme(FilmId),
  CONSTRAINT fk_Vorstellungen_Saal FOREIGN KEY (Saal) REFERENCES Saele(SaalId)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- Kunden
-- ---------------------------------------------
CREATE TABLE Kunden (
  KundenId INT NOT NULL AUTO_INCREMENT,
  Vorname VARCHAR(45) NOT NULL,
  Nachname VARCHAR(45) NOT NULL,
  Email VARCHAR(100) NOT NULL,
  Telefon VARCHAR(45) NOT NULL,
  PRIMARY KEY (KundenId)
) ENGINE=InnoDB;

-- ---------------------------------------------
-- Reservierungen (Kunde bucht Sitzplatz fuer eine Vorstellung)
-- ---------------------------------------------
CREATE TABLE Reservierungen (
  ReservierungId INT NOT NULL AUTO_INCREMENT,
  Kunde INT NOT NULL,
  Vorstellung INT NOT NULL,
  Sitzplatz INT NOT NULL,
  Bezahlt TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (ReservierungId),
  CONSTRAINT fk_Reservierungen_Kunde FOREIGN KEY (Kunde) REFERENCES Kunden(KundenId),
  CONSTRAINT fk_Reservierungen_Vorstellung FOREIGN KEY (Vorstellung) REFERENCES Vorstellungen(VorstellungId),
  CONSTRAINT fk_Reservierungen_Sitzplatz FOREIGN KEY (Sitzplatz) REFERENCES Sitzplaetze(SitzplatzId)
) ENGINE=InnoDB;


-- ============================================
-- Testdaten
-- ============================================

INSERT INTO Kinos (KinoId, Name, Ort) VALUES
(1, 'Cinema Nord', 'Musterstadt'),
(2, 'Filmhaus Ost', 'Beispieldorf');

INSERT INTO Saele (SaalId, Name, Kino) VALUES
(1, 'Saal 1', 1),
(2, 'Saal 2', 1),
(3, 'Saal A', 2);

INSERT INTO Sitzplaetze (SitzplatzId, Reihe, Nummer, Saal) VALUES
(1, 1, 1, 1),
(2, 1, 2, 1),
(3, 1, 1, 2),
(4, 1, 2, 2),
(5, 1, 1, 3);

INSERT INTO Filme (FilmId, Titel, LaengeMinuten) VALUES
(1, 'Die Rückkehr der Daten', 118),
(2, 'Normalform - Der Film', 95),
(3, 'SQL Undercover', 130);

INSERT INTO Vorstellungen (VorstellungId, Film, Saal, Beginn) VALUES
(1, 1, 1, '2026-08-01 18:00:00'),
(2, 2, 2, '2026-08-01 20:00:00'),
(3, 3, 3, '2026-08-01 19:30:00');

INSERT INTO Kunden (KundenId, Vorname, Nachname, Email, Telefon) VALUES
(1, 'Max', 'Mustermann', 'max@example.com', '0664 1111111'),
(2, 'Anna', 'Beispiel', 'anna@example.com', '0664 2222222');

-- Reservierungen: die meisten korrekt, 4 davon absichtlich mit
-- Sitzplatz aus dem falschen Saal (zum Testen von Kontroll-Abfragen)
INSERT INTO Reservierungen (ReservierungId, Kunde, Vorstellung, Sitzplatz, Bezahlt) VALUES
(1, 1, 1, 1, 1),
(2, 1, 1, 2, 1),
(3, 1, 2, 3, 0),
(4, 2, 2, 4, 1),
(5, 2, 3, 5, 0),
(6, 1, 1, 3, 1),
(7, 2, 2, 1, 0),
(8, 1, 3, 2, 1),
(9, 2, 1, 5, 0);
