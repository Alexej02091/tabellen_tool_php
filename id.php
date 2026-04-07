<?php
include_once 'datenbank/c_dbzugriff.php';
include_once 'datenbank/tabellentool.php';

// HTML-Sicherheitsfunktion
function h($v) { return htmlspecialchars($v ?? "", ENT_QUOTES, "UTF-8"); }

// DB-Verbindung
$db = new dbzugriff();
$db->connect();

$tool = new TabellenTool($db);

// Alle Datenbanken holen (User-Datenbanken)
$datenbanken = $tool->getAllUserDatabases();

/* ---------------------------------------------------------
   1. FESTES ATTRIBUT: "id"
--------------------------------------------------------- */
$selectedColumn = "ID";

// Pagination-Parameter
$perPage = isset($_GET["perPage"]) ? (int)$_GET["perPage"] : 25;
if ($perPage <= 0)  $perPage = 25;
if ($perPage > 200) $perPage = 200;

$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1) $page = 1;

// Filter: nur mit / nur ohne AUTO_INCREMENT
$filterWithAI    = ($_GET["with_ai"]    ?? "") === "1";
$filterWithoutAI = ($_GET["without_ai"] ?? "") === "1";
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Tabellen mit ID-Spalte verwalten</title>

    <!-- CSS laden -->
    <link rel="stylesheet" href="css/accordion.css">
    <link rel="stylesheet" href="css/id.css">

    <script src="js/custom_select.js"></script>

    <script>
        // Alle Checkboxen toggeln
        function toggleAll(master) {
            const checks = document.querySelectorAll('.row-check');
            checks.forEach(c => c.checked = master.checked);
        }
    </script>
</head>
<body>

<?php include 'nav.php'; ?>

<h2>Alle Tabellen mit ID-Spalte</h2>

<!-- FILTER-BEREICH -->
<form method="get" class="filter-box">

    <!-- INFO: festes Attribut -->
    <div>
        <label><b>Attribut:</b></label><br>
        <span style="padding:4px 8px; border:1px solid #ccc; border-radius:4px; background:#f7f7f7;">
            id
        </span>
        <p style="font-size:12px; color:#666; margin-top:4px;">
            Es werden nur Tabellen angezeigt, die eine Spalte <code>id</code> besitzen.
        </p>
    </div>

    <!-- AUTO_INCREMENT FILTER -->
    <div>
        <label><b>Filter AUTO_INCREMENT:</b></label><br>
        <label>
            <input type="checkbox" name="with_ai" value="1" <?= $filterWithAI ? "checked" : "" ?>>
            nur mit AUTO_INCREMENT
        </label><br>
        <label>
            <input type="checkbox" name="without_ai" value="1" <?= $filterWithoutAI ? "checked" : "" ?>>
            nur ohne AUTO_INCREMENT
        </label>
        <p style="font-size:12px; color:#666; margin-top:8px;">
            Wenn beide angehakt sind oder beide leer sind, werden alle Tabellen mit <code>id</code> angezeigt.
        </p>
    </div>

    <!-- ANZAHL PRO SEITE -->
    <div>
        <label><b>Anzahl pro Seite:</b></label><br>
        <select name="perPage" class="select-small">
            <option value="10"  <?= $perPage==10?"selected":"" ?>>10</option>
            <option value="25"  <?= $perPage==25?"selected":"" ?>>25</option>
            <option value="50"  <?= $perPage==50?"selected":"" ?>>50</option>
            <option value="100" <?= $perPage==100?"selected":"" ?>>100</option>
        </select>
    </div>

    <!-- SUCHEN BUTTON -->
    <div class="btn-area">
        <button type="submit" class="btn-search">Suchen</button>
    </div>

</form>

<?php
/* ---------------------------------------------------------
   2. TREFFER SAMMELN:
      ALLE TABELLEN, DIE EINE "id"-SPALTE HABEN
      + FILTER AUF AUTO_INCREMENT
--------------------------------------------------------- */
$treffer = [];

foreach ($datenbanken as $dbName) {
    $tabellen = $tool->getTablesFromDatabase($dbName);

    foreach ($tabellen as $table) {
        $spalten = $tool->getColumnsFromTable($dbName, $table);

        foreach ($spalten as $spalte) {

            // Nur Spalten mit Namen "id" (case-insensitive)
            if (strtolower($spalte["Field"]) !== "id") {
                continue;
            }

            $extra = $spalte["Extra"];          // z.B. "auto_increment" oder ""
            $extraLower = strtolower($extra);

            // Filterlogik:
            if ($filterWithAI && !$filterWithoutAI) {
                // nur mit AUTO_INCREMENT
                if (strpos($extraLower, "auto_increment") === false) {
                    continue;
                }
            } elseif ($filterWithoutAI && !$filterWithAI) {
                // nur ohne AUTO_INCREMENT
                if (strpos($extraLower, "auto_increment") !== false) {
                    continue;
                }
            }
            // Wenn beide true oder beide false → alles durchlassen

            // Treffer speichern
            $treffer[] = [
                "db"      => $dbName,
                "table"   => $table,
                "field"   => $spalte["Field"],
                "type"    => $spalte["Type"],
                "null"    => $spalte["Null"],
                "key"     => $spalte["Key"],
                "extra"   => $extra,
                "default" => $spalte["Default"]
            ];
        }
    }
}

/* ---------------------------------------------------------
   3. PAGINATION BERECHNEN
--------------------------------------------------------- */
$total      = count($treffer);
$totalPages = max(1, ceil($total / $perPage));
$page       = max(1, min($page, $totalPages));

$start = ($page - 1) * $perPage;
$seite = array_slice($treffer, $start, $perPage);

$von = $total > 0 ? $start + 1 : 0;
$bis = min($start + $perPage, $total);
?>

<!-- TREFFERINFO -->
<div class="result-info">
    <b><?= $von ?>–<?= $bis ?></b> von <b><?= $total ?></b> Tabellen mit ID-Spalte
</div>

<?php if ($total === 0): ?>
    <p class="info-text">Es wurden keine Tabellen mit einer <code>id</code>-Spalte gefunden (unter den ausgewählten Filtern).</p>
<?php else: ?>

<!-- FORMULAR FÜR MASSEN-AKTION -->
<form method="post" action="datenbank/bulk_update_column.php">

    <!-- Aktion auswählen (z.B. AUTO_INCREMENT setzen/entfernen) -->
    <div class="bulk-action-bar">
        <label><b>Aktion für Auswahl:</b></label>
        <select name="bulk_action" class="select-small">
            <option value="">-- bitte wählen --</option>
            <option value="set_ai">AUTO_INCREMENT setzen</option>
            <option value="unset_ai">AUTO_INCREMENT entfernen</option>
        </select>

        <button type="submit" class="btn-apply-all">Auf Auswahl anwenden</button>
    </div>

    <!-- TABELLE -->
    <table class="result-table">
        <tr>
            <th><input type="checkbox" onclick="toggleAll(this)"></th>
            <th>Datenbank</th>
            <th>Tabelle</th>
            <th>Attribut</th>
            <th>Typ</th>
            <th>Extra</th>
        </tr>

    <?php
    $lastDB = "";
    $index  = 0; // Index für rows[]
    foreach ($seite as $row):
    ?>
        <tr>
            <!-- Checkbox + versteckte Felder für diese Zeile -->
            <td>
                <input type="checkbox"
                       class="row-check"
                       name="rows[<?= $index ?>][selected]"
                       value="1">

                <!-- Versteckte Felder mit allen nötigen Infos -->
                <input type="hidden" name="rows[<?= $index ?>][db]"      value="<?= h($row["db"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][table]"   value="<?= h($row["table"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][column]"  value="<?= h($row["field"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][type]"    value="<?= h($row["type"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][null]"    value="<?= h($row["null"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][key]"     value="<?= h($row["key"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][extra]"   value="<?= h($row["extra"]) ?>">
                <input type="hidden" name="rows[<?= $index ?>][default]" value="<?= h($row["default"]) ?>">
            </td>

            <!-- Datenbankname nur einmal pro Gruppe -->
            <td>
                <?php if ($lastDB !== $row["db"]): ?>
                    <b><?= h($row["db"]) ?></b>
                    <?php $lastDB = $row["db"]; ?>
                <?php endif; ?>
            </td>

            <td><?= h($row["table"]) ?></td>
            <td><?= h($row["field"]) ?></td>
            <td><?= h($row["type"]) ?></td>
            <td><?= h($row["extra"]) ?></td>
        </tr>
    <?php
        $index++;
    endforeach;
    ?>
    </table>

</form>

<!-- PAGINATION -->
<div class="pagination">
<?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a class="page-btn <?= $i==$page?'active':'' ?>"
       href="?perPage=<?= $perPage ?>
              &page=<?= $i ?>
              &with_ai=<?= $filterWithAI ? 1 : 0 ?>
              &without_ai=<?= $filterWithoutAI ? 1 : 0 ?>">
       <?= $i ?>
    </a>
<?php endfor; ?>
</div>

<?php endif; ?>

</body>
</html>
