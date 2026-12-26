import { formatNaira } from '../../lib/money.js';
import Choice from './choice.jsx';

const routes = [
    { value: 'promotional', name: 'Promo', hint: 'Offers and news. Won’t reach numbers on Do Not Disturb.' },
    { value: 'corporate', name: 'Corporate', hint: 'Alerts and OTPs. Reaches Do Not Disturb numbers too.' },
];

/** Promo or Corporate, with what each costs. */
export default function RouteChoice({ value, prices, corporateSender, onChange }) {
    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="mb-1.5 text-[13px] font-semibold text-muted-foreground">Route</legend>
            {routes.map((route) => {
                const price = prices[route.value];
                const blocked = route.value === 'corporate' && !corporateSender;

                return (
                    <Choice
                        key={route.value}
                        type="radio"
                        name="route"
                        align="start"
                        className="rounded-xl p-3"
                        checked={route.value === value}
                        disabled={!price || blocked}
                        onChange={() => onChange(route.value)}
                    >
                        <span className="flex-1">
                            <span className="flex justify-between text-[15px] font-bold tabular-nums">
                                <span>{route.name}</span>
                                <span>{price ? `${formatNaira(price)}/page` : 'Not available yet'}</span>
                            </span>
                            <span className="block text-[13px] text-muted-foreground">
                                {route.hint}
                                {blocked && ' Your sender ID needs approval for this route first.'}
                            </span>
                        </span>
                    </Choice>
                );
            })}
        </fieldset>
    );
}
