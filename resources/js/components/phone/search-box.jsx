import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { fieldBox } from './field.jsx';

/** Searches as you type. `url` builds the address for a search text. */
export default function SearchBox({ label, value, url, only, ...props }) {
    const [text, setText] = useState(value);
    const timer = useRef(null);

    useEffect(() => () => clearTimeout(timer.current), []);

    const change = (next) => {
        setText(next);
        clearTimeout(timer.current);
        timer.current = setTimeout(
            () => router.get(url(next.trim()), {}, { only, preserveState: true, preserveScroll: true, replace: true }),
            300,
        );
    };

    return (
        <label className={fieldBox}>
            <span className="sr-only">{label}</span>
            <Search className="ml-3 size-5 text-muted-foreground" />
            <input
                type="search"
                value={text}
                placeholder={label}
                onChange={(e) => change(e.target.value)}
                className="h-11 min-w-0 flex-1 bg-transparent px-2.5 text-base outline-none placeholder:text-muted-foreground"
                {...props}
            />
        </label>
    );
}
