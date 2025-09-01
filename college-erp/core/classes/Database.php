<?php

namespace Core\Classes;

use PDO;
use PDOException;
use Exception;

class Database
{
    private static $instance = null;
    private $connection;
    private $config;
    private $transactionLevel = 0;
    
    private function __construct()
    {
        $this->config = require __DIR__ . '/../../config/database.php';
        $this->connect();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect()
    {
        try {
            $config = $this->config['connections'][$this->config['default']];
            
            $dsn = $this->buildDsn($config);
            $options = $config['options'] ?? [];
            
            $this->connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $options
            );
            
            Logger::info('Database connection established');
            
        } catch (PDOException $e) {
            Logger::error('Database connection failed: ' . $e->getMessage());
            throw new Exception('Database connection failed');
        }
    }
    
    private function buildDsn($config)
    {
        switch ($config['driver']) {
            case 'mysql':
                return sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $config['host'],
                    $config['port'],
                    $config['database'],
                    $config['charset']
                );
                
            case 'sqlite':
                return 'sqlite:' . $config['database'];
                
            default:
                throw new Exception('Unsupported database driver: ' . $config['driver']);
        }
    }
    
    public function getConnection()
    {
        return $this->connection;
    }
    
    public function query($sql, $params = [])
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            Logger::error('Database query failed: ' . $e->getMessage(), [
                'sql' => $sql,
                'params' => $params
            ]);
            throw new Exception('Database query failed');
        }
    }
    
    public function select($sql, $params = [])
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    public function selectOne($sql, $params = [])
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    public function insert($table, $data)
    {
        $columns = array_keys($data);
        $placeholders = array_map(function($col) { return ':' . $col; }, $columns);
        
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        
        $params = [];
        foreach ($data as $key => $value) {
            $params[':' . $key] = $value;
        }
        
        $this->query($sql, $params);
        return $this->connection->lastInsertId();
    }
    
    public function update($table, $data, $where, $whereParams = [])
    {
        $setParts = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $setParts[] = $key . ' = :' . $key;
            $params[':' . $key] = $value;
        }
        
        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            $table,
            implode(', ', $setParts),
            $where
        );
        
        $params = array_merge($params, $whereParams);
        
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    public function delete($table, $where, $params = [])
    {
        $sql = sprintf('DELETE FROM %s WHERE %s', $table, $where);
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    public function beginTransaction()
    {
        if ($this->transactionLevel === 0) {
            $this->connection->beginTransaction();
        }
        $this->transactionLevel++;
        return $this;
    }
    
    public function commit()
    {
        $this->transactionLevel--;
        if ($this->transactionLevel === 0) {
            $this->connection->commit();
        }
        return $this;
    }
    
    public function rollback()
    {
        if ($this->transactionLevel > 0) {
            $this->connection->rollback();
            $this->transactionLevel = 0;
        }
        return $this;
    }
    
    public function transaction(callable $callback)
    {
        $this->beginTransaction();
        
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    public function exists($table, $where, $params = [])
    {
        $sql = sprintf('SELECT 1 FROM %s WHERE %s LIMIT 1', $table, $where);
        $result = $this->selectOne($sql, $params);
        return !empty($result);
    }
    
    public function count($table, $where = '1=1', $params = [])
    {
        $sql = sprintf('SELECT COUNT(*) as count FROM %s WHERE %s', $table, $where);
        $result = $this->selectOne($sql, $params);
        return (int) $result['count'];
    }
    
    public function paginate($sql, $params = [], $page = 1, $perPage = 25)
    {
        $offset = ($page - 1) * $perPage;
        
        // Get total count
        $countSql = preg_replace('/SELECT.*?FROM/i', 'SELECT COUNT(*) as total FROM', $sql);
        $countSql = preg_replace('/ORDER BY.*$/i', '', $countSql);
        $totalResult = $this->selectOne($countSql, $params);
        $total = (int) $totalResult['total'];
        
        // Get paginated results
        $sql .= " LIMIT $offset, $perPage";
        $data = $this->select($sql, $params);
        
        return [
            'data' => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total),
            ]
        ];
    }
    
    public function raw($sql, $params = [])
    {
        return $this->query($sql, $params);
    }
    
    public function getLastInsertId()
    {
        return $this->connection->lastInsertId();
    }
    
    public function getAffectedRows()
    {
        return $this->connection->rowCount();
    }
    
    public function escape($value)
    {
        return $this->connection->quote($value);
    }
    
    public function getServerInfo()
    {
        return $this->connection->getAttribute(PDO::ATTR_SERVER_INFO);
    }
    
    public function getServerVersion()
    {
        return $this->connection->getAttribute(PDO::ATTR_SERVER_VERSION);
    }
    
    public function ping()
    {
        try {
            $this->connection->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function reconnect()
    {
        $this->connection = null;
        $this->connect();
    }
    
    public function close()
    {
        $this->connection = null;
    }
    
    public function __destruct()
    {
        $this->close();
    }
}