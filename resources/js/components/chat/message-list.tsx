import type { ChatStatus, UIMessage } from 'ai';
import { RotateCcw } from 'lucide-react';
import { lazy, Suspense, useEffect, useRef } from 'react';
import { ErrorNote } from '@/components/chat/error-note';
import { Thinking } from '@/components/chat/thinking';
import { ToolCalls } from '@/components/chat/tool-calls';
import { UserMessage } from '@/components/chat/user-message';

// The markdown renderer pulls in a parser and the syntax highlighter with it.
const Markdown = lazy(() =>
    import('@/components/chat/markdown').then((module) => ({
        default: module.Markdown,
    })),
);

// A message is made of parts: text, files, sources... For now, the text.
function textOf(message: UIMessage) {
    return message.parts
        .map((part) => (part.type === 'text' ? part.text : ''))
        .join('');
}

export function MessageList({
    messages,
    status,
    error,
    onRegenerate,
}: {
    messages: UIMessage[];
    status: ChatStatus;
    error?: Error;
    onRegenerate: () => void;
}) {
    const end = useRef<HTMLDivElement>(null);

    // New words arrive? Keep the bottom in view.
    useEffect(() => {
        end.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages]);

    return (
        <div className="flex-1 overflow-y-auto">
            <div className="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-8">
                {messages.map((message) =>
                    message.role === 'user' ? (
                        <UserMessage key={message.id} message={message} />
                    ) : (
                        <div key={message.id} className="flex flex-col gap-3">
                            <ToolCalls message={message} />
                            <Suspense
                                fallback={
                                    <p className="whitespace-pre-wrap">
                                        {textOf(message)}
                                    </p>
                                }
                            >
                                <Markdown>{textOf(message)}</Markdown>
                            </Suspense>
                        </div>
                    ),
                )}
                {status === 'ready' &&
                    messages.at(-1)?.role === 'assistant' && (
                        <button
                            type="button"
                            onClick={onRegenerate}
                            className="-mt-4 flex items-center gap-1 self-start text-sm text-muted-foreground hover:text-foreground"
                        >
                            <RotateCcw className="size-3.5" /> Try again
                        </button>
                    )}
                {/* Sent, but no words back yet. */}
                {status === 'submitted' && <Thinking />}
                {status === 'error' && (
                    <ErrorNote error={error} onRetry={onRegenerate} />
                )}
                <div ref={end} />
            </div>
        </div>
    );
}
