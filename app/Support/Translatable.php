<?php

namespace App\Support;

/**
 * Bangla i18n: optional per-locale columns on a model ("name" + "name_bn").
 *
 *   $product->tr('name')          // Bangla name in the bn locale when filled, else the English name
 *   $product->tr('description', 'bn')
 *
 * The English column is the source of truth (slugs, SKUs, search, orders snapshot it);
 * the "<attribute>_bn" column is optional. List the translatable attributes in
 * `protected array $translatable = ['name', 'description'];` on the model.
 */
trait Translatable
{
    /** Attribute in the given (default: current) locale, falling back to the base column. */
    public function tr(string $attribute, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $base = $this->getAttribute($attribute);

        if ($locale === 'en' || ! $this->isTranslatableAttribute($attribute)) {
            return $base;
        }

        $translated = $this->getAttribute($attribute.'_'.$locale);

        return is_string($translated) && trim($translated) !== '' ? $translated : $base;
    }

    /** True when the attribute has a non-empty value for the locale (no fallback). */
    public function hasTranslation(string $attribute, string $locale = 'bn'): bool
    {
        if ($locale === 'en') {
            return filled($this->getAttribute($attribute));
        }

        $value = $this->getAttribute($attribute.'_'.$locale);

        return $this->isTranslatableAttribute($attribute) && is_string($value) && trim($value) !== '';
    }

    /** @return list<string> */
    public function translatableAttributes(): array
    {
        return property_exists($this, 'translatable') ? array_values((array) $this->translatable) : [];
    }

    public function isTranslatableAttribute(string $attribute): bool
    {
        return in_array($attribute, $this->translatableAttributes(), true);
    }
}
