<?php
class BackupManager {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $name = DB_NAME;
    private $backupDir;

    public function __construct() {
        $this->backupDir = dirname(__DIR__) . '/backups/';
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }

    public function createBackup() {
        $conn = new mysqli($this->host, $this->user, $this->pass, $this->name);
        if ($conn->connect_error) {
            return false;
        }

        $tables = array();
        $result = $conn->query("SHOW TABLES");
        while ($row = $result->fetch_row()) {
            $tables[] = $row[0];
        }

        $sql = "-- TSFlix Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

        foreach ($tables as $table) {
            $result = $conn->query("SELECT * FROM `$table`");
            $numFields = $result->field_count;

            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $row2 = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row();
            $sql .= $row2[1] . ";\n\n";

            for ($i = 0; $i < $numFields; $i++) {
                while ($row = $result->fetch_row()) {
                    $sql .= "INSERT INTO `$table` VALUES(";
                    for ($j = 0; $j < $numFields; $j++) {
                        if (isset($row[$j])) {
                            $row[$j] = $conn->real_escape_string($row[$j]);
                            $sql .= '"' . $row[$j] . '"';
                        } else {
                            $sql .= 'NULL';
                        }
                        if ($j < ($numFields - 1)) {
                            $sql .= ',';
                        }
                    }
                    $sql .= ");\n";
                }
            }
            $sql .= "\n\n";
        }

        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = $this->backupDir . $filename;

        file_put_contents($filepath, $sql);
        $conn->close();

        return $filename;
    }

    public function listBackups() {
        $files = array_diff(scandir($this->backupDir), array('.', '..'));
        $backups = [];
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
                $backups[] = [
                    'filename' => $file,
                    'path' => $this->backupDir . $file,
                    'size' => filesize($this->backupDir . $file),
                    'created_at' => filemtime($this->backupDir . $file)
                ];
            }
        }
        usort($backups, function($a, $b) {
            return $b['created_at'] - $a['created_at'];
        });
        return $backups;
    }

    public function restoreBackup($filename) {
        $filepath = $this->backupDir . $filename;
        if (!file_exists($filepath)) return false;

        $conn = new mysqli($this->host, $this->user, $this->pass, $this->name);
        if ($conn->connect_error) return false;

        $sql = file_get_contents($filepath);
        if (!$sql) return false;

        // Temporarily disable foreign key checks for restore
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");

        // Execute multi query
        if ($conn->multi_query($sql)) {
            do {
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            } while ($conn->more_results() && $conn->next_result());
        }

        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
        $conn->close();

        return true;
    }

    public function deleteBackup($filename) {
        $filepath = $this->backupDir . $filename;
        if (file_exists($filepath)) {
            unlink($filepath);
            return true;
        }
        return false;
    }
}
