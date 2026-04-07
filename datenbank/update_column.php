<?php
include_once 'c_dbzugriff.php';

$dbName   = $_POST["db"];
$table    = $_POST["table"];
$column   = $_POST["column"];
$type     = $_POST["type"];
$null     = $_POST["null"];
$key      = $_POST["key"];
$default  = $_POST["default"];
$extra    = $_POST["extra"];

$db = new dbzugriff();
$db->connect();

// DEFAULT korrekt behandeln
$defaultSQL = ($default === "" ? "" : "DEFAULT '$default'");

// NULL korrekt behandeln
$nullSQL = ($null === "NOT NULL" ? "NOT NULL" : "NULL");

// EXTRA korrekt behandeln
$extraSQL = ($extra === "AUTO_INCREMENT" ? "AUTO_INCREMENT" : "");

// KEY separat behandeln
$keySQL = "";
if ($key === "PRIMARY") {
    $keySQL = ", ADD PRIMARY KEY (`$column`)";
} elseif ($key === "UNIQUE") {
    $keySQL = ", ADD UNIQUE (`$column`)";
} elseif ($key === "INDEX") {
    $keySQL = ", ADD INDEX (`$column`)";
}

$sql = "
ALTER TABLE `$dbName`.`$table`
MODIFY `$column` $type $nullSQL $defaultSQL $extraSQL
$keySQL;
";

$db->query($sql);

// Popup-Daten vorbereiten
$info = [
    "Datenbank" => $dbName,
    "Tabelle"   => $table,
    "Spalte"    => $column,
    "Typ"       => $type,
    "NULL"      => $null,
    "Default"   => $default,
    "Extra"     => $extra,
    "Key"       => $key
];
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Änderung</title>

<style>
/* Hintergrund abdunkeln */
.overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Popup-Fenster */
.popup {
    background: white;
    padding: 25px;
    border-radius: 10px;
    width: 350px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    animation: fadeIn 0.3s ease-out;
    font-family: Arial, sans-serif;
}

/* Animation */
@keyframes fadeIn {
    from { opacity: 0; transform: scale(0.9); }
    to   { opacity: 1; transform: scale(1); }
}

/* Titel */
.popup h2 {
    margin-top: 0;
    color: #4a90e2;
    text-align: center;
}

/* Info-Liste */
.popup .info {
    margin: 15px 0;
    font-size: 14px;
    line-height: 1.5;
}

/* OK-Button */
.popup button {
    width: 100%;
    padding: 10px;
    background: #4a90e2;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
}

.popup button:hover {
    background: #357ac9;
}
</style>

</head>
<body>

<div class="overlay">
    <div class="popup">
        <h2>Änderung erfolgreich!</h2>

        <div class="info">
            <?php foreach ($info as $label => $value): ?>
                <b><?= $label ?>:</b> <?= htmlspecialchars($value) ?><br>
            <?php endforeach; ?>
        </div>

        <button onclick="history.back()">OK</button>
    </div>
</div>

</body>
</html>
