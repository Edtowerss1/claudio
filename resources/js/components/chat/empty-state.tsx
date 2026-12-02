import { usePage } from '@inertiajs/react';

export function EmptyState({
    onPick,
}: {
    onPick: (suggestion: string) => void;
}) {
    const { auth } = usePage().props;

    return (
        <div className="flex flex-1 flex-col items-center justify-center gap-6 px-4">
            <h1 className="text-3xl font-semibold">
                What can I help with, {auth.user.name.split(' ')[0]}?
            </h1>
            <button
                type="button"
                onClick={() =>
                    onPick("What's the weather like in Arusha today?")
                }
                className="rounded-full border px-4 py-2 text-sm text-muted-foreground hover:bg-muted"
            >
                What&apos;s the weather like in Arusha today?
            </button>
        </div>
    );
}
