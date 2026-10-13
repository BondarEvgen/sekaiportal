<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTranslation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_cannot_be_attached_to_same_category_twice(): void
    {
        $product = Product::factory()->create();
        $product1 = Product::factory()->create();

        $category = Category::factory()->create();

        $product->categories()->attach($category);

        $this->expectException(UniqueConstraintViolationException::class);

        $product->categories()->attach($category);
    }

    public function test_deleting_product_removes_its_category_links_but_keeps_categories(): void
    {
        $product = Product::factory()->create();
        $otherProduct = Product::factory()->create();

        $categories = Category::factory()->count(2)->create();

        $product->categories()->attach($categories->modelKeys());

        $sharedCategory = $categories->first();
        $otherProduct->categories()->attach($sharedCategory);

        $product->delete();

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);

        $this->assertDatabaseMissing('category_product', [
            'product_id' => $product->id,
        ]);

        foreach ($categories as $category) {
            $this->assertDatabaseHas('categories', [
                'id' => $category->id,
            ]);
        }

        $this->assertDatabaseHas('products', [
            'id' => $otherProduct->id,
        ]);

        $this->assertDatabaseHas('category_product', [
            'category_id' => $sharedCategory->id,
            'product_id' => $otherProduct->id,
        ]);
    }

    public function test_deleting_category_removes_its_product_links_but_keeps_products(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        $products = Product::factory()->count(2)->create();

        $category->products()->attach($products->modelKeys());

        $sharedProduct = $products->first();
        $otherCategory->products()->attach($sharedProduct);

        $category->delete();

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);

        $this->assertDatabaseMissing('category_product', [
            'category_id' => $category->id,
        ]);

        foreach ($products as $product) {
            $this->assertDatabaseHas('products', [
                'id' => $product->id,
            ]);
        }

        $this->assertDatabaseHas('categories', [
            'id' => $otherCategory->id,
        ]);

        $this->assertDatabaseHas('category_product', [
            'category_id' => $otherCategory->id,
            'product_id' => $sharedProduct->id,
        ]);
    }

    public function test_product_cannot_have_two_translations_for_the_same_locale(): void
    {
        $product = Product::factory()->create();

        ProductTranslation::factory()
            ->for($product)
            ->create([
                'locale' => 'es',
                'slug' => 'primer-producto',
            ]);

        $this->expectException(UniqueConstraintViolationException::class);

        ProductTranslation::factory()
            ->for($product)
            ->create([
                'locale' => 'es',
                'slug' => 'otro-producto',
            ]);
    }

    public function test_slug_must_be_unique_for_each_locale(): void
    {
        $firstProduct = Product::factory()->create();
        $secondProduct = Product::factory()->create();

        ProductTranslation::factory()
            ->for($firstProduct)
            ->create([
                'locale' => 'es',
                'slug' => 'figura-naruto',
            ]);

        $this->expectException(UniqueConstraintViolationException::class);

        ProductTranslation::factory()
            ->for($secondProduct)
            ->create([
                'locale' => 'es',
                'slug' => 'figura-naruto',
            ]);
    }

    public function test_same_slug_for_different_locales(): void
    {
        $product = Product::factory()->create();

        $spanish = ProductTranslation::factory()
            ->for($product)
            ->create([
                'locale' => 'es',
                'slug' => 'naruto',
            ]);

        $english = ProductTranslation::factory()
            ->for($product)
            ->create([
                'locale' => 'en',
                'slug' => 'naruto',
            ]);

        $this->assertDatabaseHas('product_translations', [
            'id' => $spanish->id,
            'product_id' => $product->id,
            'locale' => 'es',
            'slug' => 'naruto',
        ]);

        $this->assertDatabaseHas('product_translations', [
            'id' => $english->id,
            'product_id' => $product->id,
            'locale' => 'en',
            'slug' => 'naruto',
        ]);
    }

    public function test_deleting_product_deletes_its_translations(): void
    {
        $product = Product::factory()->create();

        $spanish = ProductTranslation::factory()
            ->for($product)
            ->create(['locale' => 'es']);

        $english = ProductTranslation::factory()
            ->for($product)
            ->create(['locale' => 'en']);

        $unrelated = ProductTranslation::factory()->create();

        $product->delete();

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);

        $this->assertDatabaseMissing('product_translations', [
            'id' => $spanish->id,
        ]);

        $this->assertDatabaseMissing('product_translations', [
            'id' => $english->id,
        ]);

        $this->assertDatabaseHas('product_translations', [
            'id' => $unrelated->id,
        ]);
    }

    public function test_deleting_translation_keeps_product_and_other_translations(): void
    {
        $product = Product::factory()->create();

        $spanish = ProductTranslation::factory()
            ->for($product)
            ->create(['locale' => 'es']);

        $english = ProductTranslation::factory()
            ->for($product)
            ->create(['locale' => 'en']);

        $spanish->delete();

        $this->assertDatabaseMissing('product_translations', [
            'id' => $spanish->id,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
        ]);

        $this->assertDatabaseHas('product_translations', [
            'id' => $english->id,
        ]);
    }
}
