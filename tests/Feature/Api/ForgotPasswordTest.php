<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('forgot password tanpa token tetap bisa mengirim link ke email yang diminta', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson('/api/forgot-password', ['email' => $user->email])
        ->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('forgot password dengan token menolak email milik akun lain', function () {
    Notification::fake();

    $user = User::factory()->create();
    $other = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/forgot-password', ['email' => $other->email])
        ->assertForbidden();

    Notification::assertNotSentTo($other, ResetPassword::class);
    Notification::assertNotSentTo($user, ResetPassword::class);
});

test('forgot password dengan token selalu memakai email pemilik token', function () {
    Notification::fake();

    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/forgot-password', ['email' => $user->email])
        ->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});
