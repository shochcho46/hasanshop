@props(['title', 'icon' => 'bag'])
<div {{ $attributes->class(['empty']) }}>
    <div class="empty__orb" aria-hidden="true"><x-storefront::icon :name="$icon" :size="34" /></div>
    <h2 class="empty__title">{{ $title }}</h2>
    <div class="empty__body">{{ $slot }}</div>
</div>
