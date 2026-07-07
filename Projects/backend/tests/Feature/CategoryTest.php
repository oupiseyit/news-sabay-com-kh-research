<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_the_tree_ordered_with_nested_children(): void
    {
        $sport = Category::factory()->create(['name' => 'Sport', 'position' => 2]);
        $politics = Category::factory()->create(['name' => 'Politics', 'position' => 1]);
        $local = Category::factory()->create(['name' => 'Local', 'parent_id' => $politics->id, 'position' => 1]);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            // Ordered by position: Politics (1) before Sport (2).
            ->assertJsonPath('data.0.slug', $politics->slug)
            ->assertJsonPath('data.1.slug', $sport->slug)
            // One level of nesting under the parent.
            ->assertJsonPath('data.0.children.0.slug', $local->slug)
            ->assertJsonCount(2, 'data');
    }

    public function test_index_only_returns_top_level_parents_at_the_root(): void
    {
        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_show_returns_a_category_by_slug(): void
    {
        $category = Category::factory()->create();

        $this->getJson("/api/v1/categories/{$category->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $category->slug)
            ->assertJsonPath('data.name', $category->name);
    }

    public function test_show_returns_404_for_an_unknown_slug(): void
    {
        $this->getJson('/api/v1/categories/does-not-exist')->assertNotFound();
    }

    public function test_a_khmer_name_produces_a_readable_khmer_slug(): void
    {
        $category = Category::factory()->create(['name' => 'នយោបាយ ក្នុងស្រុក']);

        // Khmer preserved, space became a hyphen, no transliteration/garbage.
        $this->assertSame('នយោបាយ-ក្នុងស្រុក', $category->slug);
    }

    public function test_slugs_are_made_unique(): void
    {
        $a = Category::factory()->create(['name' => 'Breaking News']);
        $b = Category::factory()->create(['name' => 'Breaking News']);

        $this->assertSame('breaking-news', $a->slug);
        $this->assertSame('breaking-news-2', $b->slug);
    }

    public function test_soft_deleted_categories_are_hidden(): void
    {
        $category = Category::factory()->create();
        $category->delete();

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/categories/{$category->slug}")->assertNotFound();
    }
}
