/** Kito waving, drawn for blue backgrounds. */
export default function KitoWave({ className }) {
    return (
        <svg viewBox="0 0 160 180" aria-hidden="true" className={className}>
            <circle cx="80" cy="76" r="74" fill="#FFFFFF" opacity=".1" />
            <g className="hp-bob">
                <path d="M80 22L124 68L80 122L36 68Z" fill="#FFFFFF" stroke="#FFFFFF" strokeWidth="20" strokeLinejoin="round" />
                <path d="M80 22L124 68L80 122L36 68Z" fill="#1B66C9" stroke="#1B66C9" strokeWidth="12" strokeLinejoin="round" />
                <path d="M80 22V122M36 68H124" stroke="#7CC4FF" strokeWidth="2.5" strokeLinecap="round" opacity="0.8" />
                <circle cx="68" cy="74" r="7" fill="#FFFFFF" />
                <circle cx="92" cy="74" r="7" fill="#FFFFFF" />
                <circle cx="69.5" cy="75" r="3.5" fill="#0B1E3A" />
                <circle cx="93.5" cy="75" r="3.5" fill="#0B1E3A" />
                <path d="M72 90Q80 97 88 90" fill="none" stroke="#FFFFFF" strokeWidth="3.5" strokeLinecap="round" />
                <g>
                    <path d="M40 70C32 76 30 84 34 90" fill="none" stroke="#FFFFFF" strokeWidth="5" strokeLinecap="round" />
                </g>
                <g className="hp-wave">
                    <path d="M120 64C132 56 134 44 128 38" fill="none" stroke="#FFFFFF" strokeWidth="5" strokeLinecap="round" />
                </g>
                <path d="M80 128C96 136 100 148 118 150C132 151 140 160 152 158" fill="none" stroke="#0B1E3A" strokeWidth="2" strokeLinecap="round" />
                <rect x="90" y="132" width="20" height="12" rx="5" fill="#7CC4FF" />
                <rect x="112" y="143" width="20" height="12" rx="5" fill="#FFFFFF" stroke="#0B1E3A" strokeWidth="2" />
                <rect x="134" y="151" width="20" height="12" rx="5" fill="#FFB020" />
                <circle cx="80" cy="128" r="5.5" fill="#FFB020" />
            </g>
        </svg>
    );
}
