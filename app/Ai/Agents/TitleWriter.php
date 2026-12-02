<?php

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\UseCheapestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

#[UseCheapestModel]
class TitleWriter implements Agent
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return 'write a 4 or 6 word title for a chat that starts with this message. '
            .'Reply with the title only: no quotes, no punctuation, no explanation, no emojis, no full stops.';
    }
}
