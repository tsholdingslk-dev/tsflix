<?php
require_once 'config.php';

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn;

    // Helper function to check if array is associative
    private function is_assoc($array) {
        return array_keys($array) !== range(0, count($array) - 1);
    }

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }
        
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";port=" . DB_PORT . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                                $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Database connection error: " . $exception->getMessage());
            global $isDebug;
            if (isset($isDebug) && $isDebug) {
                throw new Exception("Database connection failed: " . $exception->getMessage());
            }
            throw new Exception("Database connection failed. Please try again later.");
        }
        
        return $this->conn;
    }

    // Insert data
    public function insert($table, $data) {
        $conn = $this->getConnection();
        $columns = implode(',', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $conn->prepare($sql);
        
        foreach($data as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        
        $result = $stmt->execute();
        if ($result) {
            return $conn->lastInsertId();
        }
        return false;
    }

    // Update data
    public function update($table, $data, $where, $whereValues) {
        $conn = $this->getConnection();
        $setClause = [];
        
        foreach($data as $key => $value) {
            $setClause[] = "{$key} = :{$key}";
        }
        
        $sql = "UPDATE {$table} SET " . implode(', ', $setClause) . " WHERE {$where}";
        $stmt = $conn->prepare($sql);
        
        foreach($data as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        
        foreach($whereValues as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        
        return $stmt->execute();
    }

    // Delete data
    public function delete($table, $where, $whereValues) {
        $conn = $this->getConnection();
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $conn->prepare($sql);
        
        foreach($whereValues as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        
        return $stmt->execute();
    }

    // Select data
    public function select($table, $columns = '*', $where = '', $whereValues = [], $orderBy = '', $limit = '') {
        $conn = $this->getConnection();
        
        // Handle columns parameter - convert array to string if needed
        if (is_array($columns)) {
            $columns = implode(', ', $columns);
        }
        
        $sql = "SELECT {$columns} FROM {$table}";
        
        if(!empty($where)) {
            $sql .= " WHERE {$where}";
        }
        
        if(!empty($orderBy)) {
            $sql .= " ORDER BY {$orderBy}";
        }
        
        if(!empty($limit)) {
            $sql .= " LIMIT {$limit}";
        }
        
        $stmt = $conn->prepare($sql);
        
        foreach($whereValues as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Select single row
    public function selectOne($table, $columns = '*', $where = '', $whereValues = []) {
        $conn = $this->getConnection();
        
        // Check if first parameter is a full SQL query
        if (is_string($table) && strpos(strtoupper(trim($table)), 'SELECT') === 0) {
            // It's a full SQL query, use it directly
            $sql = $table;
            $params = is_array($columns) ? $columns : [];
        } else {
            // Build SQL from parameters
            // Handle columns parameter - convert array to string if needed
            if (is_array($columns)) {
                $columns = implode(', ', $columns);
            }
            $sql = "SELECT {$columns} FROM {$table}";
            
            if(!empty($where)) {
                $sql .= " WHERE {$where}";
            }
            
            $sql .= " LIMIT 1";
            $params = $whereValues;
        }
        
        $stmt = $conn->prepare($sql);
        
        // Handle parameters
        if (!empty($params)) {
            if ($this->is_assoc($params)) {
                // Named parameters
                foreach($params as $key => $value) {
                    $stmt->bindValue(':' . $key, $value);
                }
            } else {
                // Positional parameters
                foreach($params as $index => $value) {
                    $stmt->bindValue($index + 1, $value);
                }
            }
        }
        
        $stmt->execute();
        return $stmt->fetch();
    }

    // Execute custom query
    public function query($sql, $params = []) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare($sql);
        
        // Handle both named and positional parameters
        if (!empty($params)) {
            if ($this->is_assoc($params)) {
                // Named parameters
                foreach($params as $key => $value) {
                    $stmt->bindValue(':' . $key, $value);
                }
            } else {
                // Positional parameters
                foreach($params as $index => $value) {
                    $stmt->bindValue($index + 1, $value);
                }
            }
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Execute custom query single row
    public function queryOne($sql, $params = []) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare($sql);
        
        // Handle both named and positional parameters
        if (!empty($params)) {
            if ($this->is_assoc($params)) {
                // Named parameters
                foreach($params as $key => $value) {
                    $stmt->bindValue(':' . $key, $value);
                }
            } else {
                // Positional parameters
                foreach($params as $index => $value) {
                    $stmt->bindValue($index + 1, $value);
                }
            }
        }
        
        $stmt->execute();
        return $stmt->fetch();
    }


    // Execute query and return row count (for INSERT, UPDATE, DELETE)
    public function execute($sql, $params = []) {
        $conn = $this->getConnection();
        $stmt = $conn->prepare($sql);
        
        // Handle both named and positional parameters
        if (!empty($params)) {
            if ($this->is_assoc($params)) {
                // Named parameters
                foreach($params as $key => $value) {
                    $stmt->bindValue(':' . $key, $value);
                }
            } else {
                // Positional parameters
                foreach($params as $index => $value) {
                    $stmt->bindValue($index + 1, $value);
                }
            }
        }
        
        $stmt->execute();
        return $stmt->rowCount();
    }

    // Transaction methods
    public function beginTransaction() {
        $conn = $this->getConnection();
        return $conn->beginTransaction();
    }

    public function commit() {
        $conn = $this->getConnection();
        if ($conn->inTransaction()) {
            return $conn->commit();
        }
        return true; // No transaction to commit
    }

    public function rollback() {
        $conn = $this->getConnection();
        if ($conn->inTransaction()) {
            return $conn->rollback();
        }
        return true; // No transaction to rollback
    }
}
