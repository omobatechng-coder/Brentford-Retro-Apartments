<?php
declare(strict_types=1);

class BackupService
{
    public static function backupDir(): string
    {
        $dir = STORAGE_PATH . '/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    /**
     * Create a complete SQL backup using pure PHP PDO (guaranteed to work on cPanel even if exec() is disabled!).
     */
    public static function createBackup(string $type = 'manual', ?string $notes = null, ?int $adminId = null): array
    {
        $pdo = Database::pdo();
        $filename = 'brentford_backup_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.sql';
        $fullPath = self::backupDir() . '/' . $filename;

        $fh = @fopen($fullPath, 'w');
        if (!$fh) {
            return ['ok' => false, 'error' => 'Cannot write backup file to storage/backups/. Check folder permissions.'];
        }

        try {
            fwrite($fh, "-- Brentford Retro Apartments MySQL Backup\n");
            fwrite($fh, "-- Generated: " . date('c') . "\n");
            fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
                fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($fh, $create[1] . ";\n\n");

                $stmt = $pdo->query("SELECT * FROM `{$table}`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
                    $vals = array_map(function ($v) use ($pdo) {
                        if ($v === null) return 'NULL';
                        return $pdo->quote((string)$v);
                    }, array_values($row));
                    fwrite($fh, sprintf("INSERT INTO `%s` (%s) VALUES (%s);\n", $table, implode(', ', $cols), implode(', ', $vals)));
                }
                fwrite($fh, "\n");
            }
            fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fclose($fh);

            $size = (int)@filesize($fullPath);
            $recId = Database::insert('backup_records', [
                'filename'    => $filename,
                'file_size'   => $size,
                'backup_type' => $type,
                'status'      => 'completed',
                'created_by'  => $adminId,
                'notes'       => $notes,
            ]);
            Logger::activity('database_backup_created', 'backup', $recId, "Created SQL backup {$filename} ({$size} bytes)", $adminId);
            return ['ok' => true, 'id' => $recId, 'filename' => $filename, 'size' => $size];
        } catch (Throwable $e) {
            fclose($fh);
            @unlink($fullPath);
            Logger::error('Database backup failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Backup failed: ' . $e->getMessage()];
        }
    }

    /**
     * Restore a saved SQL backup safely (automatically takes a pre-restore safety snapshot first).
     */
    public static function restoreBackup(int $backupId, ?int $adminId = null): array
    {
        $rec = Database::fetch('SELECT * FROM backup_records WHERE id = ?', [$backupId]);
        if (!$rec) {
            return ['ok' => false, 'error' => 'Backup record not found.'];
        }
        $safeName = basename((string)$rec['filename']);
        $fullPath = self::backupDir() . '/' . $safeName;
        if (!is_file($fullPath)) {
            return ['ok' => false, 'error' => 'Backup file is missing on disk.'];
        }

        // Create pre-restore safety backup
        self::createBackup('pre_restore', 'Automatic snapshot before restoring ' . $safeName, $adminId);

        $sql = file_get_contents($fullPath);
        if ($sql === false || trim($sql) === '') {
            return ['ok' => false, 'error' => 'Backup file is empty or unreadable.'];
        }

        $pdo = Database::pdo();
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            // Execute statement by statement safely (respecting quoted strings)
            foreach (self::splitSqlStatements($sql) as $stmt) {
                $trimmed = trim($stmt);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    continue;
                }
                $pdo->exec($trimmed);
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            Database::update('backup_records', ['status' => 'restored'], 'filename = ?', [$safeName]);
            Settings::flush();
            Logger::activity('database_backup_restored', 'backup', $backupId, "Restored database from {$safeName}", $adminId);
            return ['ok' => true, 'filename' => $safeName];
        } catch (Throwable $e) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            Logger::error('Database restore failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Restore failed: ' . $e->getMessage()];
        }
    }

    private static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inString = false;
        $quoteChar = '';
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($inString) {
                $current .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $current .= $sql[++$i];
                } elseif ($ch === $quoteChar) {
                    if ($i + 1 < $len && $sql[$i + 1] === $quoteChar) {
                        $current .= $sql[++$i];
                    } else {
                        $inString = false;
                    }
                }
            } else {
                if ($ch === '-' && $i + 1 < $len && $sql[$i + 1] === '-') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($ch === "'" || $ch === '"') {
                    $inString = true;
                    $quoteChar = $ch;
                    $current .= $ch;
                } elseif ($ch === ';') {
                    if (trim($current) !== '') {
                        $statements[] = $current;
                    }
                    $current = '';
                } else {
                    $current .= $ch;
                }
            }
        }
        if (trim($current) !== '') {
            $statements[] = $current;
        }
        return $statements;
    }
}
