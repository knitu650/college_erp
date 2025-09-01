<?php

namespace Core\Classes;

use Exception;

class Validation
{
    private $errors = [];
    private $data = [];
    private $rules = [];
    private $messages = [];
    
    private $defaultMessages = [
        'required' => 'The {field} field is required.',
        'email' => 'The {field} field must be a valid email address.',
        'min' => 'The {field} field must be at least {min} characters.',
        'max' => 'The {field} field must not exceed {max} characters.',
        'numeric' => 'The {field} field must be a number.',
        'integer' => 'The {field} field must be an integer.',
        'alpha' => 'The {field} field must contain only letters.',
        'alpha_num' => 'The {field} field must contain only letters and numbers.',
        'url' => 'The {field} field must be a valid URL.',
        'date' => 'The {field} field must be a valid date.',
        'unique' => 'The {field} has already been taken.',
        'exists' => 'The selected {field} is invalid.',
        'confirmed' => 'The {field} confirmation does not match.',
        'in' => 'The selected {field} is invalid.',
        'not_in' => 'The selected {field} is invalid.',
        'regex' => 'The {field} field format is invalid.',
        'phone' => 'The {field} field must be a valid phone number.',
        'file' => 'The {field} field must be a file.',
        'image' => 'The {field} field must be an image.',
        'mimes' => 'The {field} field must be a file of type: {mimes}.',
        'size' => 'The {field} field must be {size} KB.',
        'between' => 'The {field} field must be between {min} and {max}.',
        'boolean' => 'The {field} field must be true or false.',
        'json' => 'The {field} field must be a valid JSON string.',
        'password' => 'The {field} field must contain at least 8 characters with uppercase, lowercase, number and special character.',
    ];
    
    public function validate($data, $rules, $messages = [])
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->messages = array_merge($this->defaultMessages, $messages);
        $this->errors = [];
        
        foreach ($this->rules as $field => $fieldRules) {
            $this->validateField($field, $fieldRules);
        }
        
        return empty($this->errors);
    }
    
    private function validateField($field, $rules)
    {
        $rules = is_string($rules) ? explode('|', $rules) : $rules;
        $value = $this->data[$field] ?? null;
        
        foreach ($rules as $rule) {
            $this->validateRule($field, $value, $rule);
        }
    }
    
    private function validateRule($field, $value, $rule)
    {
        // Parse rule and parameters
        $parameters = [];
        if (strpos($rule, ':') !== false) {
            [$rule, $paramString] = explode(':', $rule, 2);
            $parameters = explode(',', $paramString);
        }
        
        $methodName = 'validate' . ucfirst(camelCase($rule));
        
        if (method_exists($this, $methodName)) {
            $result = $this->$methodName($field, $value, $parameters);
            
            if (!$result) {
                $this->addError($field, $rule, $parameters);
            }
        } else {
            throw new Exception("Validation rule '{$rule}' not found");
        }
    }
    
    private function addError($field, $rule, $parameters = [])
    {
        $message = $this->messages[$rule] ?? $this->defaultMessages[$rule] ?? 'Validation failed';
        
        // Replace placeholders
        $message = str_replace('{field}', $this->getFieldName($field), $message);
        
        foreach ($parameters as $index => $param) {
            $message = str_replace('{' . $index . '}', $param, $message);
            $message = str_replace('{min}', $param, $message);
            $message = str_replace('{max}', $param, $message);
            $message = str_replace('{size}', $param, $message);
            $message = str_replace('{mimes}', implode(', ', $parameters), $message);
        }
        
        $this->errors[$field][] = $message;
    }
    
    private function getFieldName($field)
    {
        return ucwords(str_replace(['_', '-'], ' ', $field));
    }
    
    // Validation Rules
    
    private function validateRequired($field, $value, $parameters)
    {
        return !empty($value) || $value === '0' || $value === 0;
    }
    
    private function validateEmail($field, $value, $parameters)
    {
        return empty($value) || filter_var($value, FILTER_VALIDATE_EMAIL);
    }
    
    private function validateMin($field, $value, $parameters)
    {
        $min = $parameters[0] ?? 0;
        return empty($value) || strlen($value) >= $min;
    }
    
    private function validateMax($field, $value, $parameters)
    {
        $max = $parameters[0] ?? PHP_INT_MAX;
        return empty($value) || strlen($value) <= $max;
    }
    
    private function validateNumeric($field, $value, $parameters)
    {
        return empty($value) || is_numeric($value);
    }
    
    private function validateInteger($field, $value, $parameters)
    {
        return empty($value) || filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
    
    private function validateAlpha($field, $value, $parameters)
    {
        return empty($value) || ctype_alpha($value);
    }
    
    private function validateAlphaNum($field, $value, $parameters)
    {
        return empty($value) || ctype_alnum($value);
    }
    
    private function validateUrl($field, $value, $parameters)
    {
        return empty($value) || filter_var($value, FILTER_VALIDATE_URL);
    }
    
    private function validateDate($field, $value, $parameters)
    {
        return empty($value) || strtotime($value) !== false;
    }
    
    private function validateUnique($field, $value, $parameters)
    {
        if (empty($value)) return true;
        
        $table = $parameters[0] ?? null;
        $column = $parameters[1] ?? $field;
        $except = $parameters[2] ?? null;
        
        if (!$table) {
            throw new Exception("Table name required for unique validation");
        }
        
        $db = Database::getInstance();
        $where = "$column = :value";
        $params = [':value' => $value];
        
        if ($except) {
            $where .= " AND id != :except";
            $params[':except'] = $except;
        }
        
        return !$db->exists($table, $where, $params);
    }
    
    private function validateExists($field, $value, $parameters)
    {
        if (empty($value)) return true;
        
        $table = $parameters[0] ?? null;
        $column = $parameters[1] ?? $field;
        
        if (!$table) {
            throw new Exception("Table name required for exists validation");
        }
        
        $db = Database::getInstance();
        return $db->exists($table, "$column = :value", [':value' => $value]);
    }
    
    private function validateConfirmed($field, $value, $parameters)
    {
        $confirmField = $field . '_confirmation';
        $confirmValue = $this->data[$confirmField] ?? null;
        
        return $value === $confirmValue;
    }
    
    private function validateIn($field, $value, $parameters)
    {
        return empty($value) || in_array($value, $parameters);
    }
    
    private function validateNotIn($field, $value, $parameters)
    {
        return empty($value) || !in_array($value, $parameters);
    }
    
    private function validateRegex($field, $value, $parameters)
    {
        $pattern = $parameters[0] ?? null;
        
        if (!$pattern) {
            throw new Exception("Pattern required for regex validation");
        }
        
        return empty($value) || preg_match($pattern, $value);
    }
    
    private function validatePhone($field, $value, $parameters)
    {
        return empty($value) || preg_match(REGEX_PHONE, $value);
    }
    
    private function validateFile($field, $value, $parameters)
    {
        return isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK;
    }
    
    private function validateImage($field, $value, $parameters)
    {
        if (!$this->validateFile($field, $value, $parameters)) {
            return false;
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        return in_array($_FILES[$field]['type'], $allowedTypes);
    }
    
    private function validateMimes($field, $value, $parameters)
    {
        if (!$this->validateFile($field, $value, $parameters)) {
            return false;
        }
        
        $fileExtension = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        return in_array($fileExtension, $parameters);
    }
    
    private function validateSize($field, $value, $parameters)
    {
        if (!$this->validateFile($field, $value, $parameters)) {
            return false;
        }
        
        $maxSize = ($parameters[0] ?? 2048) * 1024; // Convert KB to bytes
        return $_FILES[$field]['size'] <= $maxSize;
    }
    
    private function validateBetween($field, $value, $parameters)
    {
        $min = $parameters[0] ?? 0;
        $max = $parameters[1] ?? PHP_INT_MAX;
        
        if (is_numeric($value)) {
            return $value >= $min && $value <= $max;
        }
        
        $length = strlen($value);
        return $length >= $min && $length <= $max;
    }
    
    private function validateBoolean($field, $value, $parameters)
    {
        return empty($value) || in_array($value, [true, false, 1, 0, '1', '0', 'true', 'false']);
    }
    
    private function validateJson($field, $value, $parameters)
    {
        if (empty($value)) return true;
        
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    private function validatePassword($field, $value, $parameters)
    {
        if (empty($value)) return true;
        
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number, 1 special character
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $value);
    }
    
    private function validateDateBefore($field, $value, $parameters)
    {
        if (empty($value)) return true;
        
        $beforeDate = $parameters[0] ?? date('Y-m-d');
        return strtotime($value) < strtotime($beforeDate);
    }
    
    private function validateDateAfter($field, $value, $parameters)
    {
        if (empty($value)) return true;
        
        $afterDate = $parameters[0] ?? date('Y-m-d');
        return strtotime($value) > strtotime($afterDate);
    }
    
    private function validateSame($field, $value, $parameters)
    {
        $otherField = $parameters[0] ?? null;
        
        if (!$otherField) {
            throw new Exception("Field name required for same validation");
        }
        
        return $value === ($this->data[$otherField] ?? null);
    }
    
    private function validateDifferent($field, $value, $parameters)
    {
        $otherField = $parameters[0] ?? null;
        
        if (!$otherField) {
            throw new Exception("Field name required for different validation");
        }
        
        return $value !== ($this->data[$otherField] ?? null);
    }
    
    public function getErrors()
    {
        return $this->errors;
    }
    
    public function hasErrors()
    {
        return !empty($this->errors);
    }
    
    public function getFirstError($field = null)
    {
        if ($field) {
            return $this->errors[$field][0] ?? null;
        }
        
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }
        
        return null;
    }
    
    public function addError($field, $message)
    {
        $this->errors[$field][] = $message;
    }
    
    public function addCustomRule($name, $callback, $message = null)
    {
        if ($message) {
            $this->defaultMessages[$name] = $message;
        }
        
        $methodName = 'validate' . ucfirst(camelCase($name));
        $this->$methodName = $callback;
    }
    
    public function sometimes($field, $rules, $callback)
    {
        if (call_user_func($callback, $this->data)) {
            $this->validateField($field, $rules);
        }
    }
    
    public function after($callback)
    {
        call_user_func($callback, $this);
    }
    
    public static function make($data, $rules, $messages = [])
    {
        $validator = new self();
        $validator->validate($data, $rules, $messages);
        return $validator;
    }
}

// Helper function for camelCase conversion
function camelCase($string)
{
    return lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $string))));
}