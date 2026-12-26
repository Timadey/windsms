# windsms brand kit (v1, 26 Dec 2026)

Copy this folder into the Laravel app as `public/brand/`, then reference files with `asset('brand/...')`.

## Logo (`logo/`)
- `windsms-wordmark.svg`: main logo. Swirl w as the first letter, sun dot on the i. Text is outlined, so no font is needed.
- `windsms-wordmark-white.svg`: the same, for blue or dark backgrounds.
- `windsms-lockup.svg` / `-white`: mark beside the name, for tight horizontal spaces.
- `windsms-mark.svg` / `-white` / `-ink`: the swirl w alone.
- `windsms-app-icon.svg`: app and PWA icon. `windsms-favicon.svg`: browser tab (no curl or dot at tiny sizes).

Rules: keep the stroke in one piece with round ends, keep the dot sun-yellow, no gradients, shadows, outlines or stretching.

## Icons (`icons/`)
24 x 24, 1.8 px stroke, round ends. They use `currentColor`, so they take the text colour:
`<span class="text-breeze">{!! file_get_contents(public_path('brand/icons/send.svg')) !!}</span>`
Signature icons (`sig-personalised.svg`, `sig-ai-mixer.svg`) are full colour, 48 x 48, for feature highlights and marketing.

## Kito (`kito/`)
8 poses: hello, sending, mixing, personal, waiting, running-low, oops, sent. Use one per moment, small in the app, big in marketing. Kito never speaks in the app; the copy sits beside it.

## Colours and fonts
- `css/windsms-tokens.css`: CSS variables plus a few base classes (buttons, cards, inputs, chips).
- `tailwind/tailwind-v4-theme.css`: for Tailwind v4 (Laravel 12). `tailwind/tailwind.config.v3.js`: for Tailwind v3.

| Name | Hex | Use |
|---|---|---|
| Breeze Blue | #1B66C9 | Main colour, white text on it |
| Sky | #7CC4FF | Accents, never text on white |
| Ink | #0B1E3A | Text, dark panels |
| Sunbeam | #FFB020 | Logo dot, "sent" moments |
| Mist | #E7F1FD | Tinted panels, chips |
| Cloud | #F5F9FF | App background |
| Slate | #4A5D78 | Secondary text |

Fonts: Bricolage Grotesque (headings, balances) and Plus Jakarta Sans (everything else), both free on Google Fonts under the Open Font License, and both include the ₦ sign.
