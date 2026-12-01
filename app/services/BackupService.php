<?php

class BackupService
{
    public const DEFAULT_RETENTION = 30;

    public static function create(string $directory, int $retention): string
    {
        if ($retention < 1) {
            throw new InvalidArgumentException('La rétention doit être supérieure ou égale à 1.');
        }
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException("Impossible de créer le dossier de sauvegarde : $directory");
        }

        $name = 'mpe_' . date('Ymd_His') . '.sql';
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        self::dump($path);

        $files = glob($directory . DIRECTORY_SEPARATOR . 'mpe_*.sql') ?: [];
        usort($files, static fn(string $a, string $b): int => strcmp(basename($b), basename($a)));
        foreach (array_slice($files, $retention) as $oldFile) {
            if (!unlink($oldFile)) {
                throw new RuntimeException("Impossible de supprimer l'ancienne sauvegarde : $oldFile");
            }
        }

        return $path;
    }

    /** Pure PHP SQL dump (no dependency on mysqldump). */
    public static function dump(string $file): void
    {
        $pdo = Database::pdo();
        $fh = fopen($file, 'wb');
        if ($fh === false) {
            throw new RuntimeException("Impossible d'ouvrir le fichier de sauvegarde : $file");
        }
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
