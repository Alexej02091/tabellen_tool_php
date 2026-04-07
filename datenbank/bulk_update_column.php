<?php
include_once 'c_dbzugriff.php';

function h($v) { return htmlspecialchars($v ?? "", ENT_QUOTES, "UTF-8"); }

$rows       = $_POST["rows"]        ?? [];
$bulkAction = $_POST["bulk_action"] ?? "";

if (empty($rows) || $bulkAction === "") {
    echo "<p>Keine Auswahl oder keine Aktion gewählt.</p>";
    echo "<button onclick='history.back()'>Zurück</button>";
    exit;
}

$db = new dbzugriff();
$db->connect();

$erfolgreich = 0;
$fehler      = [];

foreach ($rows as $row) {

    if (!isset($row["selected"]) || $row["selected"] != "1") {
        continue;
    }

    $dbName  = $row["db"];
    $table   = $row["table"];
    $column  = $row["column"];
    $type    = $row["type"];
    $null    = $row["null"];
    $key     = $row["key"];
    $default = $row["default"];

    /* ---------------------------------------------
       NULL korrekt behandeln
    --------------------------------------------- */
    $nullSQL = ($null === "NO" || $null === "NOT NULL")
        ? "NOT NULL"
        : "NULL";

    /* ---------------------------------------------
       DEFAULT korrekt behandeln
       AUTO_INCREMENT darf KEIN DEFAULT haben!
    --------------------------------------------- */
    if ($bulkAction === "set_ai") {
        $defaultSQL = ""; // MUSS leer sein
    } else {
        $defaultSQL = ($default === "" || $default === null)
            ? ""
            : "DEFAULT '" . addslashes($default) . "'";
    }

    /* ---------------------------------------------
       EXTRA korrekt setzen
    --------------------------------------------- */
    if ($bulkAction === "set_ai") {
        $extraSQL = "AUTO_INCREMENT";
    } else {
        $extraSQL = ""; // entfernen
    }

    /* ---------------------------------------------
       PRIMARY KEY setzen, wenn AUTO_INCREMENT
    --------------------------------------------- */
    $keySQL = "";
    if ($bulkAction === "set_ai") {
        $keySQL = ", ADD PRIMARY KEY (`$column`)";
    }

    /* ---------------------------------------------
       SQL korrekt zusammensetzen
    --------------------------------------------- */
    $sql = "
        ALTER TABLE `$dbName`.`$table`
        MODIFY `$column` $type $nullSQL $defaultSQL $extraSQL
        $keySQL;
    ";

    $result = $db->query($sql);

    if ($result) {
        $erfolgreich++;
    } else {
        $fehler[] = [
            "db"    => $dbName,
            "table" => $table,
            "col"   => $column,
            "sql"   => $sql
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Massen-Änderung</title>
</head>
<body>

<h2>Massen-Änderung abgeschlossen</h2>

<p>Erfolgreich geändert: <b><?= (int)$erfolgreich ?></b></p>

<?php if (!empty($fehler)): ?>
    <h3>Fehler bei folgenden Einträgen:</h3>
    <ul>
        <?php foreach ($fehler as $f): ?>
            <li>
                <?= h($f["db"]) ?>.<?= h($f["table"]) ?>.<?= h($f["col"]) ?><br>
                <small><?= h($f["sql"]) ?></small>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<button onclick="history.back()">Zurück</button>

</body>
</html>
