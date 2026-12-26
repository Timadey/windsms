import { InputOTP, InputOTPSlot } from '@/components/ui/input-otp';
import { cn } from '@/lib/utils';
import { REGEXP_ONLY_DIGITS } from 'input-otp';

/** Six boxes for a 6-digit code, and what was wrong with it. */
export default function CodeInput({ error, ...props }) {
    return (
        <>
            <InputOTP
                aria-label="6-digit code"
                maxLength={6}
                pattern={REGEXP_ONLY_DIGITS}
                autoComplete="one-time-code"
                autoFocus
                containerClassName="mt-1.5 justify-center gap-2"
                {...props}
            >
                {[0, 1, 2, 3, 4, 5].map((index) => (
                    <InputOTPSlot
                        key={index}
                        index={index}
                        className={cn(
                            'h-[54px] w-11 rounded-[10px] border-[1.5px] bg-card text-[22px] font-bold shadow-none first:rounded-l-[10px] first:border-l-[1.5px] last:rounded-r-[10px]',
                            error && 'border-destructive',
                        )}
                    />
                ))}
            </InputOTP>
            {error && (
                <p role="alert" className="text-center text-[13px] font-semibold text-danger">{error}</p>
            )}
        </>
    );
}
