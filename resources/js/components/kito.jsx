import { cn } from '@/lib/utils';

/**
 * Kito the kite. One per moment, small, and never speaking: the words go
 * beside it. Poses: hello, sending, mixing, personal, waiting, running-low,
 * oops, sent.
 */
export default function Kito({ pose, className }) {
    return (
        <img
            src={`/brand/kito/kito-${pose}.svg`}
            alt=""
            width="160"
            height="180"
            className={cn('h-auto w-20 shrink-0', className)}
        />
    );
}
