import {
    ArrowUp,
    FileText,
    Paperclip,
    Sparkles,
    Square,
    X,
    Zap,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

// What a file the model can read may look like. Gemini takes images and PDFs.
const ACCEPTED = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
const MAX_FILE_MB = 5;
const MAX_FILE_BYTES = MAX_FILE_MB * 1024 * 1024;
const MAX_FILES = 5;

// Keep the files the model can read; report the first one it cannot.
function check(files: FileList): { files: File[]; error?: string } {
    const picked = Array.from(files);

    if (picked.length > MAX_FILES) {
        return { files: [], error: `Attach up to ${MAX_FILES} files.` };
    }

    for (const file of picked) {
        if (file.size === 0) {
            return { files: [], error: `${file.name} is empty.` };
        }

        if (file.type !== 'application/pdf' && !ACCEPTED.includes(file.type)) {
            return {
                files: [],
                error: `${file.name} is not an image or a PDF.`,
            };
        }

        if (file.size > MAX_FILE_BYTES) {
            return {
                files: [],
                error: `${file.name} is larger than ${MAX_FILE_MB} MB.`,
            };
        }
    }

    return { files: picked };
}

export function Composer({
    onSend,
    onStop,
    busy,
    smart,
    onSmartChange,
}: {
    onSend: (text: string, files?: FileList) => void;
    onStop: () => void;
    busy: boolean;
    smart: boolean;
    onSmartChange: (smart: boolean) => void;
}) {
    const [text, setText] = useState('');
    const [files, setFiles] = useState<File[]>([]);
    const [fileError, setFileError] = useState<string>();
    const picker = useRef<HTMLInputElement>(null);

    function submit() {
        if ((!text.trim() && !files.length) || busy) return;

        // The chat transport reads the input's FileList, so hand it back as one.
        const picked = new DataTransfer();
        files.forEach((file) => picked.items.add(file));

        onSend(text.trim(), files.length ? picked.files : undefined);
        setText('');
        setFiles([]);
        setFileError(undefined);
        if (picker.current) picker.current.value = '';
    }

    function attach(picked: FileList | null) {
        if (!picked?.length) return;

        const result = check(picked);
        setFiles(result.files);
        setFileError(result.error);
        if (picker.current) picker.current.value = '';
    }

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                submit();
            }}
            className="mx-auto mb-4 w-full max-w-3xl rounded-3xl border bg-background p-2 shadow-sm"
        >
            {files.length > 0 && (
                <div className="flex flex-wrap items-center gap-2 p-2">
                    {files.map((file) => (
                        <span
                            key={`${file.name}-${file.size}`}
                            className="flex items-center gap-1.5 rounded-lg border px-2 py-1 text-sm"
                        >
                            <FileText className="size-4" /> {file.name}
                        </span>
                    ))}
                    <button
                        type="button"
                        aria-label="Remove files"
                        onClick={() => setFiles([])}
                    >
                        <X className="size-4" />
                    </button>
                </div>
            )}
            {fileError && (
                <p role="alert" className="px-3 pt-2 text-sm text-red-600">
                    {fileError}
                </p>
            )}
            <textarea
                name="message"
                value={text}
                onChange={(event) => setText(event.target.value)}
                onKeyDown={(event) => {
                    // Enter sends, Shift+Enter starts a new line.
                    if (event.key === 'Enter' && !event.shiftKey) {
                        event.preventDefault();
                        submit();
                    }
                }}
                rows={1}
                placeholder="Ask anything"
                className="field-sizing-content max-h-48 w-full resize-none bg-transparent px-3 py-2 outline-none"
            />
            <div className="flex items-center gap-2">
                <input
                    ref={picker}
                    type="file"
                    name="files"
                    multiple
                    accept="image/jpeg,image/png,image/gif,image/webp,application/pdf"
                    className="hidden"
                    onChange={(event) => attach(event.target.files)}
                />
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    className="rounded-full"
                    aria-label="Attach files"
                    onClick={() => picker.current?.click()}
                >
                    <Paperclip />
                </Button>
                <button
                    type="button"
                    onClick={() => onSmartChange(!smart)}
                    className="flex items-center gap-1.5 rounded-full border px-3 py-2 text-sm text-muted-foreground hover:bg-muted"
                >
                    {smart ? (
                        <Sparkles className="size-4" />
                    ) : (
                        <Zap className="size-4" />
                    )}
                    {smart ? 'Smart' : 'Fast'}
                </button>
                {busy ? (
                    <Button
                        type="button"
                        size="icon"
                        className="ml-auto rounded-full"
                        aria-label="Stop"
                        onClick={onStop}
                    >
                        <Square className="fill-current" />
                    </Button>
                ) : (
                    <Button
                        type="submit"
                        size="icon"
                        className="ml-auto rounded-full"
                        aria-label="Send"
                        disabled={!text.trim() && !files.length}
                    >
                        <ArrowUp />
                    </Button>
                )}
            </div>
        </form>
    );
}
