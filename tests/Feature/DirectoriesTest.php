<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DirectoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_id_requires_a_numeric_string_and_phone_email_match_exactly(): void
    {
        $member = User::factory()->create([
            'id' => 5, 'name' => 'Контрольный Пятый', 'phone' => '77011234567', 'email' => 'five@geek.test',
        ]);
        $this->actingAs(User::factory()->moderator()->create());
        $this->get(route('users.index', ['q' => '5abc']))->assertOk()->assertDontSee($member->name);

        foreach (['5', '8 (701) 123-45-67', ' FIVE@GEEK.TEST '] as $query) {
            $this->get(route('users.index', ['q' => $query]))->assertOk()->assertSee($member->name);
        }
    }

    public function test_text_search_matches_percent_and_underscore_literally_and_all_words_across_fields(): void
    {
        $author = User::factory()->create(['name' => 'Кирилл Алексеев']);
        $root = Category::factory()->create(['name' => 'Корневая LEGO']);
        $child = Category::factory()->create(['parent_id' => $root->id]);
        $common = ['user_id' => $author->id, 'category_id' => $child->id];
        $wanted = Advert::factory()->create($common + ['title' => 'Скидка 100% на набор_LEGO', 'body' => 'Инструкция прилагается']);
        $decoy = Advert::factory()->create($common + ['title' => 'Скидка 1000 на наборXLEGO', 'body' => 'Инструкция прилагается']);
        $this->actingAs(User::factory()->moderator()->create());

        foreach (['100%', '_lego', '100% Корневая инструкЦИЯ Кирилл'] as $query) {
            $this->get(route('adverts.index', ['q' => $query]))->assertOk()->assertSee($wanted->title)->assertDontSee($decoy->title);
        }
        $this->get(route('adverts.index', ['q' => '100% отсутствует']))->assertOk()->assertDontSee($wanted->title);
    }

    public function test_query_budget_for_full_adverts_page_with_real_session_and_filters(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);
        $moderator = User::factory()->moderator()->create();
        $author = User::factory()->create();
        Advert::factory()->count(22)->published()->create(['user_id' => $author->id, 'category_id' => $child->id]);

        $this->post(route('login.store'), ['login' => $moderator->email, 'password' => 'Geek#2026'])->assertRedirectToRoute('home');
        app('auth')->forgetGuards();
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->get(route('adverts.index', ['category' => $root->id, 'status' => [AdvertStatus::Published->value]]))
                ->assertOk()->assertViewHas('adverts', fn ($page) => $page->count() === 20 && $page->total() === 22);
            $queries = count(DB::getQueryLog());
            $this->assertLessThanOrEqual(8, $queries, "Страница выполнила {$queries} SQL-запросов.");
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_invalid_filters_return_validation_errors_and_html_redirect(): void
    {
        $this->actingAs(User::factory()->moderator()->create());
        $url = route('adverts.index', ['status' => 'foo', 'price_from' => 'abc']);
        $this->getJson($url)->assertUnprocessable()->assertJsonValidationErrors(['status', 'price_from']);
        $this->get($url)->assertRedirectToRoute('adverts.index');
    }

    public function test_dashboard_ranks_published_ads_by_full_days_with_publication_tie_break(): void
    {
        $now = now()->startOfDay();
        $this->travelTo($now);
        $author = User::factory()->create();
        $category = Category::factory()->create();
        $common = ['user_id' => $author->id, 'category_id' => $category->id];
        $fast = Advert::factory()->published()->create($common + ['views' => 300, 'published_at' => $now->copy()->subHours(4)]);
        $firstTie = Advert::factory()->published()->create($common + ['views' => 200, 'published_at' => $now->copy()->subHours(47)]);
        $olderTie = Advert::factory()->published()->create($common + ['views' => 1000, 'published_at' => $now->copy()->subDays(5)]);
        Advert::factory()->create($common + ['views' => 99999]);

        $this->actingAs(User::factory()->moderator()->create())->get(route('home'))->assertOk()->assertViewHas(
            'top', fn ($top) => $top->pluck('id')->all() === [$fast->id, $firstTie->id, $olderTie->id],
        );
    }
}
