import { usePage } from '@inertiajs/react';
import { APICallError } from 'ai';
import { RotateCcw, TriangleAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Reason = {
    message: string;
    status?: number;
};

// Laravel explains a failed request in JSON ({ "message": "..." }); anything else is a blank refusal.
function parseBody(body: string | undefined): string | undefined {
    try {
        const parsed: unknown = JSON.parse(body ?? '');

        if (parsed && typeof parsed === 'object' && 'message' in parsed) {
            const { message } = parsed as { message: unknown };

            if (typeof message === 'string' && message.trim()) {
                return message;
            }
        }
    } catch {
        // Not JSON: an HTML error page, or nothing at all.
    }

    return undefined;
}

// Turn whatever the transport threw into something the reader can act on.
function reason(error: Error | undefined, name: string): Reason {
    const app = name || 'Claudio';

    if (APICallError.isInstance(error)) {
        const status = error.statusCode;

        // A page of HTML means the server broke, not that the request was wrong.
        const explained = parseBody(error.responseBody);

        if (explained) {
            return { message: explained, status };
        }

        return status && status >= 500
            ? {
                  message: `${app} ran into a problem. Please try again.`,
                  status,
              }
            : { message: `${app} could not answer just now.`, status };
    }

    // No response at all: the network dropped or the request was blocked.
    if (error instanceof TypeError) {
        return { message: 'Check your connection, then try again.' };
    }

    return { message: `${app} could not answer just now.` };
}

export function ErrorNote({
    error,
    onRetry,
}: {
    error?: Error;
    onRetry: () => void;
}) {
    const { name } = usePage().props;
    const { message, status } = reason(error, name);

    return (
        <div
            role="alert"
            className="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
        >
            <TriangleAlert className="size-4 shrink-0" />
            <span className="flex-1">
                {message}
                {status && (
                    <span className="ml-2 text-xs opacity-70">
                        Error {status}
                    </span>
                )}
            </span>
            <Button size="sm" variant="outline" onClick={onRetry}>
                <RotateCcw /> Try again
            </Button>
        </div>
    );
}
