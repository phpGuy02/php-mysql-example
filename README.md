# Kino-Reservierung – PHP/MySQL Beispiel

Kleines Beispielprojekt zum Üben von PHP mit MySQL. Zeigt, wie man Daten aus einer Datenbank liest und schreibt.

## Was passiert hier

- Verbindung zur MySQL-Datenbank via mysqli
- Auswahl per Dropdown (Daten werden aus der DB gelesen und im Formular angezeigt)
- Anzeige von Detaildaten nach Auswahl (mehrere Tabellen per JOIN verknüpft)
- Neuen Datensatz per Formular anlegen (Daten werden in die DB geschrieben)

## Setup

1. XAMPP starten (Apache + MySQL)
2. `kino.sql` in phpMyAdmin importieren
3. Ordner in `htdocs` legen
4. Im Browser aufrufen: `http://localhost/<ordner>/reservierungen.php`

## Datenbank

Tabellen: Kinos, Saele, Sitzplaetze, Filme, Vorstellungen, Kunden, Reservierungen


## Quellen
w3schools.com/php/php_mysql_intro.asp

## Free to Use and Try