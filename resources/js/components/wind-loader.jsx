// WindLoader: the windsms loading animation. Pure SVG + CSS (see wind-loader.css).
//
//   <WindLoader />                               signature, 64px tall, brand blue (white in dark mode)
//   <WindLoader variant="breeze" size={18} tone="current" />   inside a button: takes the text colour
import './wind-loader.css';

const W = 'M10 22C12 34 14 44 19 44C24 44 26 33 30 26C34 33 36 44 41 44C46 44 48 34 50 25C51 18 46 15 43 19';

const VARIANTS = {
    signature: {
        viewBox: [2, 4, 60, 48],
        size: 64,
        body: (
            <>
                <path className="wl-w" pathLength="100" strokeWidth="5.5" d={W} />
                <circle className="wl-ring" cx="53" cy="44" r="4" />
                <circle className="wl-sun" cx="53" cy="44" r="4" />
            </>
        ),
    },
    breeze: {
        viewBox: [4, 10, 56, 40],
        size: 20,
        body: (
            <>
                <path className="wl-w" pathLength="100" strokeWidth="6.5" d={W} />
                <circle className="wl-sun" cx="53" cy="44" r="4.2" />
            </>
        ),
    },
};

export default function WindLoader({ variant = 'signature', size, tone = 'brand', label = 'Loading', className = '', ...props }) {
    const v = VARIANTS[variant] ?? VARIANTS.signature;
    const [, , w, h] = v.viewBox;
    const height = size ?? v.size;
    // A style, because buttons set the size of any svg inside them.
    const classes = ['wl', `wl--${variant}`, tone === 'current' && 'wl--current', tone === 'white' && 'wl--on-dark', className]
        .filter(Boolean)
        .join(' ');

    return (
        <span role="status" aria-live="polite" style={{ display: 'inline-flex', lineHeight: 0 }} {...props}>
            <svg className={classes} viewBox={v.viewBox.join(' ')} style={{ width: Math.round((height * w) / h), height }} aria-hidden="true" focusable="false">
                <g className="wl-g">{v.body}</g>
            </svg>
            <span className="sr-only">{label}</span>
        </span>
    );
}
