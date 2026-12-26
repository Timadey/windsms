import { formatNaira } from '../../lib/money.js';
import { routeHints, routeNames } from '../../lib/routes.js';
import Choice from './choice.jsx';

const routes = ['promotional', 'corporate'].map((value) => ({ value, name: routeNames[value], hint: routeHints[value] }));

/** What kind of message it is, which decides the SMS route, with what each costs. */
export default function RouteChoice({ value, prices, corporateSender, onChange }) {
    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="mb-1.5 text-[13px] font-semibold text-muted-foreground">What kind of message is this?</legend>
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
                                {blocked && ' Your sender ID needs approval for this first.'}
                            </span>
                        </span>
                    </Choice>
                );
            })}
        </fieldset>
    );
}
