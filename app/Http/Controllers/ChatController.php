<?php

namespace App\Http\Controllers;

use App\Actions\Chat\StartConversation;
use App\Ai\Agents\Assistant;
use App\Jobs\GenerateConversationTitle;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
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
            $request->validate(['title' => ['required', 'string', 'max:'.Conversation::TITLE_MAX_LENGTH]])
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
        $validator = validator($request->all(), [
            'id' => ['required', 'uuid'],
            'smart' => ['sometimes', 'boolean'],
            'messages' => ['required', 'array', 'min:1'],
            'messages.*' => ['required', 'array'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.parts' => ['required', 'array'],
            'messages.*.parts.*' => ['required', 'array'],
            'messages.*.parts.*.type' => ['required', 'string'],
        ]);
        $validator->after(fn (Validator $validator) => $this->validateAttachments($validator, $request));
        $validator->validate();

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
                // Naming the chat is best-effort: the answer is already on its way,
                // so a queue outage must not turn a good response into an error.
                if ($needsTitle && $content) {
                    rescue(fn () => GenerateConversationTitle::dispatch(
                        $conversation->id,
                        $content,
                        $conversation->title,
                    ));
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

    /**
     * The browser checks are for a friendly UX; enforce the same limits at the
     * endpoint because requests can bypass the composer.
     */
    private function validateAttachments(Validator $validator, Request $request): void
    {
        $maxFiles = 5;
        $maxFileBytes = 5 * 1024 * 1024;
        $acceptedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
        $messages = $request->input('messages', []);

        if (! is_array($messages)) {
            return;
        }

        foreach ($messages as $messageIndex => $message) {
            if (! is_array($message) || ! is_array($message['parts'] ?? null)) {
                continue;
            }

            $files = array_filter(
                $message['parts'],
                fn ($part) => is_array($part) && ($part['type'] ?? null) === 'file',
            );

            if (count($files) > $maxFiles) {
                $validator->errors()->add("messages.{$messageIndex}.parts", "Attach up to {$maxFiles} files.");
            }

            foreach ($files as $partIndex => $file) {
                $attribute = "messages.{$messageIndex}.parts.{$partIndex}";
                $mediaType = $file['mediaType'] ?? null;
                $url = $file['url'] ?? null;

                if (! is_string($mediaType) || ! in_array($mediaType, $acceptedTypes, true)) {
                    $validator->errors()->add("{$attribute}.mediaType", 'This file type is not supported.');

                    continue;
                }

                $pattern = '~\Adata:'.preg_quote($mediaType, '~').';base64,([A-Za-z0-9+/]*={0,2})\z~';

                if (! is_string($url) || preg_match($pattern, $url, $matches) !== 1) {
                    $validator->errors()->add("{$attribute}.url", 'The file data is invalid.');

                    continue;
                }

                $contents = base64_decode($matches[1], true);

                if ($contents === false || strlen($contents) === 0) {
                    $validator->errors()->add("{$attribute}.url", 'The file must not be empty.');
                } elseif (strlen($contents) > $maxFileBytes) {
                    $validator->errors()->add("{$attribute}.url", 'Each file must be 5 MB or smaller.');
                }
            }
        }
    }
}
