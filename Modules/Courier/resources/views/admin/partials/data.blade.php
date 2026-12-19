{{--
    Renders any courier reply safely (the exact fields are not documented, so nothing is assumed):
    a list of records → a table; an object → key/value rows; nested values recurse two levels, then JSON.
    @include('courier::admin.partials.data', ['value' => $array])
--}}
@php
    $depth = $depth ?? 0;
    $label = fn ($key) => is_string($key) ? \Illuminate\Support\Str::headline($key) : '#'.($key + 1);
    $isRecordList = is_array($value) && $value !== [] && array_is_list($value)
        && collect($value)->every(fn ($row) => is_array($row) && ! array_is_list($row));
@endphp
@if (! is_array($value))
    @if ($value === null || $value === '')
        <span class="text-body-secondary">—</span>
    @elseif (is_bool($value))
        {{ $value ? __('courier::accounts.yes') : __('courier::accounts.no') }}
    @else
        {{ (string) $value }}
    @endif
@elseif ($value === [])
    <span class="text-body-secondary">{{ __('courier::accounts.data.empty') }}</span>
@elseif ($depth >= 2)
    <code class="small text-wrap">{{ \Illuminate\Support\Str::limit(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 300) }}</code>
@elseif ($isRecordList)
    @php
        $columns = collect($value)->flatMap(fn ($row) => array_keys($row))->unique()->take(14)->values();
    @endphp
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" class="small text-nowrap">{{ $label($column) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($value as $row)
                    <tr>
                        @foreach ($columns as $column)
                            <td class="small">@include('courier::admin.partials.data', ['value' => $row[$column] ?? null, 'depth' => $depth + 1])</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@elseif (array_is_list($value))
    <ul class="mb-0 ps-3 small">
        @foreach ($value as $item)
            <li>@include('courier::admin.partials.data', ['value' => $item, 'depth' => $depth + 1])</li>
        @endforeach
    </ul>
@else
    <dl class="row mb-0 small">
        @foreach ($value as $key => $item)
            <dt class="col-sm-4 text-body-secondary fw-normal">{{ $label($key) }}</dt>
            <dd class="col-sm-8">@include('courier::admin.partials.data', ['value' => $item, 'depth' => $depth + 1])</dd>
        @endforeach
    </dl>
@endif
