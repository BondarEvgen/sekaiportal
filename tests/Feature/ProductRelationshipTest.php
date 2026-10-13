<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_belong_to_multiple_categories(): void
    {
        $product = Product::factory()->create();

        $categories = Category::factory()->count(2)->create();
        $unrelated = Category::factory()->create();

        $product->categories()->attach($categories->modelKeys());

        $actualCategories = $product->categories;

        $this->assertCount(2, $actualCategories);

        foreach ($categories as $category) {
            $this->assertTrue($actualCategories->contains($category));
        }

        $this->assertFalse($actualCategories->contains($unrelated));
    }

    public function test_category_can_have_multiple_products(): void
    {
        $category = Category::factory()->create();

        $products = Product::factory()->count(2)->create();
        $unrelated = Product::factory()->create();

        $category->products()->attach($products->modelKeys());

        $actualProducts = $category->products;

        $this->assertCount(2, $actualProducts);

        foreach ($products as $product) {
            $this->assertTrue($actualProducts->contains($product));
        }

        $this->assertFalse($actualProducts->contains($unrelated));
    }

    public function test_product_has_translations(): void
    {
        $product = Product::factory()->create();

        $spanish = ProductTranslation::factory()
            ->for($product)
            ->create(['locale' => 'es']);

        $english = ProductTranslation::factory()
            ->for($product)
            ->create(['locale' => 'en']);

        $unrelated = ProductTranslation::factory()->create();

        $translations = $product->translations;

        $this->assertCount(2, $translations);
        $this->assertTrue($translations->contains($spanish));
        $this->assertTrue($translations->contains($english));
        $this->assertFalse($translations->contains($unrelated));
    }

    public function test_translation_belongs_to_product(): void
    {
        $product = Product::factory()->create();

        $translation = ProductTranslation::factory()
            ->for($product)
            ->create();

        $this->assertInstanceOf(Product::class, $translation->product);
        $this->assertTrue($translation->product->is($product));
    }
}
