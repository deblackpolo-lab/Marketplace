<?php

declare(strict_types=1);

namespace App\Support;

use App\Policies\ClientPolicy;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Whole FCFA, bounded by the existing DECIMAL(18,2); never converted to float. */
final class DraftProductInput
{
    public const MAX_PRICE_FCFA = '9999999999999999';

    public static function content(array $input, bool $editing): array
    {
        $fields = ['designation_en', 'designation_fr', 'description_en', 'description_fr', 'categorie_id', 'price_fcfa'];
        if ($editing) { $fields[] = 'revision'; }
        self::only($input, $fields);
        $rules = [
            'designation_en' => ['required', 'string', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'designation_fr' => ['required', 'string', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'description_en' => ['nullable', 'string', 'max:10000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
            'description_fr' => ['nullable', 'string', 'max:10000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ];
        foreach ($fields as $field) {
            if (isset($input[$field]) && is_string($input[$field]) && !mb_check_encoding($input[$field], 'UTF-8')) {
                throw ValidationException::withMessages([$field => __('draftproducts.invalid')]);
            }
        }
        foreach (['designation_en', 'designation_fr', 'description_en', 'description_fr'] as $field) {
            if (is_string($input[$field] ?? null)) { $input[$field] = trim($input[$field]); }
        }
        $values = Validator::make($input, $rules)->validate();
        $category = ClientPolicy::identifier($input['categorie_id'] ?? null);
        if ($category === null) { throw ValidationException::withMessages(['categorie_id' => __('draftproducts.invalid_category')]); }
        $price = $input['price_fcfa'] ?? null;
        if (is_int($price)) { $price = (string) $price; }
        if (!is_string($price) || !preg_match('/\A(?:0|[1-9][0-9]{0,15})\z/D', $price)) {
            throw ValidationException::withMessages(['price_fcfa' => __('draftproducts.invalid_price')]);
        }
        $values['categorie_id'] = (int) $category;
        $values['prix'] = $price.'.00';
        if ($editing) { $values['revision'] = self::revision($input['revision'] ?? null); }

        return $values;
    }

    public static function revision(mixed $value): int
    {
        $id = ClientPolicy::identifier($value);
        if ($id === null) { throw ValidationException::withMessages(['revision' => __('draftproducts.conflict')]); }

        return (int) $id;
    }

    public static function only(array $input, array $allowed): void
    {
        $errors = [];
        foreach (array_diff(array_keys($input), $allowed) as $key) { $errors[(string) $key] = [__('draftproducts.prohibited')]; }
        if ($errors !== []) { throw ValidationException::withMessages($errors); }
    }

    public static function price(mixed $stored): ?string
    {
        if (!is_string($stored) && !is_int($stored)) { return null; }
        if (!preg_match('/\A(0|[1-9][0-9]{0,15})(?:\.00)?\z/D', (string) $stored, $match)) { return null; }

        return $match[1];
    }
}
