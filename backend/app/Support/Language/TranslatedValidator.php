<?php

namespace App\Support\Language;

use Illuminate\Validation\Validator;

/**
 * Names a field in Indonesian validation messages: `items.0.qty` is looked up as `qty` in lang/id/validation.php, and a
 * field without a name there is "Isian ini", so an English field key never ends up in an Indonesian sentence.
 */
final class TranslatedValidator extends Validator
{
    public function getDisplayableAttribute($attribute): string
    {
        $primary = $this->getPrimaryAttribute($attribute);
        if ($this->translator->getLocale() !== 'id' || isset($this->customAttributes[$attribute]) || isset($this->customAttributes[$primary])) {
            return parent::getDisplayableAttribute($attribute);
        }
        $names = (array) $this->translator->get('validation.attributes', [], 'id');
        $words = array_filter(explode('.', $attribute), fn (string $part) => ! ctype_digit($part));

        return $names[$attribute] ?? $names[end($words) ?: ''] ?? 'Isian ini';
    }
}
