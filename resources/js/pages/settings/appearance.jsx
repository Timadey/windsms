import Choice from '@/components/phone/choice';
import { useAppearance } from '@/hooks/use-appearance';
import SettingsLayout from '@/layouts/settings-layout';
import { Moon, Smartphone, Sun } from 'lucide-react';

const themes = [
    { value: 'system', name: 'Same as this device', hint: 'Goes dark when your phone or computer does.', icon: Smartphone },
    { value: 'light', name: 'Light', icon: Sun },
    { value: 'dark', name: 'Dark', icon: Moon },
];

export default function Appearance() {
    const [appearance, choose] = useAppearance();

    return (
        <SettingsLayout title="Theme" page="theme">
            <fieldset className="flex flex-col gap-2">
                <legend className="mb-1.5 text-[13px] font-semibold text-muted-foreground">Theme on this device</legend>
                {themes.map(({ value, name, hint, icon: Icon }) => (
                    <Choice key={value} type="radio" name="appearance" value={value} checked={value === appearance} onChange={() => choose(value)}>
                        <span className="flex-1">
                            <span className="block text-[15px] font-bold">{name}</span>
                            {hint && <span className="block text-[13px] text-muted-foreground">{hint}</span>}
                        </span>
                        <Icon className="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                    </Choice>
                ))}
            </fieldset>
        </SettingsLayout>
    );
}
