<?php
$servername = "localhost";      //Adresse des Datenbankservers - bei XAMPP immer "localhost"
$username = "root";             //Datenbank-Benutzername - bei XAMPP-Standard "root"
$password = "";                 //Datenbank-Passwort - bei XAMPP-Standard leer
$dbname = "ladestationen";      //Name der Datenbank, mit der wir arbeiten

$conn = new mysqli($servername, $username, $password, $dbname);  //neue mysqli-Verbindung aufbauen und in $conn speichern
if ($conn->connect_error) {                                       //prüfen, ob beim Verbindungsaufbau ein Fehler aufgetreten ist
  die("Connection failed: " . $conn->connect_error);              //falls ja: Skript sofort abbrechen und Fehlermeldung ausgeben
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">                        <!--Zeichensatz UTF-8, damit Umlaute (ä,ö,ü) korrekt angezeigt werden-->
    <title>Ladevorgänge verwalten</title>          <!--Titel, der im Browser-Tab angezeigt wird-->
</head>
<body>

<h1>Ladevorgänge verwalten</h1>                    <!--Haupt-Überschrift der Seite-->

<!--Formular zur Filterung nach Kunde und/oder Ladestation-->
<h2>Filter</h2>
<form action="" method="post">                     <!--action="" heißt: Formular schickt sich selbst an dieselbe Seite; method=post, weil hier nur intern gefiltert wird, aber Vorgabe war POST-->
    <table>                                        <!--Tabelle nur zur optischen Anordnung von Label + Auswahlfeld-->
        <tr>
            <td>Kunde:</td>
            <td>
                <select name="filter_kunde">        <!--Dropdown, Wert landet in $_POST['filter_kunde']-->
                    <option value="">WÄHLEN</option> <!--Default-Text, nichts vorausgewählt-->
                    <?php
                    //Kunden aus der DB holen, Werte NICHT hardcoded sondern aus der Query
                    $sql = "SELECT KundenId, Vorname, Nachname FROM Kunden";  //Query definieren
                    $result = $conn->query($sql);                            //Query ausführen
                    if ($result->num_rows > 0) {                             //nur ausgeben, wenn tatsächlich Kunden gefunden wurden
                        while ($row = $result->fetch_assoc()) {             //jede gefundene Zeile durchgehen
                            echo "<option value='{$row['KundenId']}'>{$row['Vorname']} {$row['Nachname']}</option>";  //value = ID (für die DB), sichtbarer Text = Name
                        }
                    }
                    ?>
                </select>
            </td>
        </tr>
        <tr>
            <td>Ladestation:</td>
            <td>
                <select name="filter_ladestation">  <!--zweites Filter-Dropdown, Wert landet in $_POST['filter_ladestation']-->
                    <option value="">WÄHLEN</option>
                    <?php
                    $sql = "SELECT LadestationId, Name FROM Ladestationen";  //alle Ladestationen holen
                    $result = $conn->query($sql);
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='{$row['LadestationId']}'>{$row['Name']}</option>";
                        }
                    }
                    ?>
                </select>
            </td>
        </tr>
    </table>
    <button type="submit" name="filtern">Filtern</button>  <!--Submit-Button, name wird hier nicht ausgewertet, nur zur Vollständigkeit-->
</form>

<?php
//zum Debuggen: zeigt an, was tatsächlich im Formular ankommt
//print_r($_POST);

//Filterwerte auslesen - alte, garantiert kompatible Variante (kein ??-Operator, PHP-Version unklar)
$filterKunde = isset($_POST['filter_kunde']) ? $_POST['filter_kunde'] : '';              //wenn Feld gesetzt: Wert übernehmen, sonst leerer String
$filterLadestation = isset($_POST['filter_ladestation']) ? $_POST['filter_ladestation'] : '';  //gleiche Logik für Ladestation

//Auflistung aller Ladevorgänge mit Kunde, Station, Zeitraum und Tarif
$sql = "SELECT k.Vorname, k.Nachname, l.Name AS Ladestation, lv.Start, lv.Ende, t.Name AS Tarif
        FROM Ladevorgaenge lv
        JOIN Kunden k ON k.KundenId = lv.Kunde
        JOIN Ladestationen l ON l.LadestationId = lv.Ladestation
        JOIN Tarife t ON t.TarifId = lv.Tarif
        WHERE 1=1";                     //WHERE 1=1 ist ein Trick: macht das Anhängen von "AND ..." unten immer gültig, egal ob 0, 1 oder 2 Filter aktiv sind

//Filter nur anhängen, wenn tatsächlich etwas ausgewählt wurde
//WICHTIG: hier mit Prepared Statement arbeiten, da Werte aus $_POST kommen
$params = [];    //Array, das die tatsächlichen Filterwerte sammelt (für bind_param)
$types = "";     //String, der die Typen der Parameter sammelt (z.B. "ii" für zwei Integer)

if (!empty($filterKunde)) {                  //nur wenn im Dropdown tatsächlich ein Kunde gewählt wurde
    $sql .= " AND k.KundenId = ?";           //Platzhalter "?" an die Query anhängen statt Wert direkt einzusetzen
    $params[] = $filterKunde;                //den tatsächlichen Wert im Array merken
    $types .= "i";                           //Typ "i" = Integer für diesen Parameter
}
if (!empty($filterLadestation)) {            //nur wenn eine Ladestation gewählt wurde
    $sql .= " AND l.LadestationId = ?";      //zweiter Platzhalter
    $params[] = $filterLadestation;
    $types .= "i";
}

$stmt = $conn->prepare($sql);                //die fertig zusammengebaute Query mit Platzhaltern vorbereiten
if (!empty($params)) {                       //nur binden, wenn überhaupt Filter aktiv sind (sonst gäbe es nichts zu binden)
    $stmt->bind_param($types, ...$params);   //"..." (Spread-Operator) entpackt das Array in einzelne Parameter für bind_param
}
$stmt->execute();                            //Query ausführen
$result = $stmt->get_result();               //Ergebnis als benutzbares Result-Objekt holen (nötig bei prepare, anders als bei query())
?>

<h2>Alle Ladevorgänge</h2>
<table border="1">                           <!--border="1" für sichtbare Tabellenrahmen ohne CSS-->
    <tr>
        <th>Kunde</th>
        <th>Ladestation</th>
        <th>Start</th>
        <th>Ende</th>
        <th>Tarif</th>
    </tr>
    <?php
    if ($result->num_rows > 0) {             //nur Zeilen ausgeben, wenn Ergebnisse vorhanden sind
        while ($row = $result->fetch_assoc()) {  //jede gefundene Zeile durchgehen
            echo "<tr>";
            echo "<td>{$row['Vorname']} {$row['Nachname']}</td>";   //Vor- und Nachname zusammen anzeigen
            echo "<td>{$row['Ladestation']}</td>";
            echo "<td>{$row['Start']}</td>";
            echo "<td>{$row['Ende']}</td>";
            echo "<td>{$row['Tarif']}</td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='5'>Keine Einträge gefunden.</td></tr>";  //colspan=5, damit der Hinweistext über die ganze Tabellenbreite geht
    }
    $stmt->close();                          //Statement schließen, Ressourcen freigeben
    ?>
</table>

<!--Formular zur Erfassung eines neuen Ladevorgangs-->
<h2>Neuen Ladevorgang erfassen</h2>
<form action="" method="post">               <!--eigenes, zweites Formular auf derselben Seite - unabhängig vom Filter-Formular oben-->
    <table>
        <tr>
            <td>Kunde:</td>
            <td>
                <select name="kunde">        <!--Pflichtfeld: welcher Kunde lädt-->
                    <option value="">WÄHLEN</option>
                    <?php
                    $sql = "SELECT KundenId, Vorname, Nachname FROM Kunden";  //gleiche Kundenliste wie oben, aber eigene Query-Ausführung (eigenes Formular)
                    $result = $conn->query($sql);
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='{$row['KundenId']}'>{$row['Vorname']} {$row['Nachname']}</option>";
                        }
                    }
                    ?>
                </select>
            </td>
        </tr>
        <tr>
            <td>Ladestation:</td>
            <td>
                <select name="ladestation">  <!--Pflichtfeld: an welcher Station wird geladen-->
                    <option value="">WÄHLEN</option>
                    <?php
                    $sql = "SELECT LadestationId, Name FROM Ladestationen";
                    $result = $conn->query($sql);
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='{$row['LadestationId']}'>{$row['Name']}</option>";
                        }
                    }
                    ?>
                </select>
            </td>
        </tr>
        <tr>
            <td>Tarif:</td>
            <td>
                <select name="tarif">        <!--Pflichtfeld: mit welchem Tarif wird geladen-->
                    <option value="">WÄHLEN</option>
                    <?php
                    $sql = "SELECT TarifId, Name FROM Tarife";
                    $result = $conn->query($sql);
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='{$row['TarifId']}'>{$row['Name']}</option>";
                        }
                    }
                    ?>
                </select>
            </td>
        </tr>
    </table>
    <button type="submit" name="speichern">Ladevorgang starten</button>  <!--name="speichern" wird unten mit isset() abgefragt, um zu erkennen, dass DIESES Formular abgeschickt wurde-->
</form>

<?php
//zum Debuggen
//print_r($_POST);

if (isset($_POST['speichern'])) {            //nur ausführen, wenn der "Ladevorgang starten"-Button gedrückt wurde (nicht bei "Filtern")
    //Werte auslesen - alte, kompatible isset-Variante
    $Kunde = isset($_POST['kunde']) ? $_POST['kunde'] : '';               //gewählte KundenId oder leer
    $Ladestation = isset($_POST['ladestation']) ? $_POST['ladestation'] : '';  //gewählte LadestationId oder leer
    $Tarif = isset($_POST['tarif']) ? $_POST['tarif'] : '';               //gewählte TarifId oder leer

    //Fehlerprüfung VOR dem Insert
    $fehler = '';                            //Sammelvariable für alle Fehlermeldungen
    if (empty($Kunde)) $fehler .= "Kein Kunde gewählt!<br>";              //Pflichtfeld-Check 1
    if (empty($Ladestation)) $fehler .= "Keine Ladestation gewählt!<br>"; //Pflichtfeld-Check 2
    if (empty($Tarif)) $fehler .= "Kein Tarif gewählt!<br>";              //Pflichtfeld-Check 3

    if (!empty($fehler)) {                   //wenn mindestens eine Fehlermeldung gesammelt wurde
        echo "<b>" . $fehler . "</b>";       //alle Fehler fett ausgeben, KEIN Insert wird ausgeführt
    } else {
        //Start = jetzt, Ende = noch nicht vorhanden (NULL), Ladeleistung mit 0 vorinitialisiert
        //Begründung laut Angabe: Start/Ende werden hier nicht abgefragt, Ladevorgang läuft ja gerade erst an
        $stmt = $conn->prepare("INSERT INTO Ladevorgaenge (Kunde, Ladestation, Tarif, Start, Ende, Ladeleistung)
                                 VALUES (?, ?, ?, NOW(), NULL, 0)");  //NOW() = aktueller Zeitpunkt als Start, direkt von MySQL erzeugt
        $stmt->bind_param("iii", $Kunde, $Ladestation, $Tarif);       //drei Platzhalter, alle als Integer ("iii") gebunden

        if ($stmt->execute()) {              //Insert ausführen, true bei Erfolg
            echo "<p>Ladevorgang erfolgreich gestartet!</p>";  //Erfolgsmeldung
        } else {
            echo "<p>Error: " . $stmt->error . "</p>";         //Fehlermeldung von MySQL, falls Insert fehlschlägt
        }
        $stmt->close();                      //Statement schließen
    }
}

$conn->close();                              //Datenbankverbindung am Ende des Skripts schließen
?>
</body>
</html>