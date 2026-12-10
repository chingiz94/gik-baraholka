<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('identifiers')]
    public function test_moderator_can_sign_in_with_normalized_identifiers(string $login): void
    {
        $user = User::factory()->moderator()->create([
            'phone' => '77011234567', 'email' => 'moderator@geek.test',
        ]);

        $this->post(route('login.store'), ['login' => $login, 'password' => 'Geek#2026'])
            ->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);
    }

    public static function identifiers(): array
    {
        return [
            ['+7 (701) 123-45-67'],
            ['8 701 123 45 67'],
            ['87011234567'],
            ['7011234567'],
            [' MODERATOR@GEEK.TEST '],
        ];
    }

    public function test_regular_user_wrong_password_and_unknown_user_share_an_error(): void
    {
        $member = User::factory()->create();
        $moderator = User::factory()->moderator()->create();

        foreach ([[$member->email, 'Geek#2026'], [$moderator->email, 'wrong'], ['absent@geek.test', 'Geek#2026']] as [$login, $password]) {
            $this->postJson(route('login.store'), compact('login', 'password'))
                ->assertUnprocessable()->assertJsonPath('errors.login.0', LoginRequest::INVALID);
            $this->assertGuest();
        }
    }

    public function test_four_failures_block_the_same_normalized_login_and_ip_for_five_minutes(): void
    {
        $user = User::factory()->moderator()->create(['phone' => '77011234567']);
        $this->freezeSecond();
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson(route('login.store'), ['login' => '8 (701) 123-45-67', 'password' => 'wrong'])
                ->assertUnprocessable()->assertJsonPath('errors.login.0', LoginRequest::INVALID);
        }
        $login = ['login' => '7011234567', 'password' => 'Geek#2026'];
        $this->postJson(route('login.store'), $login)->assertUnprocessable()
            ->assertJsonPath('errors.login.0', 'Слишком много попыток. Повторите через 5 мин 00 с.');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->post(route('login.store'), $login)->assertRedirectToRoute('home');
        $this->post(route('logout'))->assertRedirectToRoute('login');

        $this->travel(4)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->postJson(route('login.store'), $login)
            ->assertJsonPath('errors.login.0', 'Слишком много попыток. Повторите через 1 мин 00 с.');
        $this->travel(61)->seconds();
        $this->post(route('login.store'), $login)->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_is_redirected_and_moderator_losing_role_is_signed_out(): void
    {
        $this->get(route('adverts.index'))->assertRedirectToRoute('login');
        $user = User::factory()->moderator()->create();

        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'Geek#2026'])
            ->assertRedirectToRoute('home');
        $this->get(route('logout'))->assertMethodNotAllowed();
        $user->update(['role' => Role::User]);

        // Force a fresh session user lookup, as a real second HTTP request would.
        app('auth')->forgetGuards();
        $this->get(route('adverts.index'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }
}
