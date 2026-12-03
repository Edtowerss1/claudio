import { cn } from '@/lib/utils';

export function Thinking({ leaving = false }: { leaving?: boolean }) {
    return (
        <div
            // The dots fade and shrink away once the first words arrive.
            className={cn(
                'flex gap-1.5 py-2 transition-all duration-200 ease-out',
                leaving ? 'scale-95 opacity-0' : 'scale-100 opacity-100',
            )}
            role="status"
            aria-live="polite"
        >
            <span className="sr-only">Thinking</span>
            {[0, 160, 320].map((delay) => (
                <span
                    key={delay}
                    aria-hidden="true"
                    className="size-2 animate-typing-dot rounded-full bg-muted-foreground"
                    style={{ animationDelay: `${delay}ms` }}
                />
            ))}
        </div>
    );
}
