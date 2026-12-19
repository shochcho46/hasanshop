<?php

namespace Tests\Feature\I18n;

use Modules\Category\Models\Category;
use Modules\Product\Models\Product;

class TranslatableTest extends I18nTestCase
{
    public function test_product_falls_back_to_english_when_bangla_is_empty(): void
    {
        $product = Product::factory()->create([
            'name' => 'Cotton Panjabi',
            'name_bn' => 'সুতির পাঞ্জাবি',
            'short_description' => 'Soft cotton.',
            'short_description_bn' => '   ',
            'description' => 'Long text',
        ]);

        app()->setLocale('en');
        $this->assertSame('Cotton Panjabi', $product->tr('name'));

        app()->setLocale('bn');
        $this->assertSame('সুতির পাঞ্জাবি', $product->tr('name'));
        $this->assertSame('Soft cotton.', $product->tr('short_description'));
        $this->assertSame('Long text', $product->tr('description'));
        $this->assertSame('Cotton Panjabi', $product->tr('name', 'en'));
        $this->assertTrue($product->hasTranslation('name'));
        $this->assertFalse($product->hasTranslation('short_description'));

        // Non-translatable attributes are returned as they are.
        $this->assertSame($product->sku, $product->tr('sku'));
    }

    public function test_category_bangla_fields(): void
    {
        $category = Category::factory()->create(['name' => 'Fashion', 'name_bn' => 'ফ্যাশন', 'description' => 'Clothes']);

        app()->setLocale('bn');
        $this->assertSame('ফ্যাশন', $category->tr('name'));
        $this->assertSame('Clothes', $category->tr('description'));

        $category->update(['description_bn' => 'পোশাক']);
        $this->assertSame('পোশাক', $category->fresh()->tr('description'));
    }
}
