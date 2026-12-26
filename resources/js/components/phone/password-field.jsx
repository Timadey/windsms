import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import Field from './field.jsx';

/** A password that can be checked before it is sent. */
export default function PasswordField({ label = 'Password', name = 'password', ...props }) {
    const [shown, setShown] = useState(false);
    const Icon = shown ? EyeOff : Eye;

    return (
        <Field
            label={label}
            name={name}
            type={shown ? 'text' : 'password'}
            required
            suffix={
                <button
                    type="button"
                    aria-label={shown ? 'Hide password' : 'Show password'}
                    onClick={() => setShown(!shown)}
                    className="flex size-11 items-center justify-center text-muted-foreground"
                >
                    <Icon className="size-5" />
                </button>
            }
            {...props}
        />
    );
}
