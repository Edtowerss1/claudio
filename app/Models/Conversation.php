<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
     * The longest title a chat can have, whatever puts it there: the first
     * message, the AI title writer, or the user renaming the chat.
     */
    public const TITLE_MAX_LENGTH = 100;

    /**
     * Make a title fit in TITLE_MAX_LENGTH characters.
     */
    public static function fitTitle(string $title): string
    {
        return Str::limit($title, self::TITLE_MAX_LENGTH, '');
    }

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
     * Forget every message but $count of them, counted from the oldest.
     *
     * Message ids are UUIDv7, so ordering by id is ordering by time. Keeping the
     * first ones drops the last answer, which is what "Try again" needs; pass
     * the newest ones instead to trim older history.
     */
    public function keepMessages(int $count, bool $newest = false): void
    {
        $this->messages()->whereNotIn(
            'id',
            $this->messages()->orderBy('id', $newest ? 'desc' : 'asc')->limit($count)->select('id'),
        )->delete();
    }
}
