@foreach ($products as $product)
    <x-storefront::product-card :product="$product" />
@endforeach
