<?php

namespace Core\Classes;

use Exception;

abstract class Model
{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $guarded = ['id', 'created_at', 'updated_at'];
    protected $hidden = [];
    protected $casts = [];
    protected $dates = ['created_at', 'updated_at'];
    protected $timestamps = true;
    protected $softDeletes = false;
    protected $deletedAt = 'deleted_at';
    
    // Validation rules
    protected $rules = [];
    protected $messages = [];
    
    // Relationships
    protected $relationships = [];
    
    // Scopes
    protected $scopes = [];
    
    public function __construct($attributes = [])
    {
        $this->db = Database::getInstance();
        $this->fill($attributes);
    }
    
    public function fill($attributes)
    {
        foreach ($attributes as $key => $value) {
            if ($this->isFillable($key)) {
                $this->setAttribute($key, $value);
            }
        }
        return $this;
    }
    
    protected function isFillable($key)
    {
        if (!empty($this->fillable)) {
            return in_array($key, $this->fillable);
        }
        
        return !in_array($key, $this->guarded);
    }
    
    public function setAttribute($key, $value)
    {
        if (isset($this->casts[$key])) {
            $value = $this->castAttribute($key, $value);
        }
        
        $this->attributes[$key] = $value;
        return $this;
    }
    
    public function getAttribute($key)
    {
        if (!isset($this->attributes[$key])) {
            return null;
        }
        
        $value = $this->attributes[$key];
        
        if (isset($this->casts[$key])) {
            return $this->castAttribute($key, $value);
        }
        
        return $value;
    }
    
    protected function castAttribute($key, $value)
    {
        $cast = $this->casts[$key];
        
        switch ($cast) {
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
            case 'object':
                return json_decode($value);
            case 'array':
            case 'json':
                return json_decode($value, true);
            case 'collection':
                return collect(json_decode($value, true));
            case 'date':
                return new \DateTime($value);
            case 'datetime':
                return new \DateTime($value);
            case 'timestamp':
                return new \DateTime($value);
            default:
                return $value;
        }
    }
    
    public function save()
    {
        if ($this->validate()) {
            if (isset($this->attributes[$this->primaryKey])) {
                return $this->performUpdate();
            } else {
                return $this->performInsert();
            }
        }
        
        return false;
    }
    
    protected function performInsert()
    {
        $attributes = $this->getAttributesForInsert();
        
        if ($this->timestamps) {
            $attributes['created_at'] = date('Y-m-d H:i:s');
            $attributes['updated_at'] = date('Y-m-d H:i:s');
        }
        
        $id = $this->db->insert($this->table, $attributes);
        $this->setAttribute($this->primaryKey, $id);
        
        Logger::info("Model created: {$this->table}", ['id' => $id]);
        
        return $this;
    }
    
    protected function performUpdate()
    {
        $attributes = $this->getAttributesForUpdate();
        
        if ($this->timestamps) {
            $attributes['updated_at'] = date('Y-m-d H:i:s');
        }
        
        $id = $this->getAttribute($this->primaryKey);
        $affected = $this->db->update(
            $this->table,
            $attributes,
            $this->primaryKey . ' = :id',
            [':id' => $id]
        );
        
        Logger::info("Model updated: {$this->table}", ['id' => $id]);
        
        return $affected > 0;
    }
    
    protected function getAttributesForInsert()
    {
        $attributes = [];
        foreach ($this->attributes as $key => $value) {
            if (!in_array($key, $this->guarded)) {
                $attributes[$key] = $value;
            }
        }
        return $attributes;
    }
    
    protected function getAttributesForUpdate()
    {
        $attributes = [];
        foreach ($this->attributes as $key => $value) {
            if (!in_array($key, $this->guarded) && $key !== $this->primaryKey) {
                $attributes[$key] = $value;
            }
        }
        return $attributes;
    }
    
    public function delete()
    {
        $id = $this->getAttribute($this->primaryKey);
        
        if ($this->softDeletes) {
            return $this->db->update(
                $this->table,
                [$this->deletedAt => date('Y-m-d H:i:s')],
                $this->primaryKey . ' = :id',
                [':id' => $id]
            );
        } else {
            return $this->db->delete(
                $this->table,
                $this->primaryKey . ' = :id',
                [':id' => $id]
            );
        }
    }
    
    public static function find($id)
    {
        $instance = new static();
        $result = $instance->db->selectOne(
            "SELECT * FROM {$instance->table} WHERE {$instance->primaryKey} = :id" . 
            ($instance->softDeletes ? " AND {$instance->deletedAt} IS NULL" : ""),
            [':id' => $id]
        );
        
        if ($result) {
            return $instance->newFromBuilder($result);
        }
        
        return null;
    }
    
    public static function findOrFail($id)
    {
        $model = static::find($id);
        if (!$model) {
            throw new Exception("Model not found with ID: $id");
        }
        return $model;
    }
    
    public static function where($column, $operator = null, $value = null)
    {
        $instance = new static();
        return $instance->newQuery()->where($column, $operator, $value);
    }
    
    public static function all()
    {
        $instance = new static();
        $results = $instance->db->select(
            "SELECT * FROM {$instance->table}" . 
            ($instance->softDeletes ? " WHERE {$instance->deletedAt} IS NULL" : "")
        );
        
        return array_map(function($result) use ($instance) {
            return $instance->newFromBuilder($result);
        }, $results);
    }
    
    public static function create($attributes)
    {
        $instance = new static($attributes);
        $instance->save();
        return $instance;
    }
    
    public static function updateOrCreate($conditions, $attributes)
    {
        $instance = new static();
        $query = $instance->newQuery();
        
        foreach ($conditions as $key => $value) {
            $query->where($key, $value);
        }
        
        $existing = $query->first();
        
        if ($existing) {
            $existing->fill($attributes);
            $existing->save();
            return $existing;
        } else {
            return static::create(array_merge($conditions, $attributes));
        }
    }
    
    public function newQuery()
    {
        return new QueryBuilder($this);
    }
    
    protected function newFromBuilder($attributes)
    {
        $instance = new static();
        $instance->attributes = $attributes;
        $instance->exists = true;
        return $instance;
    }
    
    public function validate()
    {
        if (empty($this->rules)) {
            return true;
        }
        
        $validator = new Validation();
        return $validator->validate($this->attributes, $this->rules, $this->messages);
    }
    
    public function getValidationErrors()
    {
        $validator = new Validation();
        $validator->validate($this->attributes, $this->rules, $this->messages);
        return $validator->getErrors();
    }
    
    public function toArray()
    {
        $array = $this->attributes;
        
        // Remove hidden attributes
        foreach ($this->hidden as $hidden) {
            unset($array[$hidden]);
        }
        
        return $array;
    }
    
    public function toJson()
    {
        return json_encode($this->toArray());
    }
    
    public function refresh()
    {
        if (!isset($this->attributes[$this->primaryKey])) {
            return $this;
        }
        
        $fresh = static::find($this->attributes[$this->primaryKey]);
        if ($fresh) {
            $this->attributes = $fresh->attributes;
        }
        
        return $this;
    }
    
    public function __get($key)
    {
        return $this->getAttribute($key);
    }
    
    public function __set($key, $value)
    {
        $this->setAttribute($key, $value);
    }
    
    public function __isset($key)
    {
        return isset($this->attributes[$key]);
    }
    
    public function __unset($key)
    {
        unset($this->attributes[$key]);
    }
    
    public function __toString()
    {
        return $this->toJson();
    }
}