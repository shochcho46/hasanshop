<?php

namespace App;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\AbstractPaginator;

/**
 * Standard API envelope (CLAUDE.md §5):
 *   success: { "success": true,  "message": "...", "data": {...}, "meta": { "pagination": {...} } }
 *   error:   { "success": false, "message": "...", "errors": { "field": ["msg"] } }
 */
trait ApiResponseTrait
{
    protected function successResponse(mixed $data = null, ?string $message = null, int $code = 200, array $meta = []): JsonResponse
    {
        return response()->json(static::buildSuccessPayload($data, $message, $meta), $data instanceof JsonResponse ? $data->status() : $code);
    }

    protected function errorResponse(?string $message = null, int $code = 400, ?array $errors = null): JsonResponse
    {
        return response()->json(static::buildErrorPayload($message, $errors), $code);
    }

    /**
     * Build the success envelope. Paginated resource collections / paginators get meta.pagination.
     */
    public static function buildSuccessPayload(mixed $data = null, ?string $message = null, array $meta = []): array
    {
        $payload = [
            'success' => true,
            'message' => $message ?? static::defaultApiMessage('ok', 'OK'),
        ];

        if ($data instanceof JsonResponse) {
            $decoded = $data->getData(true);
            if (isset($decoded['meta']) && is_array($decoded['meta'])) {
                $meta = array_merge($decoded['meta'], $meta);
            }
            $data = is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : $decoded;
        }

        $paginator = match (true) {
            $data instanceof ResourceCollection && $data->resource instanceof AbstractPaginator => $data->resource,
            $data instanceof AbstractPaginator => $data,
            default => null,
        };

        if ($paginator !== null) {
            $meta['pagination'] = static::paginationMeta($paginator);
            $data = $data instanceof ResourceCollection
                ? $data->collection->map(fn ($item) => $item instanceof JsonResource ? $item->resolve(request()) : $item)->all()
                : $paginator->items();
        } elseif ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        } elseif ($data instanceof Arrayable) {
            $data = $data->toArray();
        }

        if ($data !== null) {
            $payload['data'] = $data;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return $payload;
    }

    public static function buildErrorPayload(?string $message = null, ?array $errors = null): array
    {
        $payload = [
            'success' => false,
            'message' => $message ?? static::defaultApiMessage('error', 'Something went wrong.'),
        ];

        if ($errors) {
            $payload['errors'] = $errors;
        }

        return $payload;
    }

    /** The default envelope message in the request's language (admin::api), with an English fallback. */
    protected static function defaultApiMessage(string $key, string $fallback): string
    {
        $message = __('admin::api.'.$key);

        return is_string($message) && $message !== 'admin::api.'.$key ? $message : $fallback;
    }

    public static function paginationMeta(AbstractPaginator $paginator): array
    {
        $isLengthAware = $paginator instanceof LengthAwarePaginator;

        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $isLengthAware ? $paginator->lastPage() : null,
            'per_page' => $paginator->perPage(),
            'total' => $isLengthAware ? $paginator->total() : null,
        ];
    }
}
