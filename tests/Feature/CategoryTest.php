<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_with_adverts_or_children_cannot_be_deleted(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);
        Advert::factory()->count(2)->create(['category_id' => $child->id, 'status' => AdvertStatus::Declined]);
        $empty = Category::factory()->create();

        $this->actingAs(User::factory()->moderator()->create());
        $this->deleteJson(route('categories.destroy', $root))->assertUnprocessable()
            ->assertJsonPath('errors.category.0', 'Нельзя удалить: подкатегорий — 1.');
        $this->deleteJson(route('categories.destroy', $child))->assertUnprocessable()
            ->assertJsonPath('errors.category.0', 'Нельзя удалить: привязанных объявлений — 2.');
        $this->delete(route('categories.destroy', $empty))->assertRedirectToRoute('categories.index');

        $this->assertDatabaseHas('categories', ['id' => $root->id]);
        $this->assertDatabaseHas('categories', ['id' => $child->id]);
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }

    public function test_same_name_allowed_in_different_branches_slug_stays_after_rename_and_no_third_level(): void
    {
        [$first, $second] = Category::factory()->count(2)->create()->all();
        $this->actingAs(User::factory()->moderator()->create());

        foreach ([$first, $second] as $parent) {
            $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $parent->id])
                ->assertRedirectToRoute('categories.index');
        }
        [$a, $b] = Category::query()->where('name', 'Аксессуары')->orderBy('id')->get();
        $this->assertSame($a->slug.'-2', $b->slug);
        $this->patch(route('categories.update', $b), ['name' => 'Детали', 'parent_id' => $second->id])
            ->assertRedirectToRoute('categories.index');
        $this->assertSame($a->slug.'-2', $b->refresh()->slug);
        $this->postJson(route('categories.store'), ['name' => 'Подкатегория', 'parent_id' => $a->id])->assertUnprocessable();
        $this->postJson(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $first->id])->assertUnprocessable();
    }

    public function test_foreign_key_restricts_deletion_directly_in_mysql(): void
    {
        $category = Category::factory()->create();
        Advert::factory()->create(['category_id' => $category->id]);

        $this->expectException(QueryException::class);
        DB::table('categories')->where('id', $category->id)->delete();
    }
}
