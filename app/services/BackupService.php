<?php

class BackupService
{
    /** Pure PHP SQL dump (no dependency on mysqldump). */
    public static function dump(string $file): void
    {
        $pdo = Database::pdo();
        $fh = fopen($file, 'wb');
        fwrite($fh, "-- MPE backup " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
        foreach ($tables as [$table]) {
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n$create;\n\n");
            $columns = Database::all("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                AND (GENERATION_EXPRESSION IS NULL OR GENERATION_EXPRESSION = '')
                ORDER BY ORDINAL_POSITION", [$table]);
            $columnNames = array_map(fn($column) => '`' . str_replace('`', '``', $column['COLUMN_NAME']) . '`', $columns);
            $columnList = implode(',', $columnNames);
            $st = $pdo->query("SELECT $columnList FROM `$table`", PDO::FETCH_NUM);
            while ($row = $st->fetch(PDO::FETCH_NUM)) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                fwrite($fh, "INSERT INTO `$table` ($columnList) VALUES (" . implode(',', $vals) . ");\n");
            }
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }
}
