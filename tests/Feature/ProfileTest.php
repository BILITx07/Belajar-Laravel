<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailChangeCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_profile(): void
    {
        $response = $this->get('/profile');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Bili User',
            'email' => 'bili@example.com',
        ]);

        $response = $this->actingAs($user)->get('/profile');
        $response->assertStatus(200);
        $response->assertSee('Bili User');
        $response->assertSee('bili@example.com');
    }

    public function test_user_can_update_profile_name(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
        ]);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => 'Nama Baru',
        ]);

        $response->assertSessionHas('success_profile');
        $this->assertEquals('Nama Baru', $user->fresh()->name);
    }

    public function test_user_must_verify_new_email_before_it_replaces_current_email(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'old@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $newEmail = 'new@example.com';

        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.email.send-code'), [
                'email' => $newEmail,
                'email_change_current_password' => 'password123',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('pending_email_change.email', $newEmail);

        $this->assertSame('old@example.com', $user->fresh()->email);
        Notification::assertSentOnDemand(
            EmailChangeCodeNotification::class,
            fn ($notification, $channels, $notifiable) =>
                $notifiable->routes['mail'] === $newEmail
        );

        $notification = Notification::sent(
            new AnonymousNotifiable(),
            EmailChangeCodeNotification::class
        )->first();

        $this->post(route('profile.email.verify-code'), [
            'email_change_code' => $notification->code,
        ])->assertRedirect('/profile')->assertSessionHas('success_profile');

        $this->assertSame($newEmail, $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull(session('pending_email_change'));
    }

    public function test_email_change_requires_the_current_password(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)
            ->post(route('profile.email.send-code'), [
                'email' => 'new@example.com',
                'email_change_current_password' => 'incorrect-password',
            ])
            ->assertSessionHasErrors('email_change_current_password');

        $this->assertSame('old@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_invalid_email_change_code_does_not_update_the_account_email(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'old@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->post(route('profile.email.send-code'), [
                'email' => 'new@example.com',
                'email_change_current_password' => 'password123',
            ]);

        $notification = Notification::sent(
            new AnonymousNotifiable(),
            EmailChangeCodeNotification::class
        )->first();
        $invalidCode = $notification->code === '000000' ? '000001' : '000000';

        $this->from('/profile')
            ->post(route('profile.email.verify-code'), [
                'email_change_code' => $invalidCode,
            ])
            ->assertSessionHasErrors('email_change_code');

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_user_can_update_password_with_correct_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password123',
            'password' => 'newpassword456',
            'password_confirmation' => 'newpassword456',
        ]);

        $response->assertSessionHas('success_password');
        $this->assertTrue(Hash::check('newpassword456', $user->fresh()->password));
    }

    public function test_user_cannot_update_password_with_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'salah123',
            'password' => 'newpassword456',
            'password_confirmation' => 'newpassword456',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }
}
