import { Label } from '@/components/ui/label';

const routes = [
    {
        value: 'promotional',
        label: 'Promotional',
        description:
            'Marketing and general messages. Numbers on DND will not receive them.',
    },
    {
        value: 'corporate',
        label: 'Corporate',
        description:
            'OTPs, alerts and transactional notices only. Also reaches numbers on DND.',
    },
];

export default function SmsRouteSelect({ value, onChange, error }) {
    return (
        <fieldset>
            <legend className="mb-2 text-sm font-medium">Route</legend>
            <div className="grid gap-3 sm:grid-cols-2">
                {routes.map((route) => (
                    <Label
                        key={route.value}
                        className={`flex cursor-pointer items-start gap-3 rounded-md border p-3 ${
                            value === route.value
                                ? 'border-primary bg-primary/5'
                                : ''
                        }`}
                    >
                        <input
                            type="radio"
                            name="route"
                            value={route.value}
                            checked={value === route.value}
                            onChange={() => onChange(route.value)}
                            className="mt-0.5"
                        />
                        <span>
                            <span className="block">{route.label}</span>
                            <span className="mt-1 block text-xs font-normal text-muted-foreground">
                                {route.description}
                            </span>
                        </span>
                    </Label>
                ))}
            </div>
            {error && <p className="mt-1 text-sm text-danger">{error}</p>}
        </fieldset>
    );
}
