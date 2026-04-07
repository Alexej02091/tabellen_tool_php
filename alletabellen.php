<?php
include_once 'datenbank/c_dbzugriff.php';
include_once 'datenbank/tabellentool.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;

function h($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$db = new dbzugriff();
$db->connect();

$tool = new TabellenTool($db);
$datenbanken = $tool->getAllUserDatabases();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Alle Tabellen</title>
    <link rel="stylesheet" href="css/accordion.css">
    <script src="js/accordion.js"></script>
</head>
<body>

<?php include 'nav.php'; ?>  <!-- Navigation (bauen wir gleich) -->

<h2>Alle Tabellen</h2>

<?php foreach ($datenbanken as $dbName): ?>

    <!-- Accordion Header -->
    <div class="accordion" onclick="togglePanel('panel_<?= $dbName ?>')">
        <?= h($dbName) ?>
    </div>

    <!-- Accordion Inhalt -->
    <div class="panel" id="panel_<?= $dbName ?>">

        <?php
        // Tabellen der aktuellen Datenbank holen
        $tabellen = $tool->getTablesFromDatabase($dbName);
        $anzahlTabellen = count($tabellen);

        // Pagination pro Datenbank
        $totalPages = ceil($anzahlTabellen / $perPage);
        $start = ($page - 1) * $perPage;

        $tabellen = array_slice($tabellen, $start, $perPage);
        ?>

        <table>
            <tr>
                <th>Tabelle</th>
                <th colspan="50">Attribute</th>
            </tr>

            <?php foreach ($tabellen as $table): ?>
                <?php $spalten = $tool->getColumnsFromTable($dbName, $table); ?>

                <tr>
                    <td><?= h($table) ?></td>

                    <?php foreach ($spalten as $spalte): ?>
                        <td>
                            <form method="post" action="datenbank/update_column.php">

                                <input type="hidden" name="db" value="<?= h($dbName) ?>">
                                <input type="hidden" name="table" value="<?= h($table) ?>">
                                <input type="hidden" name="column" value="<?= h($spalte["Field"]) ?>">

                                <b><?= h($spalte["Field"]) ?></b><br><br>

                                <!-- TYPE -->
                                Typ: <?= h($spalte["Type"]) ?><br>
                                <select name="type">
                                    <option value="<?= h($spalte["Type"]) ?>"><?= h($spalte["Type"]) ?></option>
                                    <option value="INT(11)">INT(11)</option>
                                    <option value="VARCHAR(50)">VARCHAR(50)</option>
                                    <option value="TEXT">TEXT</option>
                                    <option value="DATE">DATE</option>
                                    <option value="DATETIME">DATETIME</option>
                                    <option value="FLOAT">FLOAT</option>
                                    <option value="BOOLEAN">BOOLEAN</option>
                                </select>
                                <br><br>

                                <!-- NULL -->
                                NULL: <?= $spalte["Null"] === "NO" ? "NOT NULL" : "NULL" ?><br>
                                <select name="null">
                                    <option value="NULL" <?= $spalte["Null"] === "YES" ? "selected" : "" ?>>NULL</option>
                                    <option value="NOT NULL" <?= $spalte["Null"] === "NO" ? "selected" : "" ?>>NOT NULL</option>
                                </select>
                                <br><br>

                                <!-- KEY -->
                                KEY: <?= h($spalte["Key"]) ?><br>
                                <select name="key">
                                    <option value="">-</option>
                                    <option value="PRIMARY" <?= $spalte["Key"] === "PRI" ? "selected" : "" ?>>PRIMARY</option>
                                    <option value="UNIQUE" <?= $spalte["Key"] === "UNI" ? "selected" : "" ?>>UNIQUE</option>
                                    <option value="INDEX" <?= $spalte["Key"] === "MUL" ? "selected" : "" ?>>INDEX</option>
                                </select>
                                <br><br>

                                <!-- DEFAULT -->
                                DEFAULT: <?= h($spalte["Default"]) ?><br>
                                <input type="text" name="default" value="<?= h($spalte["Default"]) ?>">
                                <br><br>

                                <!-- EXTRA -->
                                EXTRA: <?= h($spalte["Extra"]) ?><br>
                                <select name="extra">
                                    <option value="">-</option>
                                    <option value="AUTO_INCREMENT" <?= $spalte["Extra"] === "auto_increment" ? "selected" : "" ?>>AUTO_INCREMENT</option>
                                </select>
                                <br><br>

                                <button type="submit">Ändern</button>

                            </form>
                        </td>
                    <?php endforeach; ?>

                </tr>
            <?php endforeach; ?>
        </table>

        <!-- Pagination pro Datenbank -->
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>">← Zurück</a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>">Weiter →</a>
            <?php endif; ?>
        </div>

    </div>

<?php endforeach; ?>

</body>
</html>