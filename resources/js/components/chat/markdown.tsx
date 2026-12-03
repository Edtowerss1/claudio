import 'highlight.js/styles/github-dark.css';
import 'katex/dist/katex.min.css';
import ReactMarkdown from 'react-markdown';
import rehypeHighlight from 'rehype-highlight';
import rehypeKatex from 'rehype-katex';
import remarkGfm from 'remark-gfm';
import remarkMath from 'remark-math';
import { codeBlock } from '@/components/chat/code-block';

export function Markdown({
    children,
    streaming = false,
}: {
    children: string;
    streaming?: boolean;
}) {
    return (
        <div className="prose max-w-none prose-neutral dark:prose-invert prose-code:before:content-none prose-code:after:content-none">
            <ReactMarkdown
                remarkPlugins={[remarkGfm, remarkMath]}
                rehypePlugins={[rehypeHighlight, rehypeKatex]}
                components={{
                    pre: codeBlock,
                }}
            >
                {children}
            </ReactMarkdown>
            {streaming && (
                // Trails the last word so the answer visibly keeps arriving.
                <span
                    aria-hidden="true"
                    className="ml-0.5 inline-block h-[1.1em] w-[2px] translate-y-[0.15em] animate-caret rounded-full bg-foreground/70 align-baseline"
                />
            )}
        </div>
    );
}
