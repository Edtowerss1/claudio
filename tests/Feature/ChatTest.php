<?php

use App\Ai\Agents\Assistant;
use App\Ai\Agents\TitleWriter;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(fn () => TitleWriter::fake(['Meeting Edwin']));

/**
 * A single first message for a brand new conversation.
 */
function firstMessage(string $text = 'Hello!'): array
{
    return [
        'id' => (string) Str::uuid7(),
        'messages' => [
            [
                'id' => 'msg_1',
                'role' => 'user',
                'parts' => [['type' => 'text', 'text' => $text]],
            ],
        ],
    ];
}

test('guest user goes to login page', function () {
    $this->get('/chat')->assertRedirect('/login');
});

test('the chat page renders', function () {
    $this->actingAs(User::factory()->create())
        ->get('/chat')
        ->assertInertia(
            fn ($page) => $page
                ->component('chat')
        );
});

test('an answer streams back', function () {
    Assistant::fake(['Hello! How can I help you today?']);

    $response = $this->actingAs(User::factory()->create())
        ->post('/chat/stream', firstMessage());

    // the answer arrives in pieces: one "text-delta" event per word
    $response->assertOk();
    expect($response->streamedContent())
        ->toContain('"type":"text-delta"')
        ->toContain('"delta":"Hello!"')
        ->toContain('"delta":" How"')
        ->toContain('"delta":" can"');

    Assistant::assertPrompted('Hello!');
});
