<?php

namespace App\Jobs;

use App\Ai\Agents\TitleWriter;
use App\Models\Conversation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateConversationTitle implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $conversationId,
        public string $message,
        public string $draftTitle,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $title = Conversation::fitTitle(
            trim((string) (new TitleWriter)->prompt($this->message)->text),
        );

        // An empty answer is worse than the provisional title, so leave it alone.
        if ($title === '') {
            return;
        }

        // Only replace the draft: if the user already renamed the chat, respect it.
        Conversation::query()
            ->whereKey($this->conversationId)
            ->where('title', $this->draftTitle)
            ->update(['title' => $title]);
    }
}
