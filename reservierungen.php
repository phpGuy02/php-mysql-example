<?php
$servername = "localhost";      // Adresse des Datenbankservers - bei XAMPP immer "localhost"
$username = "root";             // Datenbank-Benutzername - bei XAMPP-Standard "root"
$password = "";                 // Datenbank-Passwort - bei XAMPP-Standard leer
$dbname = "kino";           // Name der Datenbank, mit der wir arbeiten

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);  // neue mysqli-Verbindung aufbauen und in $conn speichern
// Check connection
if ($conn->connect_error) {                                      // prüfen, ob beim Verbindungsaufbau ein Fehler aufgetreten ist
  die("Connection failed: " . $conn->connect_error);             // falls ja: Skript sofort abbrechen und Fehlermeldung ausgeben
}

//KundenId zum hardcodierten User holen
$email = "max@kino.demo";                                              // die fest eingetragene Email, für die wir Daten anzeigen wollen
$result = $conn->query("SELECT KundenId FROM Kunden WHERE Email = '$email'");  // SQL-Query ausführen, Ergebnis-Objekt in $result speichern
$kunde = $result->fetch_assoc();                                       // die eine gefundene Zeile als assoziatives Array (Spaltenname => Wert) holen
$kundenId = $kunde['KundenId'];                                        // aus dem Array gezielt den Wert der Spalte KundenId herausholen

// neue Reservierung speichern
if (isset($_POST['speichern'])) {                    // prüfen, ob das Formular mit dem Button "speichern" abgeschickt wurde
    $vorstellung = intval($_POST['vorstellung']);    // gewählte VorstellungId aus dem Formular holen, intval() zwingt den Wert zu einer Ganzzahl (Sicherheit)
    $sitzplatz = intval($_POST['sitzplatz']);        // gewählte SitzplatzId aus dem Formular holen, ebenfalls als Ganzzahl erzwungen
    $bezahlt = isset($_POST['bezahlt']) ? 1 : 0;     // Checkbox: wurde sie angehakt (existiert im POST), dann 1, sonst 0

    $sql = "INSERT INTO Reservierungen (Kunde, Vorstellung, Sitzplatz, Bezahlt)
            VALUES ($kundenId, $vorstellung, $sitzplatz, $bezahlt)";  // fertigen INSERT-Befehl als String zusammenbauen, Variablenwerte direkt eingesetzt

    if ($conn->query($sql) === TRUE) {                          // den INSERT-Befehl ausführen; true, wenn er erfolgreich war
        echo "Reservierung erfolgreich hinzugefügt!";           // Erfolgsmeldung im Browser ausgeben
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;          // falls fehlgeschlagen: den Befehl selbst und die Fehlermeldung von MySQL ausgeben
    }
}
?>
<!doctype html>
<html>
<body>

<!--Dropdown mit Reservierungen des Kunden -->
<form method="get">                                    <!-- Formular sendet die Auswahl per GET (in der URL sichtbar), weil nur gefiltert wird -->
    <select name="reservierung">                        <!-- Dropdown-Feld, Wert landet später in $_GET['reservierung'] -->
        <option value="">Bitte wählen</option>          <!-- Leere Startoption, damit nichts vorausgewählt ist -->
        <?php
        $result = $conn->query("SELECT * FROM Reservierungen WHERE Kunde = $kundenId");  // alle Reservierungen dieses Kunden abfragen
        while ($r = $result->fetch_assoc()) {                                            // jede gefundene Zeile einzeln durchgehen
            echo "<option value='{$r['ReservierungId']}'>Reservierung #{$r['ReservierungId']}</option>";  // pro Zeile eine <option> im Dropdown ausgeben
        }
        ?>
    </select>
    <button>Anzeigen</button>                           <!-- Submit-Button, schickt das Formular ab -->
</form>

<!--Details zur ausgewählten Reservierung -->
<?php
if (!empty($_GET['reservierung'])) {                    // prüfen, ob im Dropdown tatsächlich etwas ausgewählt wurde (nicht leer)
    $reservierungId = intval($_GET['reservierung']);    // die übergebene ReservierungId als Ganzzahl absichern
    $sql = "SELECT f.Titel, sa.Name AS Saal, sp.Reihe, sp.Nummer, v.Beginn, r.Bezahlt
            FROM Reservierungen r
            JOIN Vorstellungen v ON v.VorstellungId = r.Vorstellung
            JOIN Filme f ON f.FilmId = v.Film
            JOIN Saele sa ON sa.SaalId = v.Saal
            JOIN Sitzplaetze sp ON sp.SitzplatzId = r.Sitzplatz
            WHERE r.ReservierungId = $reservierungId";   // Query baut die komplette Verknüpfungskette über 5 Tabellen zusammen
    $result = $conn->query($sql);                        // Query ausführen
    $d = $result->fetch_assoc();                         // die eine passende Zeile (genau eine Reservierung) als Array holen

    if ($d) {                                            // nur ausgeben, wenn tatsächlich ein Ergebnis gefunden wurde
        echo "<p>Film: {$d['Titel']}</p>";                                    // Filmtitel ausgeben
        echo "<p>Saal: {$d['Saal']}</p>";                                     // Saalname ausgeben
        echo "<p>Sitzplatz: Reihe {$d['Reihe']}, Nummer {$d['Nummer']}</p>";  // Sitzplatzdaten ausgeben
        echo "<p>Beginn: {$d['Beginn']}</p>";                                 // Beginn-Zeitpunkt ausgeben
        echo "<p>Bezahlt: " . ($d['Bezahlt'] ? 'Ja' : 'Nein') . "</p>";       // Bezahlt-Status: 1 wird zu "Ja", 0 zu "Nein" umgewandelt
    }
}
?>

<!--neue Reservierung anlegen -->
<form method="post">                                    <!-- Formular sendet per POST, weil hier Daten in die DB geschrieben werden -->
    <select name="vorstellung">                          <!-- Dropdown zur Auswahl der Vorstellung -->
        <?php
        $result = $conn->query("SELECT v.VorstellungId, f.Titel FROM Vorstellungen v JOIN Filme f ON f.FilmId = v.Film");  // alle Vorstellungen mit Filmtitel holen
        while ($v = $result->fetch_assoc()) {                                                                             // jede Zeile durchgehen
            echo "<option value='{$v['VorstellungId']}'>{$v['Titel']}</option>";                                          // als <option> ausgeben, sichtbar ist der Filmtitel
        }
        ?>
    </select>
    <select name="sitzplatz">                            <!-- Dropdown zur Auswahl des Sitzplatzes -->
        <?php
        $result = $conn->query("SELECT * FROM Sitzplaetze");                              // alle vorhandenen Sitzplätze holen
        while ($s = $result->fetch_assoc()) {                                             // jede Zeile durchgehen
            echo "<option value='{$s['SitzplatzId']}'>Reihe {$s['Reihe']}, Nummer {$s['Nummer']}</option>";  // als <option> ausgeben
        }
        ?>
    </select>
    <label><input type="checkbox" name="bezahlt"> Bezahlt</label>   <!-- Checkbox: existiert im POST nur, wenn angehakt -->
    <button name="speichern">Speichern</button>                     <!-- Submit-Button; sein "name" wird oben mit isset() abgefragt -->
</form>

</body>
</html>
<?php $conn->close(); ?>   <!-- Datenbankverbindung am Ende schließen -->