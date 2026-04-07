<?php

class TabellenTool {

    private $db;

    public function __construct($dbzugriff) {
        $this->db = $dbzugriff;
    }

    private $systemDBs = [
        "information_schema",
        "mysql",
        "performance_schema",
        "sys"
    ];

    // Holt ALLE Datenbanken
    public function getAllDatabases() {
        $sql = "SHOW DATABASES";
        $result = $this->db->query($sql);

        if ($result === "" || empty($result)) {
            return [];
        }

        $datenbanken = [];

        // Einzelne Zeile
        if (isset($result[0]) && !is_array($result[0])) {
            $datenbanken[] = $result[0];
        } else {
            // Mehrere Zeilen
            foreach ($result as $row) {
                $datenbanken[] = $row['Database'];
            }
        }

        return $datenbanken;
    }

    // Holt NUR Benutzer-Datenbanken (ohne System)
    public function getAllUserDatabases() {
        $alle = $this->getAllDatabases();
        $userDBs = [];

        foreach ($alle as $db) {
            if (!in_array($db, $this->systemDBs)) {
                $userDBs[] = $db;
            }
        }

        return $userDBs;
    }

    public function getTablesFromDatabase($dbname) {
        $sql = "SHOW TABLES FROM `$dbname`";
        $result = $this->db->query($sql);

        if ($result === "" || empty($result)) {
            return [];
        }

        $tabellen = [];

        // FALL 1: Nur eine Tabelle → $result ist ein String
        if (is_string($result)) {
            $tabellen[] = $result;
            return $tabellen;
        }

        // FALL 2: Mehrere Tabellen → $result ist ein Array
        foreach ($result as $row) {
            $keys = array_keys($row);
            $tabellen[] = $row[$keys[0]];
        }

        return $tabellen;
    }

    public function getColumnsFromTable($dbname, $table) {
        $sql = "SHOW COLUMNS FROM `$dbname`.`$table`";
        $result = $this->db->query($sql);

        if ($result === "" || empty($result)) {
            return [];
        }

        $spalten = [];

        // FALL 1: Nur eine Zeile zurückgegeben → aber als Array
        if (is_array($result) && isset($result["Field"])) {
            // Einzelne Spalte mit Eigenschaften
            $spalten[] = [
                "Field"   => $result["Field"],
                "Type"    => $result["Type"],
                "Null"    => $result["Null"],
                "Key"     => $result["Key"],
                "Default" => $result["Default"],
                "Extra"   => $result["Extra"]
            ];
            return $spalten;
        }

        // FALL 2: Nur ein String → Tabelle hat nur 1 Spalte ohne Eigenschaften
        if (is_string($result)) {
            $spalten[] = [
                "Field"   => $result,
                "Type"    => "",
                "Null"    => "",
                "Key"     => "",
                "Default" => "",
                "Extra"   => ""
            ];
            return $spalten;
        }

        // FALL 3: Mehrere Spalten
        foreach ($result as $row) {
            $spalten[] = [
                "Field"   => $row["Field"],
                "Type"    => $row["Type"],
                "Null"    => $row["Null"],
                "Key"     => $row["Key"],
                "Default" => $row["Default"],
                "Extra"   => $row["Extra"]
            ];
        }

        return $spalten;
    }

}
