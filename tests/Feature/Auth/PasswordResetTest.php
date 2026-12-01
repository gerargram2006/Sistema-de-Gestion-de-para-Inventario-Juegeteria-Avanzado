<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->rol(User::ROL_ADMINISTRADOR)->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_non_admin_user_cannot_request_password_reset_link(): void
    {
        Notification::fake();

        $vendedor = User::factory()->rol(User::ROL_VENDEDOR)->create();

        $response = $this->post('/forgot-password', ['email' => $vendedor->email]);

        $response->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->rol(User::ROL_ADMINISTRADOR)->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/' . $notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->rol(User::ROL_ADMINISTRADOR)->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NuevaClave2026',
                'password_confirmation' => 'NuevaClave2026',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $this->assertTrue(Hash::check('NuevaClave2026', $user->refresh()->password));

            return true;
        });
    }

    public function test_reset_password_generates_link_without_markdown_error_and_logs_url(): void
    {
        config(['mail.default' => 'log']);
        $user = User::factory()->rol(User::ROL_ADMINISTRADOR)->create(['estado' => User::ESTADO_ACTIVO]);

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);

        $logPath = storage_path('logs/laravel.log');
        $this->assertFileExists($logPath);
        $tail = substr((string) file_get_contents($logPath), -8192);
        $this->assertStringContainsString('/reset-password/', $tail);
        $this->assertStringContainsString(urlencode($user->email), $tail);

        preg_match_all('#/reset-password/([A-Za-z0-9]+)\?email=' . preg_quote(urlencode($user->email), '#') . '#', $tail, $matches);
        $token = end($matches[1]) ?: null;
        $this->assertNotEmpty($token);

        $resetResponse = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'ClaveSegura2026',
            'password_confirmation' => 'ClaveSegura2026',
        ]);

        $resetResponse->assertSessionHasNoErrors()->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('ClaveSegura2026', $user->refresh()->password));
    }
}
