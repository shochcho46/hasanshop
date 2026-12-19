<?php

namespace Modules\Setting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Setting\Support\SettingSchema;

/**
 * Base Form Request for one settings group. Subclasses declare the group and the
 * strict field rules; this class adds the `clear[...]` flags for secret and file keys.
 * Access is enforced by route middleware (permission:settings.edit,admin).
 */
abstract class SettingsFormRequest extends FormRequest
{
    /** Money-safe amount: up to 9 integer digits and at most 2 decimals. */
    protected const AMOUNT_REGEX = 'regex:/^\d{1,9}(\.\d{1,2})?$/';

    /** Loose phone / hotline format. */
    protected const PHONE_REGEX = 'regex:/^\+?[0-9][0-9\s\-()]{4,19}$/';

    abstract public function group(): string;

    /** @return array<string, mixed> */
    abstract protected function fieldRules(): array;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->fieldRules();
        $rules['clear'] = ['sometimes', 'array'];

        foreach ($this->clearableKeys() as $key) {
            $rules["clear.{$key}"] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    /** Secret and file keys whose `clear` box was ticked. @return list<string> */
    public function clearedKeys(): array
    {
        $clear = (array) $this->validated('clear', []);

        return array_values(array_filter(
            $this->clearableKeys(),
            fn (string $key) => filter_var($clear[$key] ?? false, FILTER_VALIDATE_BOOLEAN),
        ));
    }

    /** Validated field values without the control flags. @return array<string, mixed> */
    public function settingValues(): array
    {
        return collect($this->validated())->except('clear')->all();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(SettingSchema::fields($this->group()))
            ->mapWithKeys(fn (array $field, string $key) => [$key => strtolower($field['label'])])
            ->all();
    }

    /** @return list<string> */
    private function clearableKeys(): array
    {
        return array_merge(
            SettingSchema::keysOfType($this->group(), 'secret'),
            SettingSchema::keysOfType($this->group(), 'file'),
        );
    }
}
