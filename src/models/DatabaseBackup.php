<?php

class DatabaseBackup {
    private $db;
    private $backupDir;

    public function __construct(PDO $database, $backupDir) {
        $this->db = $database;
        $this->backupDir = rtrim((string)$backupDir, DIRECTORY_SEPARATOR);
    }

    public function ensureBackupDirectory() {
        if (!is_dir($this->backupDir)) {
            return mkdir($this->backupDir, 0755, true);
        }

        return true;
    }

    public function createBackup($requestedBy = 'System') {
        if (!$this->ensureBackupDirectory()) {
            throw new RuntimeException('Unable to create backup directory');
        }

        $fileName = sprintf('payroll_backup_%s.sql', date('Ymd_His'));
        $fullPath = $this->backupDir . DIRECTORY_SEPARATOR . $fileName;

        $tables = $this->fetchTableNames();
        $sql = [];
        $sql[] = '-- Payroll database backup';
        $sql[] = '-- Generated: ' . date('Y-m-d H:i:s');
        $sql[] = '-- Requested by: ' . $requestedBy;
        $sql[] = 'SET FOREIGN_KEY_CHECKS=0;';
        $sql[] = '';

        foreach ($tables as $table) {
            $sql[] = '-- Table: ' . $table;
            $sql[] = 'DROP TABLE IF EXISTS `' . $table . '`;';
            $createStatement = $this->fetchCreateTableStatement($table);
            $sql[] = $createStatement . ';';
            $sql[] = '';

            $rows = $this->fetchAllRows($table);
            foreach ($rows as $row) {
                $columns = array_map(function ($column) {
                    return '`' . $column . '`';
                }, array_keys($row));

                $values = array_map(function ($value) {
                    if ($value === null) {
                        return 'NULL';
                    }
                    return $this->db->quote((string)$value);
                }, array_values($row));

                $sql[] = sprintf(
                    'INSERT INTO `%s` (%s) VALUES (%s);',
                    $table,
                    implode(', ', $columns),
                    implode(', ', $values)
                );
            }

            $sql[] = '';
        }

        $sql[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $sql[] = '';

        $content = implode(PHP_EOL, $sql);
        if (file_put_contents($fullPath, $content) === false) {
            throw new RuntimeException('Failed to write backup file');
        }

        return [
            'file_name' => $fileName,
            'file_path' => $fullPath,
            'size' => filesize($fullPath)
        ];
    }

    public function listBackups() {
        if (!is_dir($this->backupDir)) {
            return [];
        }

        $files = glob($this->backupDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        $items = [];

        foreach ($files as $path) {
            if (!is_file($path)) {
                continue;
            }

            $items[] = [
                'file_name' => basename($path),
                'size' => filesize($path),
                'modified_at' => date('Y-m-d H:i:s', filemtime($path))
            ];
        }

        usort($items, function ($a, $b) {
            return strcmp($b['modified_at'], $a['modified_at']);
        });

        return $items;
    }

    public function getBackupFilePath($fileName) {
        $safeName = basename((string)$fileName);
        if (!preg_match('/^[A-Za-z0-9._-]+\.sql$/', $safeName)) {
            return null;
        }

        $path = $this->backupDir . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($path)) {
            return null;
        }

        return $path;
    }

    public function restoreFromSqlFile($sqlFilePath) {
        if (!is_file($sqlFilePath)) {
            throw new RuntimeException('SQL file not found');
        }

        $handle = fopen($sqlFilePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to read SQL file');
        }

        $statement = '';
        $executedCount = 0;

        try {
            $this->db->beginTransaction();
            $this->db->exec('SET FOREIGN_KEY_CHECKS=0');

            while (($line = fgets($handle)) !== false) {
                $trimmed = trim($line);

                if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0) {
                    continue;
                }

                if (strpos($trimmed, '/*') === 0) {
                    continue;
                }

                $statement .= $line;

                if (substr(rtrim($trimmed), -1) === ';') {
                    $this->db->exec($statement);
                    $executedCount++;
                    $statement = '';
                }
            }

            if (trim($statement) !== '') {
                $this->db->exec($statement);
                $executedCount++;
            }

            $this->db->exec('SET FOREIGN_KEY_CHECKS=1');
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            fclose($handle);
            throw new RuntimeException('Restore failed: ' . $e->getMessage());
        }

        fclose($handle);

        return [
            'executed_statements' => $executedCount
        ];
    }

    private function fetchTableNames() {
        $stmt = $this->db->query('SHOW TABLES');
        $tables = $stmt->fetchAll(PDO::FETCH_NUM);
        return array_map(function ($row) {
            return $row[0];
        }, $tables);
    }

    private function fetchCreateTableStatement($table) {
        $stmt = $this->db->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`');
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$result || !isset($result['Create Table'])) {
            throw new RuntimeException('Could not read table schema for ' . $table);
        }

        return $result['Create Table'];
    }

    private function fetchAllRows($table) {
        $stmt = $this->db->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>
