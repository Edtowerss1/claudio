<?php

namespace App\Http\Controllers;

use App\Actions\Chat\StartConversation;
use App\Ai\Agents\Assistant;
use App\Ai\Agents\TitleWriter;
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
        // The model deletes the messages too, so nothing is left orphaned.
        $request->user()->conversations()->findOrFail($conversation)->delete();

        return to_route('chat.index');
    }

    /**
     * Stream the assistant's answer for the next message in a conversation.
     */
    public function stream(Request $request, StartConversation $startConversation): StreamableAgentResponse
    {
        $request->validate([
            'id' => ['required', 'uuid'],
            'smart' => ['sometimes', 'boolean'],
        ]);

        $chat = Vercel::chat($request);
        $user = $request->user();
        $content = $chat->message()?->content;

        $conversation = $startConversation->handle($user, $request->id, $content);

        // Try again: forget the last answer so it can be regenerated.
        if ($request->input('trigger') === 'regenerate-message') {
            $conversation->keepMessages(count($request->input('messages', [])) - 1);
        }

        // Only the first answer of a new chat gets a generated title.
        $needsTitle = $conversation->wasRecentlyCreated;

        return $this->agentFor($request)
            ->continue($conversation->id, as: $user)
            ->stream($chat)
            ->then(function () use ($needsTitle, $conversation, $content) {
                // If naming the chat fails, keep the title it already has.
                if ($needsTitle && $content) {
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
        return new Assistant(isSmartest: $request->boolean('smart'));
    }
}
