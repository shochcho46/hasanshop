<x-mail::message>
# {{ __('admin::mail.greeting', ['name' => $name]) }}

{{ $messageContent }}

{{ __('admin::mail.regards') }}<br>
**{{ config('app.name') }}**
</x-mail::message>
