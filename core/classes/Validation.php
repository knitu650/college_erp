<?php
namespace Core\Classes;

/**
 * Form Validation Class
 */
class Validation
{
    private array $errors = [];
    private array $data = [];

    public function validate(array $data, array $rules): array
    {
        $this->data = $data;
        $this->errors = [];
        
        foreach ($rules as $field => $ruleSet) {
            $this->validateField($field, $ruleSet);
        }
        
        return $this->errors;
    }

    private function validateField(string $field, string $ruleSet): void
    {
        $rules = explode('|', $ruleSet);
        $value = $this->data[$field] ?? null;
        
        foreach ($rules as $rule) {
            $this->applyRule($field, $value, $rule);
        }
    }

    private function applyRule(string $field, $value, string $rule): void
    {
        $ruleParts = explode(':', $rule);
        $ruleName = $ruleParts[0];
        $ruleParams = isset($ruleParts[1]) ? explode(',', $ruleParts[1]) : [];
        
        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    $this->addError($field, ucfirst($field) . ' is required');
                }
                break;
                
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, ucfirst($field) . ' must be a valid email');
                }
                break;
                
            case 'min':
                $min = (int) ($ruleParams[0] ?? 0);
                if ($value && strlen($value) < $min) {
                    $this->addError($field, ucfirst($field) . " must be at least {$min} characters");
                }
                break;
                
            case 'max':
                $max = (int) ($ruleParams[0] ?? 0);
                if ($value && strlen($value) > $max) {
                    $this->addError($field, ucfirst($field) . " must not exceed {$max} characters");
                }
                break;
                
            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->addError($field, ucfirst($field) . ' must be a number');
                }
                break;
                
            case 'integer':
                if ($value && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, ucfirst($field) . ' must be an integer');
                }
                break;
                
            case 'alpha':
                if ($value && !ctype_alpha($value)) {
                    $this->addError($field, ucfirst($field) . ' must contain only letters');
                }
                break;
                
            case 'alpha_num':
                if ($value && !ctype_alnum($value)) {
                    $this->addError($field, ucfirst($field) . ' must contain only letters and numbers');
                }
                break;
                
            case 'unique':
                $table = $ruleParams[0] ?? '';
                $column = $ruleParams[1] ?? $field;
                $except = $ruleParams[2] ?? null;
                
                if ($value && $this->isUnique($table, $column, $value, $except)) {
                    $this->addError($field, ucfirst($field) . ' already exists');
                }
                break;
                
            case 'exists':
                $table = $ruleParams[0] ?? '';
                $column = $ruleParams[1] ?? $field;
                
                if ($value && !$this->exists($table, $column, $value)) {
                    $this->addError($field, ucfirst($field) . ' does not exist');
                }
                break;
                
            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if ($value !== ($this->data[$confirmField] ?? null)) {
                    $this->addError($field, ucfirst($field) . ' confirmation does not match');
                }
                break;
                
            case 'date':
                if ($value && !strtotime($value)) {
                    $this->addError($field, ucfirst($field) . ' must be a valid date');
                }
                break;
                
            case 'date_after':
                $afterDate = $ruleParams[0] ?? '';
                if ($value && $afterDate && strtotime($value) <= strtotime($afterDate)) {
                    $this->addError($field, ucfirst($field) . " must be after {$afterDate}");
                }
                break;
                
            case 'date_before':
                $beforeDate = $ruleParams[0] ?? '';
                if ($value && $beforeDate && strtotime($value) >= strtotime($beforeDate)) {
                    $this->addError($field, ucfirst($field) . " must be before {$beforeDate}");
                }
                break;
                
            case 'in':
                if ($value && !in_array($value, $ruleParams)) {
                    $this->addError($field, ucfirst($field) . ' must be one of: ' . implode(', ', $ruleParams));
                }
                break;
                
            case 'regex':
                $pattern = $ruleParams[0] ?? '';
                if ($value && !preg_match($pattern, $value)) {
                    $this->addError($field, ucfirst($field) . ' format is invalid');
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        
        $this->errors[$field][] = $message;
    }

    private function isUnique(string $table, string $column, $value, $except = null): bool
    {
        $db = Database::getInstance();
        $query = $db->table($table)->where($column, $value);
        
        if ($except) {
            $query->where('id', '!=', $except);
        }
        
        return $query->first() !== null;
    }

    private function exists(string $table, string $column, $value): bool
    {
        $db = Database::getInstance();
        return $db->table($table)->where($column, $value)->first() !== null;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function getFirstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    public static function rules(): array
    {
        return [
            'user' => [
                'name' => 'required|max:255',
                'email' => 'required|email|unique:users',
                'password' => 'required|min:8|confirmed',
                'user_type' => 'required|in:1,2,3,4,5'
            ],
            'student' => [
                'roll_number' => 'required|unique:students',
                'first_name' => 'required|max:100',
                'last_name' => 'required|max:100',
                'email' => 'required|email|unique:students',
                'phone' => 'required|regex:/^[0-9]{10}$/',
                'date_of_birth' => 'required|date',
                'gender' => 'required|in:male,female,other',
                'course_id' => 'required|exists:courses,id',
                'admission_date' => 'required|date'
            ],
            'faculty' => [
                'employee_id' => 'required|unique:faculty',
                'first_name' => 'required|max:100',
                'last_name' => 'required|max:100',
                'email' => 'required|email|unique:faculty',
                'phone' => 'required|regex:/^[0-9]{10}$/',
                'department_id' => 'required|exists:departments,id',
                'designation' => 'required|max:100',
                'joining_date' => 'required|date'
            ]
        ];
    }
}
?>