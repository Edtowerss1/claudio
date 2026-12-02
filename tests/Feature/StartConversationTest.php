<?php

use App\Actions\Chat\StartConversation;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('a first message starts a conversation titled after it', function () {
    $user = User::factory()->create();
    $id = (string) Str::uuid7();

    $conversation = (new StartConversation)->handle($user, $id, 'Plan a trip to Arusha');

    expect($conversation->id)->toBe($id)
        ->and($conversation->title)->toBe('Plan a trip to Arusha')
        ->and($conversation->participant->is($user))->toBeTrue()
        ->and(Conversation::find($id))->not->toBeNull();
});

test('a known conversation is reused instead of created again', function () {
    $user = User::factory()->create();
    $existing = $user->conversations()->create(['id' => (string) Str::uuid7(), 'title' => 'Old chat']);

    $conversation = (new StartConversation)->handle($user, $existing->id, 'Another message');

    expect($conversation->id)->toBe($existing->id)
        ->and($conversation->title)->toBe('Old chat')
        ->and($user->conversations()->count())->toBe(1);
});

test('a conversation without a first message gets a default title', function () {
    $user = User::factory()->create();

    $conversation = (new StartConversation)->handle($user, (string) Str::uuid7());

    expect($conversation->title)->toBe('New Conversation');
});

test('a long first message is cut to the one title length every path uses', function () {
    $user = User::factory()->create();

    $conversation = (new StartConversation)->handle($user, (string) Str::uuid7(), str_repeat('a', 300));

    expect($conversation->title)->toHaveLength(Conversation::TITLE_MAX_LENGTH);
});

test('somebody else\'s conversation is off limits', function () {
    $stranger = User::factory()->create();
    $theirs = $stranger->conversations()->create(['id' => (string) Str::uuid7(), 'title' => 'Theirs']);

    (new StartConversation)->handle(User::factory()->create(), $theirs->id, 'Hello?');
})->throws(HttpException::class);
