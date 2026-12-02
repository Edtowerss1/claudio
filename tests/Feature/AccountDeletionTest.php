<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Create a user with one conversation holding the given number of messages.
 *
 * @return array{0: User, 1: Conversation}
 */
function userWithChat(int $messages = 2): array
{
    $user = User::factory()->create();

    $conversation = $user->conversations()->create([
        'id' => (string) Str::uuid7(),
        'title' => 'A chat',
    ]);

    foreach (range(1, $messages) as $i) {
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

    return [$user, $conversation];
}

test('deleting your account deletes your chats and their messages', function () {
    [$user, $conversation] = userWithChat();

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

    expect(Conversation::find($conversation->id))->toBeNull()
        ->and(DB::table('agent_conversation_messages')->where('conversation_id', $conversation->id)->count())->toBe(0)
        ->and(User::find($user->id))->toBeNull();
});

test('deleting your account leaves other people\'s chats alone', function () {
    [$user] = userWithChat();
    [, $theirs] = userWithChat();

    $user->delete();

    expect(Conversation::find($theirs->id))->not->toBeNull()
        ->and($theirs->messages()->count())->toBe(2);
});
