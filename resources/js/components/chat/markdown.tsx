import 'highlight.js/styles/github-dark.css';
import 'katex/dist/katex.min.css';
import ReactMarkdown from 'react-markdown';
import rehypeHighlight from 'rehype-highlight';
import rehypeKatex from 'rehype-katex';
import remarkGfm from 'remark-gfm';
import remarkMath from 'remark-math';
import { codeBlock } from '@/components/chat/code-block';

export function Markdown({ children }: { children: string }) {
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
        </div>
    );
}
