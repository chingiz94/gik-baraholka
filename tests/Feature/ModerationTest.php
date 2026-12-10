<?php

namespace Tests\Feature;

use App\Actions\ChangeAdvertStatus;
use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_forbidden_transition_returns_422_and_leaves_status_unchanged(): void
    {
        $moderator = User::factory()->moderator()->create();
        $ad = Advert::factory()->published()->create();

        $this->actingAs($moderator)->post(route('adverts.status', $ad), [
            'expected_status' => AdvertStatus::Published->value, 'status' => AdvertStatus::Moderation->value,
        ])->assertUnprocessable()->assertSee('Этот переход статуса недоступен.');

        $this->assertSame(AdvertStatus::Published, $ad->refresh()->status);
        $this->assertDatabaseCount('advert_status_history', 0);
    }

    public function test_stale_status_from_another_moderator_is_rejected(): void
    {
        [$first, $second] = User::factory()->moderator()->count(2)->create()->all();
        $ad = Advert::factory()->create();
        $publish = [
            'expected_status' => AdvertStatus::Moderation->value, 'status' => AdvertStatus::Published->value,
        ];

        $this->actingAs($first)->post(route('adverts.status', $ad), $publish)->assertRedirectToRoute('adverts.show', $ad);
        $this->actingAs($second)->postJson(route('adverts.status', $ad), $publish)
            ->assertUnprocessable()->assertJsonPath('errors.status.0', ChangeAdvertStatus::STALE);
        $this->assertNotNull($ad->refresh()->published_at);
        $this->assertDatabaseCount('advert_status_history', 1);
        $this->assertDatabaseHas('advert_status_history', ['advert_id' => $ad->id, 'moderator_id' => $first->id]);
    }

    public function test_declining_a_published_ad_disables_active_and_scheduled_services(): void
    {
        $moderator = User::factory()->moderator()->create();
        $ad = Advert::factory()->published()->create();
        $active = $this->service($ad, $moderator, -1, 3);
        $future = $this->service($ad, $moderator, 3, 10);
        $expired = $this->service($ad, $moderator, -10, -3);
        $this->actingAs($moderator)->post(route('adverts.status', $ad), [
            'expected_status' => AdvertStatus::Published->value,
            'status' => AdvertStatus::Declined->value,
            'reason' => 'Продано',
        ])->assertRedirectToRoute('adverts.show', $ad);

        $this->assertSame(AdvertStatus::Declined, $ad->refresh()->status);
        foreach ([$active, $future] as $service) {
            $this->assertNotNull($service->refresh()->disabled_at);
            $this->assertSame($moderator->id, $service->disabled_by);
        }
        $this->assertNull($expired->refresh()->disabled_at);
        $this->assertDatabaseHas('advert_status_history', ['advert_id' => $ad->id, 'reason' => 'Продано']);
    }

    public function test_declining_from_moderation_requires_a_reason_of_at_least_ten_characters(): void
    {
        $moderator = User::factory()->moderator()->create();
        $ad = Advert::factory()->create();

        $this->actingAs($moderator)->postJson(route('adverts.status', $ad), [
            'expected_status' => AdvertStatus::Moderation->value,
            'status' => AdvertStatus::Declined->value,
            'reason' => 'Коротко',
        ])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertSame(AdvertStatus::Moderation, $ad->refresh()->status);
    }

    public function test_two_renewals_start_at_the_end_of_the_latest_service_of_the_same_type(): void
    {
        $moderator = User::factory()->moderator()->create();
        $ad = Advert::factory()->published()->create();
        $existing = $this->service($ad, $moderator, -1, 3);

        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($moderator)->post(route('adverts.services.enable', $ad), ['type' => ServiceType::Urgent->value])
                ->assertRedirectToRoute('adverts.show', $ad);
        }

        [, $next, $third] = $ad->services()->orderBy('starts_at')->get();
        $this->assertEquals($existing->ends_at, $next->starts_at);
        $this->assertEquals($next->ends_at, $third->starts_at);
        $this->assertEquals($next->starts_at->addDays(7), $next->ends_at);
        $this->assertSame('1000.00', $next->price);
        $this->assertSame(1, $ad->services()->active(now())->count());
    }

    public function test_manual_disable_cancels_renewals_of_the_same_type_and_keeps_other_types(): void
    {
        $moderator = User::factory()->moderator()->create();
        $ad = Advert::factory()->published()->create();
        $active = $this->service($ad, $moderator, -2, 2);
        $renewal = $this->service($ad, $moderator, 2, 9);
        $badge = $this->service($ad, $moderator, -1, 13, ServiceType::Badge);
        $this->actingAs($moderator)->post(route('adverts.services.disable', [$ad, $active]))
            ->assertRedirectToRoute('adverts.show', $ad);
        $this->assertNotNull($active->refresh()->disabled_at);
        $this->assertNotNull($renewal->refresh()->disabled_at);
        $this->assertNull($badge->refresh()->disabled_at);
    }

    public function test_zero_price_can_be_published_only_under_free_root(): void
    {
        $moderator = User::factory()->moderator()->create();
        $free = Category::factory()->create(['slug' => 'free']);
        $freeChild = Category::factory()->create(['parent_id' => $free->id]);
        $failed = Advert::factory()->create(['price' => '0.00']);
        $allowed = Advert::factory()->create(['price' => '0.00', 'category_id' => $freeChild->id]);
        $publish = [
            'expected_status' => AdvertStatus::Moderation->value, 'status' => AdvertStatus::Published->value,
        ];

        $this->actingAs($moderator)->get(route('adverts.show', $failed))->assertOk()->assertDontSee('>Опубликовать<', false);
        $this->postJson(route('adverts.status', $failed), $publish)
            ->assertUnprocessable()->assertJsonPath('errors.status.0', ChangeAdvertStatus::FREE_ONLY);
        $this->post(route('adverts.status', $allowed), $publish)->assertRedirectToRoute('adverts.show', $allowed);
        $this->assertSame(AdvertStatus::Moderation, $failed->refresh()->status);
        $this->assertSame(AdvertStatus::Published, $allowed->refresh()->status);
    }

    private function service(Advert $ad, User $moderator, int $start, int $end, ServiceType $type = ServiceType::Urgent)
    {
        return $ad->services()->create([
            'type' => $type, 'activated_by' => $moderator->id, 'price' => $type->tariff()['price'],
            'starts_at' => now()->addDays($start), 'ends_at' => now()->addDays($end),
        ]);
    }
}
