<?php

namespace Modules\Report\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Report\Support\DateBucket;
use Modules\Report\Support\DateRange;

/** Period filter shared by the reports page and the CSV exports. */
class ReportFilterRequest extends FormRequest
{
    public const TABS = [
        'summary' => 'Profit & loss',
        'sales' => 'Sales by period',
        'products' => 'By product',
        'categories' => 'By category',
        'payments' => 'Payment collection',
        'outstanding' => 'Outstanding',
        'delivery' => 'Delivery expense',
        'status' => 'Order status',
        'expenses' => 'Expenses',
    ];

    /** @return array<string, string> tab => label in the current language */
    public static function tabs(): array
    {
        $tabs = [];
        foreach (array_keys(self::TABS) as $tab) {
            $tabs[$tab] = __('report::reports.tabs.'.$tab);
        }

        return $tabs;
    }

    public function authorize(): bool
    {
        return true; // route middleware checks reports.view / reports.export
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
            'period' => ['nullable', Rule::in(array_keys(DateRange::PRESETS))],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'granularity' => ['nullable', Rule::in(array_keys(DateBucket::GRANULARITIES))],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $from = $this->input('from');
            $to = $this->input('to');
            if ($this->input('period') === 'custom' && is_string($from) && is_string($to)
                && strtotime($from) !== false && strtotime($to) !== false
                && (strtotime($to) - strtotime($from)) > 10 * 366 * 86400) {
                $validator->errors()->add('to', __('report::reports.validation.max_range'));
            }
        }];
    }

    public function messages(): array
    {
        return [
            'from.required_if' => __('report::reports.validation.from_required'),
            'to.required_if' => __('report::reports.validation.to_required'),
            'to.after_or_equal' => __('report::reports.validation.to_after'),
        ];
    }

    public function range(): DateRange
    {
        return DateRange::fromPreset($this->validated('period') ?? 'month', $this->validated('from'), $this->validated('to'));
    }

    public function tab(): string
    {
        return $this->validated('tab') ?? 'summary';
    }

    public function granularity(DateRange $range): string
    {
        return $this->validated('granularity') ?? $range->suggestedGranularity();
    }
}
