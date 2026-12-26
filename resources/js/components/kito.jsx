import { cn } from '@/lib/utils';

/**
 * Kito the kite. One per moment, small, and never speaking: the words go
 * beside it. Poses: hello, sending, mixing, personal, waiting, running-low,
 * oops, sent.
 */
export default function Kito({ pose, onBlue = false, className }) {
    return (
        <img
            src={`/brand/kito/kito-${pose}.svg`}
            alt=""
            width="160"
            height="180"
            className={cn('h-auto w-20 shrink-0',
                // His body is brand blue, so on blue he needs an outline.
                onBlue &&
                    '[filter:drop-shadow(1.5px_0_0_#fff)_drop-shadow(-1.5px_0_0_#fff)_drop-shadow(0_1.5px_0_#fff)_drop-shadow(0_-1.5px_0_#fff)]',
                className,
            )}
        />
    );
}
