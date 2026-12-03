import { usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

const suggestions = [
    'What is the capital of France?',
    'How do I make a sandwich?',
    'What is the capital of Spain?',
    'Fix my code: const x = 5; console.log(x);',
];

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
            <div className="flex flex-wrap justify-center gap-2">
                {suggestions.map((suggestion) => (
                    <Button
                        key={suggestion}
                        type="button"
                        variant="outline"
                        onClick={() => onPick(suggestion)}
                        className="h-auto rounded-full px-4 py-2 text-sm text-muted-foreground"
                    >
                        {suggestion}
                    </Button>
                ))}
            </div>
        </div>
    );
}
