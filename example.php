<?php
$conn = new mysqli("localhost", "root", "", "deinedb");  //Verbindung zur DB aufbauen
if ($conn->connect_error) {                               //prüfen, ob Verbindung fehlgeschlagen ist
  die("Connection failed: " . $conn->connect_error);      //bei Fehler: Skript abbrechen, Fehlermeldung ausgeben
}

//Insert, falls das Formular abgeschickt wurde
if (isset($_POST['speichern'])) {                                    //prüfen, ob der "Speichern"-Button gedrückt wurde
    $wert1 = isset($_POST['wert1']) ? $_POST['wert1'] : '';           //Textfeld-Wert auslesen, sonst leer
    $wert2 = isset($_POST['wert2']) ? $_POST['wert2'] : '';           //Dropdown-Wert auslesen, sonst leer

    $fehler = '';                                                    //Sammelvariable für Fehlermeldungen
    if (empty($wert1)) $fehler .= "Feld 1 fehlt!<br>";                //Pflichtfeld-Check für Textfeld
    if (empty($wert2)) $fehler .= "Feld 2 fehlt!<br>";                //Pflichtfeld-Check für Dropdown

    if (!empty($fehler)) {                                           //wenn mindestens ein Fehler gesammelt wurde
        echo "<b>" . $fehler . "</b>";                               //Fehler ausgeben, kein Insert
    } else {
        $stmt = $conn->prepare("INSERT INTO deinetabelle (Spalte1, Spalte2) VALUES (?, ?)");  //Prepared Statement gegen SQL-Injection
        $stmt->bind_param("ss", $wert1, $wert2);                      //beide Werte als String ("ss") binden
        if ($stmt->execute()) {                                       //Insert ausführen
            echo "Erfolgreich gespeichert!";                          //Erfolgsmeldung
        } else {
            echo "Error: " . $stmt->error;                            //Fehlermeldung von MySQL
        }
        $stmt->close();                                                //Statement schließen
    }
}

$sql = "SELECT * FROM deinetabelle";   //Query für die Anzeige-Tabelle: alle Spalten, alle Zeilen
$result = $conn->query($sql);          //Query ausführen, Ergebnis in $result
?>
<!doctype html>
<html>
<head>
    <title>Datenverwaltung</title>   <!--Titel im Browser-Tab-->
</head>
<body>

<h1>Daten anzeigen</h1>
<table border="1">                    <!--border="1" für sichtbare Rahmen ohne CSS-->
    <tr>
        <th>Spalte1</th>
        <th>Spalte2</th>
    </tr>
    <?php
    if ($result->num_rows > 0) {                        //nur ausgeben, wenn Zeilen vorhanden sind
        while ($row = $result->fetch_assoc()) {          //jede Zeile einzeln durchgehen
            echo "<tr>";
            echo "<td>{$row['Spalte1']}</td>";            //Wert der Spalte1 in eine Zelle schreiben
            echo "<td>{$row['Spalte2']}</td>";            //Wert der Spalte2 in eine Zelle schreiben
            echo "</tr>";
        }
    }
    ?>
</table>

<h2>Neuen Eintrag anlegen</h2>
<form action="" method="post">          <!--Formular schickt sich per POST an sich selbst-->
    <!-- Textfeld für Wert1 -->
    <input type="text" name="wert1" placeholder="Wert für Spalte1">   <!--freies Texteingabefeld, landet in $_POST['wert1']-->

    <!-- Dropdown für Wert2, Werte kommen aus einer anderen Tabelle -->
    <select name="wert2">                                             <!--Auswahlfeld, landet in $_POST['wert2']-->
        <option value="">WÄHLEN</option>                             <!--Default-Text, nichts vorausgewählt-->
        <?php
        $result2 = $conn->query("SELECT id, name FROM anderetabelle"); //zweite Query: Optionen für das Dropdown holen
        while ($row = $result2->fetch_assoc()) {                       //jede gefundene Zeile durchgehen
            echo "<option value='{$row['id']}'>{$row['name']}</option>";  //value = ID (für die DB), sichtbarer Text = Name
        }
        ?>
    </select>

    <button type="submit" name="speichern">Speichern</button>   <!--Submit-Button, name wird oben mit isset() abgefragt-->
</form>

</body>
</html>
<?php $conn->close(); ?>   <!--Datenbankverbindung am Ende schließen-->
