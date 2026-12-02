<?php

namespace App\Actions\Chat;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Resolve the conversation a message belongs to, creating it on the first message.
 */
class StartConversation
{
    /**
     * Find the user's conversation, or start a new one titled after the first message.
     */
    public function handle(User $user, string $id, ?string $firstMessage = null): Conversation
    {
        $conversation = Conversation::find($id);

        // A stranger's conversation is off limits; one of ours is reused as is.
        abort_if($conversation !== null && ! $conversation->participant->is($user), 403);

        return $conversation ?? $user->conversations()->create([
            'id' => $id,
            'title' => Str::limit($firstMessage ?? 'New Conversation', 40),
        ]);
    }
}
