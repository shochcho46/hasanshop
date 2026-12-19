<?php

namespace Modules\Setting\Http\Requests;

/** Storefront policy pages (phase 10): plain text, rendered escaped with paragraph breaks. */
class UpdatePagesSettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'pages';
    }

    protected function fieldRules(): array
    {
        $text = ['nullable', 'string', 'max:20000'];

        return [
            'about' => $text,
            'privacy' => $text,
            'terms' => $text,
            'returns' => $text,
        ];
    }
}
