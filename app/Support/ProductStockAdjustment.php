<?php

declare(strict_types=1);

namespace App\Support;

use DomainException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Integer algorithm contract only; business units remain disabled until explicitly approved. */
final readonly class ProductStockAdjustment
{
    public const MAX_QUANTITY = 2147483647;

    private function __construct(public int $delta, public string $reason, public string $idempotencyKey) {}

    public static function fromInput(array $input): self
    {
        $errors = [];
        foreach (array_diff(array_keys($input), ['delta', 'reason', 'idempotency_key']) as $field) {
            $errors[(string) $field] = ['This field is prohibited.'];
        }
        $delta = $input['delta'] ?? null;
        if (is_int($delta)) { $delta = (string) $delta; }
        if (!is_string($delta) || !preg_match('/\A-?[1-9][0-9]{0,9}\z/D', $delta)
            || abs((int) $delta) > self::MAX_QUANTITY) {
            $errors['delta'] = ['A bounded nonzero canonical integer adjustment is required.'];
        }
        $reason = $input['reason'] ?? null;
        if (!is_string($reason) || !mb_check_encoding($reason, 'UTF-8')
            || preg_match('/[\x00-\x1F\x7F]/u', $reason) || trim($reason) === '' || mb_strlen(trim($reason)) > 500) {
            $errors['reason'] = ['A bounded reason without control characters is required.'];
        }
        $key = $input['idempotency_key'] ?? null;
        if (!is_string($key) || strlen($key) !== 36 || !Str::isUuid($key)) {
            $errors['idempotency_key'] = ['A canonical UUID request key is required.'];
        }
        if ($errors !== []) { throw ValidationException::withMessages($errors); }

        return new self((int) $delta, trim($reason), strtolower($key));
    }

    public static function balance(mixed $value): int
    {
        if (is_int($value)) { $value = (string) $value; }
        if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D', $value)
            || (int) $value > self::MAX_QUANTITY) {
            throw new DomainException('The stored stock balance is invalid.');
        }

        return (int) $value;
    }
}
