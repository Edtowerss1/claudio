<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Models\Conversation as AiConversation;
use Laravel\Ai\Models\ConversationMessage;

/**
 * @property string $id
 * @property string|null $participant_type
 * @property int|string|null $participant_id
 * @property string $title
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Conversation extends AiConversation
{
    /**
     * The "booted" method of the model: a chat never outlives its messages.
     */
    protected static function booted(): void
    {
        static::deleting(function (Conversation $conversation) {
            DB::transaction(fn () => $conversation->messages()->delete());
        });
    }

    /**
     * Get the messages for the conversation.
     *
     * @return HasMany<ConversationMessage, $this>
     */
    public function messages(): HasMany
    {
        return parent::messages();
    }

    /**
     * Forget every message but the newest $count of them.
     *
     * Message ids are UUIDv7, so ordering by id is ordering by time.
     */
    public function keepLatest(int $count): void
    {
        $this->messages()->whereNotIn(
            'id',
            $this->messages()->orderByDesc('id')->limit($count)->select('id'),
        )->delete();
    }

    /**
     * Forget every message past the first $count of them.
     *
     * Used by "Try again": the first messages are kept and the last answer is dropped.
     */
    public function keepFirst(int $count): void
    {
        $this->messages()->whereNotIn(
            'id',
            $this->messages()->orderBy('id')->limit($count)->select('id'),
        )->delete();
    }
}
