<?php
declare(strict_types=1);

namespace App\Core;

/**
 * One field definition drives both the HTML (Views/partials/fields.php) and the validation here,
 * so a form can never show a rule the server does not enforce.
 *
 * Field keys: label, type, required, options, min, max, scale, default, help, unique ('table.column'), wide
 */
final class Form
{
    /** @return array{0: array, 1: array} clean data and errors, both keyed by field name */
    public static function validate(array $fields, array $input, int $ignoreId = 0): array
    {
        $data = $errors = [];
        foreach ($fields as $name => $field) {
            $type = $field['type'] ?? 'text';
            $raw = $input[$name] ?? '';
            $value = is_string($raw) ? $raw : '';
            if ($type !== 'password') {
                $value = trim(str_replace("\r\n", "\n", $value));
            }
            if (!mb_check_encoding($value, 'UTF-8')) {
                $errors[$name] = 'This contains characters that cannot be stored.';
                continue;
            }
            if ($value === '') {
                $data[$name] = null;
                if (!empty($field['required'])) {
                    $errors[$name] = $field['label'] . ' is required.';
                }
                continue;
            }
            $error = self::check($type, $field, $value);
            if ($error === null && isset($field['unique'])) {
                [$table, $column] = explode('.', $field['unique']);
                if (Db::value("SELECT 1 FROM $table WHERE $column = ? AND id <> ?", [$value, $ignoreId])) {
                    $error = 'This ' . lcfirst($field['label']) . ' is already in use.';
                }
            }
            if ($error !== null) {
                $errors[$name] = $error;
            }
            $data[$name] = $type === 'datetime-local' ? str_replace('T', ' ', $value) . ':00' : $value;
        }
        return [$data, $errors];
    }

    private static function check(string $type, array $field, string $value): ?string
    {
        switch ($type) {
            case 'int':
            case 'decimal':
                $scale = $type === 'int' ? 0 : ($field['scale'] ?? 2);
                if (!preg_match('/^\d{1,11}' . ($scale ? "(\\.\\d{1,$scale})?" : '') . '$/D', $value)) {
                    return $scale ? "Enter a number with up to $scale decimal places." : 'Enter a whole number.';
                }
                $min = $field['min'] ?? 0;
                $max = $field['max'] ?? 1000000000;
                return $value < $min || $value > $max ? "Enter a value from $min to $max." : null;
            case 'select':
                return array_key_exists($value, self::options($field)) ? null : 'Choose one of the listed options.';
            case 'email':
                return strlen($value) <= 190 && filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.';
            case 'tel':
                return preg_match('/^[0-9+()\-. ]{5,30}$/D', $value) ? null : 'Enter a valid phone number.';
            case 'date':
            case 'datetime-local':
            case 'month':
                $format = ['date' => 'Y-m-d', 'datetime-local' => 'Y-m-d\TH:i', 'month' => 'Y-m'][$type];
                $date = \DateTime::createFromFormat('!' . $format, $value);
                if (!$date || $date->format($format) !== $value || $date->format('Y') < 1900 || $date->format('Y') > 2100) {
                    return 'Enter a valid date.';
                }
                if (isset($field['max']) && $value > $field['max']) {
                    return 'This date cannot be in the future.';
                }
                return null;
            default:
                $max = $field['max'] ?? ($type === 'textarea' ? 10000 : 200);
                if (isset($field['min']) && mb_strlen($value) < $field['min']) {
                    return "Use at least {$field['min']} characters.";
                }
                return mb_strlen($value) > $max ? "Keep this under $max characters." : null;
        }
    }

    public static function options(array $field): array
    {
        $options = $field['options'] ?? [];
        return $options instanceof \Closure ? $options() : $options;
    }

    /** ['active', 'in_progress'] becomes ['active' => 'Active', 'in_progress' => 'In progress']. */
    public static function choices(string ...$values): array
    {
        return array_combine($values, array_map('label', $values));
    }
}
