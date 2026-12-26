import { copyText } from '@/lib/copy-text';
import { cn } from '@/lib/utils';
import { Check, Copy } from 'lucide-react';
import { useEffect, useState } from 'react';

export function CopyButton({ text, label = 'Copy', className }) {
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        if (!copied) return;
        const timer = setTimeout(() => setCopied(false), 2000);
        return () => clearTimeout(timer);
    }, [copied]);

    const Icon = copied ? Check : Copy;

    return (
        <button
            type="button"
            onClick={async () => setCopied(await copyText(text))}
            className={cn('flex min-h-11 shrink-0 items-center gap-1.5 px-3 text-[13px] font-bold', className)}
        >
            <Icon className="size-4" />
            <span aria-live="polite">{copied ? 'Copied' : label}</span>
        </button>
    );
}

/** Code on navy in light and dark. Pass `code`, or `tabs` as [name, code] pairs. */
export function Code({ code, tabs, title, className }) {
    const [chosen, setChosen] = useState(0);
    const list = tabs ?? [[title ?? '', code]];
    const current = list[Math.min(chosen, list.length - 1)];

    return (
        <div className={cn('overflow-hidden rounded-xl border border-white/10 bg-panel text-white', className)}>
            <div className="flex items-center justify-between border-b border-white/10">
                <div className="flex min-w-0 overflow-x-auto" role={tabs ? 'tablist' : undefined}>
                    {list.map(([name], i) =>
                        tabs ? (
                            <button
                                key={name}
                                type="button"
                                role="tab"
                                aria-selected={i === chosen}
                                onClick={() => setChosen(i)}
                                className={cn('min-h-11 px-3 text-[13px] whitespace-nowrap', i === chosen ? 'font-bold text-white' : 'font-semibold text-white/65')}
                            >
                                {name}
                            </button>
                        ) : (
                            <span key={name} className="flex min-h-11 items-center px-3.5 text-[13px] font-semibold text-white/75">{name}</span>
                        ),
                    )}
                </div>
                <CopyButton text={current[1]} className="text-white/85 hover:text-white" />
            </div>
            <pre className="overflow-x-auto p-3.5 font-mono text-[13px] leading-relaxed" tabIndex={0}><code>{current[1]}</code></pre>
        </div>
    );
}
