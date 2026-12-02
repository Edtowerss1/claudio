<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function conversationWithMessages(int $count): Conversation
{
    $conversation = User::factory()->create()->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'A chat',
    ]);

    foreach (range(1, $count) as $i) {
        $conversation->messages()->create([
            'id' => (string) Str::uuid7(),
            'agent' => 'assistant',
            'role' => $i % 2 ? 'user' : 'assistant',
            'content' => "Message {$i}",
            'attachments' => '[]',
            'steps' => '[]',
            'usage' => '[]',
            'meta' => '[]',
            'status' => 'completed',
        ]);
    }

    return $conversation;
}

test('keepMessages keeps the first messages by default', function () {
    $conversation = conversationWithMessages(6);

    $conversation->keepMessages(2);

    $remaining = $conversation->messages()->orderBy('id')->pluck('content')->all();

    expect($remaining)->toBe(['Message 1', 'Message 2']);
});

test('keepMessages can keep the newest messages instead', function () {
    $conversation = conversationWithMessages(6);

    $conversation->keepMessages(2, newest: true);

    $remaining = $conversation->messages()->orderBy('id')->pluck('content')->all();

    expect($remaining)->toBe(['Message 5', 'Message 6']);
});

test('keepMessages leaves a short conversation untouched', function () {
    $conversation = conversationWithMessages(3);

    $conversation->keepMessages(10);

    expect($conversation->messages()->count())->toBe(3);
});

test('deleting a conversation also deletes its messages', function () {
    $conversation = conversationWithMessages(4);

    $conversation->delete();

    expect(Conversation::find($conversation->id))->toBeNull()
        ->and(DB::table('agent_conversation_messages')
            ->where('conversation_id', $conversation->id)->count())->toBe(0);
});
