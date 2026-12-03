import type { ChatStatus, UIMessage } from 'ai';
import { RotateCcw } from 'lucide-react';
import { lazy, Suspense, useEffect, useRef, useState } from 'react';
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

// How far from the bottom the reader may drift and still be "following along".
const STICK_TO_BOTTOM_PX = 80;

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
    const scroller = useRef<HTMLDivElement>(null);
    const end = useRef<HTMLDivElement>(null);

    // Keep following the answer unless the reader scrolled up to read it.
    const [following, setFollowing] = useState(true);

    // The dots linger a moment after the first words land, then fade out.
    const [dotsLeaving, setDotsLeaving] = useState(false);
    const streaming = status === 'streaming';

    useEffect(() => {
        if (!streaming) {
            setDotsLeaving(false);
            return;
        }

        setDotsLeaving(true);
        const timer = window.setTimeout(() => setDotsLeaving(false), 220);
        return () => window.clearTimeout(timer);
    }, [streaming]);

    // New words arrive? Keep the bottom in view, but without fighting the reader.
    useEffect(() => {
        if (!following) return;

        scrollToEnd(end.current, status === 'streaming');
    }, [messages, following, status]);

    // Sending a message is intent to follow, wherever the reader had scrolled to.
    const count = messages.length;
    useEffect(() => {
        setFollowing(true);
    }, [count]);

    function onScroll() {
        const element = scroller.current;
        if (!element) return;

        const distance =
            element.scrollHeight - element.scrollTop - element.clientHeight;
        setFollowing(distance <= STICK_TO_BOTTOM_PX);
    }

    return (
        <div
            ref={scroller}
            onScroll={onScroll}
            className="flex-1 overflow-y-auto"
        >
            <div className="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-8">
                {messages.map((message) =>
                    message.role === 'user' ? (
                        <UserMessage key={message.id} message={message} />
                    ) : (
                        <div
                            key={message.id}
                            className="flex animate-enter flex-col gap-3"
                        >
                            <ToolCalls message={message} />
                            <Suspense
                                fallback={
                                    <p className="whitespace-pre-wrap">
                                        {textOf(message)}
                                    </p>
                                }
                            >
                                <Markdown
                                    streaming={
                                        streaming &&
                                        message.id === messages.at(-1)?.id
                                    }
                                >
                                    {textOf(message)}
                                </Markdown>
                            </Suspense>
                        </div>
                    ),
                )}
                {status === 'ready' &&
                    messages.at(-1)?.role === 'assistant' && (
                        <button
                            type="button"
                            onClick={onRegenerate}
                            className="-mt-4 flex animate-enter items-center gap-1 self-start text-sm text-muted-foreground hover:text-foreground"
                        >
                            <RotateCcw className="size-3.5" /> Try again
                        </button>
                    )}
                {/* Sent, but no words back yet. */}
                {(status === 'submitted' || dotsLeaving) && (
                    <Thinking leaving={dotsLeaving} />
                )}
                {status === 'error' && (
                    <ErrorNote error={error} onRetry={onRegenerate} />
                )}
                <div ref={end} />
            </div>
        </div>
    );
}

// Jump along with each token; glide only when the answer has settled.
function scrollToEnd(node: HTMLElement | null, streaming: boolean) {
    node?.scrollIntoView({
        behavior: streaming ? 'auto' : 'smooth',
        block: 'end',
    });
}
