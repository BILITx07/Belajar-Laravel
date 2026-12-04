<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');
        $response->assertStatus(200);
    }

    public function test_forgot_password_response_does_not_disclose_unknown_email_addresses(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'tidakada@example.com',
        ]);

        $response->assertSessionHas('reset_code_requested', true)
            ->assertSessionHas('status');
        $this->get('/forgot-password')->assertSee('Kode 6 Digit dari Email');
        Notification::assertNothingSent();
    }

    public function test_forgot_password_sends_a_hashed_verification_code_to_existing_user(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'testuser@example.com',
        ]);

        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'testuser@example.com',
        ]);

        $response->assertRedirect('/forgot-password')
            ->assertSessionHas('reset_code_requested', true);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'testuser@example.com',
        ]);
        Notification::assertSentTo($user, PasswordResetCodeNotification::class);
        $notification = Notification::sent($user, PasswordResetCodeNotification::class)->first();
        $storedCode = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $notification->code);
        $this->assertTrue(Hash::check($notification->code, $storedCode));
    }

    public function test_verification_code_resets_password_and_is_used_once(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create(['email' => 'testuser@example.com']);

        $this->post('/forgot-password', ['email' => $user->email]);
        $notification = Notification::sent($user, PasswordResetCodeNotification::class)->first();

        $response = $this->post('/reset-password-code', [
            'email' => $user->email,
            'code' => $notification->code,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_invalid_password_reset_code_is_rejected(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create(['email' => 'testuser@example.com']);

        $this->post('/forgot-password', ['email' => $user->email]);
        $notification = Notification::sent($user, PasswordResetCodeNotification::class)->first();
        $invalidCode = $notification->code === '000000' ? '000001' : '000000';
        $response = $this->post('/reset-password-code', [
            'email' => $user->email,
            'code' => $invalidCode,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertFalse(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_expired_password_reset_code_is_rejected(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create(['email' => 'testuser@example.com']);

        $this->post('/forgot-password', ['email' => $user->email]);
        $notification = Notification::sent($user, PasswordResetCodeNotification::class)->first();
        DB::table('password_reset_tokens')->where('email', $user->email)->update([
            'created_at' => now()->subMinutes(11),
        ]);

        $this->post('/reset-password-code', [
            'email' => $user->email,
            'code' => $notification->code,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasErrors('code');

        $this->assertFalse(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_real_email_delivery_requires_smtp_instead_of_log_mailer(): void
    {
        config(['mail.default' => 'log']);
        $user = User::factory()->create(['email' => 'testuser@example.com']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_password_can_be_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'testuser@example.com',
            'password' => Hash::make('oldpassword123'),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'testuser@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }
}
