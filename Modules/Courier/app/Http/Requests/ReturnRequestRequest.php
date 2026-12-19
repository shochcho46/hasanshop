<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** New return request: one parcel identifier plus a reason. Access: permission:courier.book,admin. */
class ReturnRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_]+$/'];

        return [
            'account' => ['nullable', 'integer'],
            'consignment_id' => [...$id, 'required_without_all:invoice,tracking_code'],
            'invoice' => [...$id, 'required_without_all:consignment_id,tracking_code'],
            'tracking_code' => [...$id, 'required_without_all:consignment_id,invoice'],
            'reason' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'consignment_id' => __('courier::accounts.returns.consignment_id'),
            'invoice' => __('courier::accounts.returns.invoice'),
            'tracking_code' => __('courier::accounts.returns.tracking_code'),
            'reason' => __('courier::accounts.returns.reason'),
        ];
    }

    /** @return array<string, string> */
    public function returnData(): array
    {
        return array_map(fn ($v) => trim((string) $v), array_filter(
            $this->safe()->only(['consignment_id', 'invoice', 'tracking_code', 'reason']),
            fn ($v) => $v !== null && trim((string) $v) !== '',
        ));
    }
}
