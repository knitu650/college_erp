<?php
namespace Core\Classes;

use PDO;
use PDOException;
use Exception;

/**
 * Database Connection and Query Builder Class
 */
class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;
    private array $config;
    private string $table = '';
    private array $wheres = [];
    private array $joins = [];
    private array $orders = [];
    private array $groups = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private array $bindings = [];

    private function __construct()
    {
        $this->config = require CONFIG_PATH . DS . 'database.php';
        $this->connect();
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function connect(): void
    {
        $config = $this->config['connections'][$this->config['default']];
        
        try {
            $dsn = $this->buildDsn($config);
            $this->connection = new PDO(
                $dsn,
                $config['username'] ?? '',
                $config['password'] ?? '',
                $config['options'] ?? []
            );
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    private function buildDsn(array $config): string
    {
        switch ($config['driver']) {
            case 'mysql':
                return sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $config['host'],
                    $config['port'],
                    $config['database'],
                    $config['charset'] ?? 'utf8mb4'
                );
            case 'sqlite':
                return 'sqlite:' . $config['database'];
            default:
                throw new Exception("Unsupported database driver: {$config['driver']}");
        }
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    public function table(string $table): Database
    {
        $this->reset();
        $this->table = $table;
        return $this;
    }

    public function select(array $columns = ['*']): Database
    {
        // Implementation for select columns
        return $this;
    }

    public function where(string $column, string $operator, $value = null): Database
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $this->wheres[] = compact('column', 'operator', 'value');
        return $this;
    }

    public function whereIn(string $column, array $values): Database
    {
        $this->wheres[] = [
            'column' => $column,
            'operator' => 'IN',
            'value' => $values
        ];
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second): Database
    {
        $this->joins[] = compact('table', 'first', 'operator', 'second');
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): Database
    {
        $this->orders[] = compact('column', 'direction');
        return $this;
    }

    public function groupBy(string $column): Database
    {
        $this->groups[] = $column;
        return $this;
    }

    public function limit(int $limit, int $offset = 0): Database
    {
        $this->limit = $limit;
        $this->offset = $offset;
        return $this;
    }

    public function get(): array
    {
        $sql = $this->buildSelectQuery();
        return $this->execute($sql, $this->bindings);
    }

    public function first(): ?array
    {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }

    public function find(int $id): ?array
    {
        return $this->where('id', $id)->first();
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as count FROM `{$this->table}`";
        $sql .= $this->buildWhereClause();
        
        $result = $this->execute($sql, $this->bindings);
        return (int) ($result[0]['count'] ?? 0);
    }

    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":$col", $columns);
        
        $sql = "INSERT INTO `{$this->table}` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->execute($sql, $data);
        return (int) $this->connection->lastInsertId();
    }

    public function update(array $data): int
    {
        $setParts = array_map(fn($col) => "`$col` = :$col", array_keys($data));
        
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts);
        $sql .= $this->buildWhereClause();
        
        $bindings = array_merge($data, $this->bindings);
        $stmt = $this->execute($sql, $bindings);
        return $stmt->rowCount();
    }

    public function delete(): int
    {
        $sql = "DELETE FROM `{$this->table}`";
        $sql .= $this->buildWhereClause();
        
        $stmt = $this->execute($sql, $this->bindings);
        return $stmt->rowCount();
    }

    private function buildSelectQuery(): string
    {
        $sql = "SELECT * FROM `{$this->table}`";
        
        // Add joins
        foreach ($this->joins as $join) {
            $sql .= " JOIN `{$join['table']}` ON `{$join['first']}` {$join['operator']} `{$join['second']}`";
        }
        
        // Add where clauses
        $sql .= $this->buildWhereClause();
        
        // Add group by
        if (!empty($this->groups)) {
            $sql .= " GROUP BY `" . implode('`, `', $this->groups) . "`";
        }
        
        // Add order by
        if (!empty($this->orders)) {
            $orderParts = array_map(fn($order) => "`{$order['column']}` {$order['direction']}", $this->orders);
            $sql .= " ORDER BY " . implode(', ', $orderParts);
        }
        
        // Add limit
        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
            if ($this->offset !== null) {
                $sql .= " OFFSET {$this->offset}";
            }
        }
        
        return $sql;
    }

    private function buildWhereClause(): string
    {
        if (empty($this->wheres)) {
            return '';
        }
        
        $whereParts = [];
        foreach ($this->wheres as $i => $where) {
            $bindKey = "where_{$i}";
            
            if ($where['operator'] === 'IN') {
                $placeholders = array_map(fn($j) => ":{$bindKey}_{$j}", array_keys($where['value']));
                $whereParts[] = "`{$where['column']}` IN (" . implode(', ', $placeholders) . ")";
                
                foreach ($where['value'] as $j => $value) {
                    $this->bindings["{$bindKey}_{$j}"] = $value;
                }
            } else {
                $whereParts[] = "`{$where['column']}` {$where['operator']} :{$bindKey}";
                $this->bindings[$bindKey] = $where['value'];
            }
        }
        
        return ' WHERE ' . implode(' AND ', $whereParts);
    }

    private function execute(string $sql, array $bindings = [])
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($bindings);
            
            if (strpos(strtoupper($sql), 'SELECT') === 0) {
                return $stmt->fetchAll();
            }
            
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Database query failed: " . $e->getMessage());
        }
    }

    public function raw(string $sql, array $bindings = []): array
    {
        return $this->execute($sql, $bindings);
    }

    public function beginTransaction(): bool
    {
        return $this->connection->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->connection->commit();
    }

    public function rollback(): bool
    {
        return $this->connection->rollBack();
    }

    private function reset(): void
    {
        $this->table = '';
        $this->wheres = [];
        $this->joins = [];
        $this->orders = [];
        $this->groups = [];
        $this->limit = null;
        $this->offset = null;
        $this->bindings = [];
    }
}
?>