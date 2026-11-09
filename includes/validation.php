<?php
/**
 * Server-side validation. Rules are pipe-separated strings:
 *   required | nullable | max:N | min:N | email | url | int | between:A,B |
 *   in:a,b,c | date | slug | bool
 * validate() returns [cleanValues, errors]; errors is empty when everything passed.
 */
declare(strict_types=1);

/** Trim, normalise newlines, drop control characters (keeping \n and \t). */
function clean_text(string $s): string
{
    $s = str_replace("\r\n", "\n", $s);
    $s = str_replace("\r", "\n", $s);
    $s = preg_replace('/[^\P{C}\n\t]/u', '', $s) ?? '';
    return trim($s);
}

/**
 * @param array<string,mixed>  $input
 * @param array<string,string> $rules
 * @param array<string,string> $labels
 * @return array{0:array<string,string>,1:array<string,string>}
 */
function validate(array $input, array $rules, array $labels = []): array
{
    $clean = [];
    $errors = [];

    foreach ($rules as $field => $ruleString) {
        $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        $raw = $input[$field] ?? '';

        if (is_array($raw)) {
            $errors[$field] = "$label is not valid.";
            $clean[$field] = '';
            continue;
        }
        $raw = (string) $raw;
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $errors[$field] = "$label contains characters that cannot be saved.";
            $clean[$field] = '';
            continue;
        }

        $value = clean_text($raw);
        $clean[$field] = $value;
        $rulesList = explode('|', $ruleString);

        if ($value === '') {
            if (in_array('required', $rulesList, true)) {
                $errors[$field] = "$label is required.";
            }
            continue;
        }

        foreach ($rulesList as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $msg = match ($name) {
                'max'     => mb_strlen($value) > (int) $arg ? "$label must be at most $arg characters." : null,
                'min'     => mb_strlen($value) < (int) $arg ? "$label must be at least $arg characters." : null,
                'email'   => (!filter_var($value, FILTER_VALIDATE_EMAIL) || mb_strlen($value) > 254)
                                ? "Enter a valid email address, like name@example.com." : null,
                'url'     => !preg_match('#^https?://#i', $value) || !filter_var($value, FILTER_VALIDATE_URL)
                                ? "$label must be a full web address starting with http:// or https://." : null,
                'int'     => !preg_match('/^-?\d+$/', $value) ? "$label must be a whole number." : null,
                'between' => (function () use ($value, $arg, $label) {
                    [$lo, $hi] = array_map('floatval', explode(',', (string) $arg));
                    return (!is_numeric($value) || (float) $value < $lo || (float) $value > $hi)
                        ? "$label must be between $lo and $hi." : null;
                })(),
                'in'      => !in_array($value, explode(',', (string) $arg), true) ? "Choose a valid option for $label." : null,
                'date'    => !valid_date($value) ? "$label must be a real date in YYYY-MM-DD format." : null,
                'slug'    => !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)
                                ? "$label may only use lowercase letters, numbers and single hyphens." : null,
                default   => null,
            };
            if ($msg !== null) {
                $errors[$field] = $msg;
                break;
            }
        }
    }

    return [$clean, $errors];
}

function valid_date(string $value): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}
