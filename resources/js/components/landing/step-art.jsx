const svg = { viewBox: '0 0 96 72', 'aria-hidden': true, className: 'h-auto w-[78px] md:w-[170px]' };

export function ContactsArt() {
    return (
        <svg {...svg}>
            <rect x="12" y="8" width="66" height="56" rx="11" fill="#FFFFFF" />
            <g className="hp-row hp-row1">
                <circle cx="26" cy="22" r="6" fill="#1B66C9" />
                <rect x="37" y="19" width="32" height="6" rx="3" fill="#DCE7F5" />
            </g>
            <g className="hp-row hp-row2">
                <circle cx="26" cy="36" r="6" fill="#7CC4FF" />
                <rect x="37" y="33" width="38" height="6" rx="3" fill="#DCE7F5" />
            </g>
            <g className="hp-row hp-row3">
                <circle cx="26" cy="50" r="6" fill="#0B1E3A" />
                <rect x="37" y="47" width="26" height="6" rx="3" fill="#DCE7F5" />
            </g>
            <g className="hp-plus">
                <circle cx="78" cy="12" r="10" fill="var(--primary)" />
                <path d="M78 7v10M73 12h10" stroke="var(--primary-foreground)" strokeWidth="2.4" strokeLinecap="round" />
            </g>
        </svg>
    );
}

export function WriteArt() {
    return (
        <svg {...svg}>
            <g className="hp-v hp-v2">
                <rect x="40" y="46" width="48" height="20" rx="8" fill="#1B66C9" />
                <rect x="47" y="53.5" width="26" height="5" rx="2.5" fill="#FFFFFF" opacity=".8" />
            </g>
            <g className="hp-v hp-v1">
                <rect x="30" y="30" width="54" height="24" rx="9" fill="#7CC4FF" />
                <rect x="38" y="39.5" width="30" height="5" rx="2.5" fill="#0B1E3A" opacity=".45" />
            </g>
            <rect x="8" y="8" width="58" height="34" rx="11" fill="#FFFFFF" stroke="#1B66C9" strokeWidth="2" />
            <rect x="16" y="17" width="38" height="5" rx="2.5" fill="#0B1E3A" opacity=".75" />
            <rect x="16" y="27" width="26" height="5" rx="2.5" fill="#0B1E3A" opacity=".35" />
            <path className="hp-star" d="M80 6l2.6 6.4L89 15l-6.4 2.6L80 24l-2.6-6.4L71 15l6.4-2.6Z" fill="#FFB020" />
        </svg>
    );
}

export function SendArt() {
    return (
        <svg {...svg}>
            <path className="hp-wind hp-wind1" d="M4 30H30" stroke="#7CC4FF" strokeWidth="3" strokeLinecap="round" />
            <path className="hp-wind hp-wind2" d="M10 40H32" stroke="#7CC4FF" strokeWidth="3" strokeLinecap="round" />
            <path className="hp-wind hp-wind3" d="M4 50H26" stroke="#7CC4FF" strokeWidth="3" strokeLinecap="round" />
            <g className="hp-press">
                <circle cx="56" cy="40" r="21" fill="var(--primary)" />
                <path d="M48 30L68 40L48 50L52 40Z" fill="var(--primary-foreground)" stroke="var(--primary-foreground)" strokeWidth="2.5" strokeLinejoin="round" />
            </g>
            <path className="hp-streak hp-streak1" d="M76 26L90 14" stroke="#FFB020" strokeWidth="3" strokeLinecap="round" />
            <path className="hp-streak hp-streak2" d="M80 36L94 30" stroke="#FFB020" strokeWidth="3" strokeLinecap="round" />
        </svg>
    );
}
