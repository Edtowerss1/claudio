<?php

namespace App\Http\Controllers;

use App\Ai\Agents\Assistant;
use App\Ai\Agents\SmartAssistant;
use App\Ai\Agents\TitleWriter;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Vercel\Vercel;

class ChatController extends Controller
{
    /**
     * Start a new, unsaved conversation.
     */
    public function index(): Response
    {
        return Inertia::render('chat', [
            'id' => (string) Str::uuid7(),
            'messages' => [],
        ]);
    }

    /**
     * Open one of the user's saved conversations.
     */
    public function show(Request $request, string $conversation): Response
    {
        // Only allow the user to view their own conversations (else it is a 404).
        $conversation = $request->user()->conversations()->findOrFail($conversation);

        return Inertia::render('chat', [
            'id' => $conversation->id,
            'messages' => Vercel::toUiMessages(
                $conversation->messages()->orderBy('id')->get()
            ),
        ]);
    }

    /**
     * Rename one of the user's conversations.
     */
    public function update(Request $request, string $conversation): RedirectResponse
    {
        $request->user()->conversations()->findOrFail($conversation)->update(
            $request->validate(['title' => ['required', 'string', 'max:100']])
        );

        return back();
    }

    /**
     * Delete one of the user's conversations and all of its messages.
     */
    public function destroy(Request $request, string $conversation): RedirectResponse
    {
        $conversation = $request->user()->conversations()->findOrFail($conversation);
        $conversation->messages()->delete();
        $conversation->delete();

        return to_route('chat.index');
    }

    /**
     * Stream the assistant's answer for the next message in a conversation.
     */
    public function stream(Request $request): StreamableAgentResponse
    {
        $request->validate([
            'id' => ['required', 'uuid'],
            'smart' => ['sometimes', 'boolean'],
        ]);

        $chat = Vercel::chat($request);
        $user = $request->user();
        $content = $chat->message()?->content;

        /** @var Conversation|null $conversation */
        $conversation = Conversation::find($request->id);

        // Ensure the conversation belongs to the authenticated user.
        abort_if($conversation && ! $conversation->participant->is($user), 403);

        $isNewConversation = $conversation === null;

        if ($isNewConversation) {
            /** @var Conversation $conversation */
            $conversation = $user->conversations()->create([
                'id' => $request->id,
                'title' => Str::limit($content ?? 'New Conversation', 40),
            ]);
        }

        return $this->agentFor($request)
            ->continue($conversation->id, as: $user)
            ->stream($chat)
            ->then(function () use ($isNewConversation, $conversation, $content) {
                // First answer done: name the chat. If that fails, keep the old title.
                if ($isNewConversation && $content) {
                    rescue(fn () => $conversation->update([
                        'title' => Str::limit((new TitleWriter)->prompt($content)->text, 60),
                    ]));
                }
            })
            ->usingVercelDataProtocol($chat->messageId());
    }

    /**
     * Pick the assistant mode the user asked for: Fast (default) or Smart.
     */
    protected function agentFor(Request $request): Assistant
    {
        return $request->boolean('smart') ? new SmartAssistant : new Assistant;
    }
}
