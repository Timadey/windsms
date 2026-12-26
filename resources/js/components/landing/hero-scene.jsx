/** Kito sends a message along the wind into a phone, where it lands and is delivered. */
export default function HeroScene() {
    return (
        <svg viewBox="0 0 360 300" role="img" aria-label="Kito the kite sends a message on the wind into a customer’s phone" className="block h-auto w-full">
            <path className="hp-drift" d="M-20 60C60 30 120 80 200 50S330 20 380 40" fill="none" stroke="#7CC4FF" strokeWidth="2" strokeLinecap="round" opacity="0.35" />
            <path className="hp-drift" d="M-20 250C80 220 140 270 230 236S330 220 380 230" fill="none" stroke="#7CC4FF" strokeWidth="2" strokeLinecap="round" opacity="0.3" />
            <path className="hp-drift" d="M-20 150C40 130 70 170 120 150" fill="none" stroke="#7CC4FF" strokeWidth="2" strokeLinecap="round" opacity="0.35" />
            <path className="hp-trail" d="M118 92C178 40 214 176 290 214" fill="none" stroke="#7CC4FF" strokeWidth="3" strokeLinecap="round" strokeDasharray="2 9" />
            <rect x="232" y="104" width="116" height="210" rx="22" fill="#0B1E3A" />
            <rect x="239" y="112" width="102" height="210" rx="16" fill="var(--card)" />
            <circle cx="258" cy="130" r="7" fill="var(--muted)" />
            <circle cx="258" cy="130" r="3" fill="var(--primary)" />
            <rect x="270" y="126" width="42" height="7" rx="3.5" fill="var(--foreground)" opacity=".85" />
            <path d="M246 146H334" stroke="var(--border)" strokeWidth="1.5" />
            <rect x="247" y="156" width="62" height="22" rx="9" fill="var(--muted)" />
            <rect x="254" y="164" width="40" height="5" rx="2.5" fill="var(--primary)" opacity=".35" />
            <rect x="247" y="184" width="54" height="16" rx="8" fill="var(--muted)" />
            <rect x="254" y="189.5" width="30" height="5" rx="2.5" fill="var(--primary)" opacity=".35" />
            <g className="hp-land">
                <rect x="247" y="206" width="82" height="34" rx="11" fill="var(--muted)" stroke="var(--primary)" strokeWidth="2" />
                <rect x="256" y="215" width="56" height="5" rx="2.5" fill="var(--primary)" />
                <rect x="256" y="225" width="38" height="5" rx="2.5" fill="var(--primary)" opacity=".55" />
            </g>
            <g className="hp-tick">
                <circle cx="252" cy="254" r="7" fill="var(--success)" />
                <path d="M248.6 254.2l2.4 2.4 4.4-4.6" fill="none" stroke="var(--card)" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                <rect x="264" y="251.5" width="32" height="5" rx="2.5" fill="var(--success)" opacity=".7" />
            </g>
            <circle className="hp-spark hp-spark1" cx="338" cy="200" r="4" fill="#FFB020" />
            <circle className="hp-spark hp-spark2" cx="350" cy="222" r="3" fill="#FFB020" />
            <circle className="hp-spark hp-spark3" cx="326" cy="186" r="3" fill="#7CC4FF" />
            <circle cx="80" cy="82" r="66" fill="#FFFFFF" opacity=".1" />
            <g className="hp-bob">
                <g transform="translate(18 26) scale(.78)">
                    <path d="M6 58h24M14 72h28M6 86h20" stroke="#FFFFFF" strokeWidth="3" strokeLinecap="round" opacity=".7" />
                    <path d="M61 125C48 140 34 136 24 150C16 160 8 158 2 166" fill="none" stroke="#0B1E3A" strokeWidth="2" strokeLinecap="round" />
                    <rect x="30" y="128" width="20" height="12" rx="5" fill="#7CC4FF" />
                    <rect x="8" y="148" width="20" height="12" rx="5" fill="#FFFFFF" stroke="#0B1E3A" strokeWidth="2" />
                    <g transform="rotate(20 80 72)">
                        <path d="M80 22L124 68L80 122L36 68Z" fill="#FFFFFF" stroke="#FFFFFF" strokeWidth="20" strokeLinejoin="round" />
                        <path d="M80 22L124 68L80 122L36 68Z" fill="#1B66C9" stroke="#1B66C9" strokeWidth="12" strokeLinejoin="round" />
                        <path d="M80 22V122M36 68H124" stroke="#7CC4FF" strokeWidth="2.5" strokeLinecap="round" opacity="0.8" />
                        <circle cx="68" cy="74" r="7" fill="#FFFFFF" />
                        <circle cx="92" cy="74" r="7" fill="#FFFFFF" />
                        <circle cx="70.5" cy="74" r="3.5" fill="#0B1E3A" />
                        <circle cx="94.5" cy="74" r="3.5" fill="#0B1E3A" />
                        <path d="M72 90Q80 96 88 90" fill="none" stroke="#FFFFFF" strokeWidth="3.5" strokeLinecap="round" />
                        <g>
                            <path d="M120 66C134 62 140 66 148 62" fill="none" stroke="#FFFFFF" strokeWidth="5" strokeLinecap="round" />
                        </g>
                        <circle cx="80" cy="128" r="5.5" fill="#FFB020" />
                    </g>
                </g>
            </g>
            <g className="hp-fly">
                <rect x="-19" y="-12" width="38" height="24" rx="9" fill="#FFFFFF" />
                <rect x="-11" y="-5" width="22" height="4" rx="2" fill="#1B66C9" />
                <rect x="-11" y="2" width="14" height="4" rx="2" fill="#1B66C9" opacity=".55" />
            </g>
        </svg>
    );
}
