{{--
    Parallax aurora backdrop for a page header (motion layer: fx.js initBackdrops). Put it as the FIRST child of a
    positioned host with the `has-backdrop` class. Layers drift with scroll by data-depth and follow the pointer on
    desktop; without JS (or with reduced motion) it is a still aurora.
    @param ?string $image  optional image layer (e.g. the category image), shown faintly at mid depth
    @param string  $tone   soft (paper) | dark (ink)
    @param bool    $orbs   floating aurora orbs at the front layer
--}}
@props(['image' => null, 'tone' => 'soft', 'orbs' => true])
<div {{ $attributes->class(['backdrop', 'backdrop--'.$tone]) }} data-backdrop aria-hidden="true">
    <div class="backdrop__layer" data-depth="0.18"><div class="aurora"><span></span><span></span><span></span><span></span></div></div>
    @if ($image)
        <div class="backdrop__layer backdrop__img" data-depth="0.42"><img src="{{ $image }}" alt="" width="1600" height="900" decoding="async" fetchpriority="low"></div>
    @endif
    @if ($orbs)
        <div class="backdrop__layer backdrop__orbs" data-depth="0.75"><i></i><i></i><i></i></div>
    @endif
    <div class="backdrop__grain"></div>
</div>
