<?php
namespace Core\Classes;

/**
 * Base Model Class
 */
abstract class Model
{
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = [];
    protected array $casts = [];
    protected bool $timestamps = true;
    protected array $attributes = [];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all(): array
    {
        return $this->db->table($this->table)->get();
    }

    public function find(int $id): ?array
    {
        $result = $this->db->table($this->table)->find($id);
        return $result ? $this->castAttributes($result) : null;
    }

    public function where(string $column, string $operator, $value = null): Database
    {
        return $this->db->table($this->table)->where($column, $operator, $value);
    }

    public function create(array $data): int
    {
        $data = $this->filterFillable($data);
        
        if ($this->timestamps) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        return $this->db->table($this->table)->insert($data);
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->filterFillable($data);
        
        if ($this->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        $affected = $this->db->table($this->table)
            ->where($this->primaryKey, $id)
            ->update($data);
            
        return $affected > 0;
    }

    public function delete(int $id): bool
    {
        $affected = $this->db->table($this->table)
            ->where($this->primaryKey, $id)
            ->delete();
            
        return $affected > 0;
    }

    public function paginate(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $total = $this->db->table($this->table)->count();
        
        $data = $this->db->table($this->table)
            ->limit($perPage, $offset)
            ->get();
        
        return [
            'data' => array_map([$this, 'castAttributes'], $data),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage),
            'from' => $offset + 1,
            'to' => min($offset + $perPage, $total)
        ];
    }

    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }
        
        return array_filter($data, fn($key) => in_array($key, $this->fillable), ARRAY_FILTER_USE_KEY);
    }

    protected function castAttributes(array $attributes): array
    {
        foreach ($this->casts as $key => $type) {
            if (isset($attributes[$key])) {
                $attributes[$key] = $this->castAttribute($attributes[$key], $type);
            }
        }
        
        // Remove hidden attributes
        foreach ($this->hidden as $hidden) {
            unset($attributes[$hidden]);
        }
        
        return $attributes;
    }

    protected function castAttribute($value, string $type)
    {
        if ($value === null) {
            return null;
        }
        
        switch ($type) {
            case 'int':
            case 'integer':
                return (int) $value;
            case 'real':
            case 'float':
            case 'double':
                return (float) $value;
            case 'string':
                return (string) $value;
            case 'bool':
            case 'boolean':
                return (bool) $value;
            case 'array':
                return is_string($value) ? json_decode($value, true) : $value;
            case 'json':
                return json_decode($value, true);
            case 'date':
                return date('Y-m-d', strtotime($value));
            case 'datetime':
                return date('Y-m-d H:i:s', strtotime($value));
            default:
                return $value;
        }
    }

    public function validate(array $data, array $rules): array
    {
        $validator = new Validation();
        return $validator->validate($data, $rules);
    }

    public function exists(int $id): bool
    {
        $result = $this->db->table($this->table)
            ->where($this->primaryKey, $id)
            ->first();
            
        return $result !== null;
    }

    public function search(string $query, array $columns = []): array
    {
        $db = $this->db->table($this->table);
        
        if (empty($columns)) {
            $columns = ['name', 'title', 'description']; // Default searchable columns
        }
        
        $whereConditions = [];
        foreach ($columns as $column) {
            $whereConditions[] = "`$column` LIKE :search";
        }
        
        $sql = "SELECT * FROM `{$this->table}` WHERE " . implode(' OR ', $whereConditions);
        $bindings = ['search' => "%$query%"];
        
        return $this->db->raw($sql, $bindings);
    }

    public function __call(string $method, array $arguments)
    {
        return $this->db->table($this->table)->$method(...$arguments);
    }
}
?>