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

        $lock = fopen($directory . DIRECTORY_SEPARATOR . '.backup.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Impossible d’ouvrir le verrou de sauvegarde.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Impossible de verrouiller la sauvegarde.');
            }
            $path = $directory . DIRECTORY_SEPARATOR . 'mpe_' . date('Ymd_His') . '.sql';
            if (file_exists($path)) {
                throw new RuntimeException('Une sauvegarde existe déjà pour cette seconde. Réessayez.');
            }
            $temporary = tempnam($directory, '.mpe_');
            if ($temporary === false || dirname($temporary) !== realpath($directory)) {
                if ($temporary !== false) {
                    unlink($temporary);
                }
                throw new RuntimeException('Impossible de créer le fichier temporaire de sauvegarde.');
            }
            try {
                self::dump($temporary);
                if (!rename($temporary, $path)) {
                    throw new RuntimeException("Impossible de publier la sauvegarde : $path");
                }
            } finally {
                if (is_file($temporary) && !unlink($temporary)) {
                    error_log("Impossible de supprimer le fichier temporaire : $temporary");
                }
            }
            $files = glob($directory . DIRECTORY_SEPARATOR . 'mpe_*.sql');
            if ($files === false) {
                throw new RuntimeException('Impossible de lister les sauvegardes.');
            }
            $files = array_values(array_filter($files, static fn(string $file): bool =>
                (bool) preg_match('/\Ampe_\d{8}_\d{6}\.sql\z/', basename($file))));
            usort($files, static fn(string $a, string $b): int => strcmp(basename($b), basename($a)));
            foreach (array_slice($files, $retention) as $oldFile) {
                if (!unlink($oldFile)) {
                    throw new RuntimeException("Impossible de supprimer l'ancienne sauvegarde : $oldFile");
                }
            }
            return $path;
        } finally {
            fclose($lock);
        }
    }

    /** Pure PHP SQL dump (no dependency on mysqldump). */
    public static function dump(string $file): void
    {
        $pdo = Database::pdo();
        $fh = fopen($file, 'wb');
        if ($fh === false) {
            throw new RuntimeException("Impossible d'ouvrir le fichier de sauvegarde : $file");
        }
        try {
            self::write($fh, "-- MPE backup " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
            foreach ($tables as [$table]) {
                $quotedTable = '`' . str_replace('`', '``', $table) . '`';
                $create = $pdo->query("SHOW CREATE TABLE $quotedTable")->fetch(PDO::FETCH_NUM)[1];
                self::write($fh, "DROP TABLE IF EXISTS $quotedTable;\n$create;\n\n");
                $columns = Database::all("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                    AND (GENERATION_EXPRESSION IS NULL OR GENERATION_EXPRESSION = '')
                    ORDER BY ORDINAL_POSITION", [$table]);
                $columnNames = array_map(fn($column) => '`' . str_replace('`', '``', $column['COLUMN_NAME']) . '`', $columns);
                $columnList = implode(',', $columnNames);
                $st = $pdo->query("SELECT $columnList FROM $quotedTable", PDO::FETCH_NUM);
                while ($row = $st->fetch(PDO::FETCH_NUM)) {
                    $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                    self::write($fh, "INSERT INTO $quotedTable ($columnList) VALUES (" . implode(',', $vals) . ");\n");
                }
                self::write($fh, "\n");
            }
            self::write($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
            if (!fflush($fh)) {
                throw new RuntimeException('Impossible de finaliser le fichier de sauvegarde.');
            }
        } finally {
            fclose($fh);
        }
    }

    private static function write($handle, string $data): void
    {
        while ($data !== '') {
            $written = fwrite($handle, $data);
            if ($written === false || $written === 0) {
                throw new RuntimeException('Impossible d’écrire le fichier de sauvegarde.');
            }
            $data = substr($data, $written);
        }
    }
}
