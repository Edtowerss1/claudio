<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Laravel\Ai\Models\Conversation as AiConversation;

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
    //
}
