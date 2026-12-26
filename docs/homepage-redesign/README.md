# windsms homepage redesign (design only, 26 Dec 2026)

Lighter public homepage: one line, one button, animated Kito, three illustrated steps,
a phone showing a campaign delivering, and one closing call to action.
Not built into the app yet. Waiting on Timothy's review.

- Design canvas: "windsms homepage redesign" (phone board + wide-screen board).
- `preview.html` + `homepage.css`: the same page as plain HTML. Open preview.html in a browser.
- `svg/`: each illustration on its own (hero-scene, step-contacts, step-write, step-send, kito-wave).
- `build.py`: generates all of the above. Edit it and re-run; don't hand-edit outputs.

## Words
Today's homepage has about 275 words of copy (hero, mixer section, steps, price cards,
questions, closing panel; menu and footer not counted). This design has 81.

## Page, top to bottom
1. **Hero** (Breeze blue): wordmark, Pricing, Log in. "Bulk SMS, made breezy." /
   "Send to all your customers, right from your phone." / Create free account /
   "From ₦6.99 a page. No monthly fee." Scene: Kito flies in, a message rides the wind line
   into a phone, lands, gets a green delivered tick, two sun sparks. 5 s loop. Kito bobs.
2. **Three steps. That's it.** Add contacts / Write once (AI mixer keeps every copy fresh) /
   Send (see the cost first). Small looping art in Mist tiles.
3. **Watch every message land.** (Ink section) Three chips: cost shown before you send,
   failed messages refunded, your name not a number. Beside them, a cropped copy of the real
   campaign screen (resources/js/pages/Campaigns/Show.jsx): header with back arrow and Sending chip,
   Kito sending + "744 of 1,252 delivered" + Updating live, the three-colour bar, the Delivered /
   Awaiting / Failed tiles, the refund card and the details card, fading out at the bottom.
   No drawn phone frame (Timothy found the black-bezel phone looked like a stock AI mockup).
4. **Closing panel**: Kito waving, "Your first campaign is one breeze away.", button, See pricing.
5. Footer unchanged.

## Building it in the app (for the dev session)
- `resources/js/pages/welcome.jsx`: replace the body with the sections above. Keep `SiteNav`,
  `SiteFooter`, `StartButton` (its logged-in label), `<Head>`, and the price line logic
  (`From {formatNaira(min of known prices)} a page.`; drop the price part when no price is set).
  The ₦6.99 in the mockup is the current promo price, not hard-coded copy.
- Put each illustration in `resources/js/components/landing/` as a React component
  (`hero-scene.jsx`, `step-art.jsx`, `kito-wave.jsx`), copied from `svg/` with JSX attribute names
  (`stroke-width` → `strokeWidth`, `class` → `className`, etc.). Inline SVG, no image requests.
- Animations: copy the `/* motion */` block of `homepage.css` into a stylesheet only the welcome page
  loads (or `resources/css/app.css` under a `.landing` scope). CSS only, transform and opacity only,
  no JS animation library, no Lottie. Keep the `prefers-reduced-motion` block: it stops everything
  and hides the in-flight message, so the hero shows the delivered end state.
- The mockup uses container queries (`@container hp (min-width: 760px)`) only so one file can show
  both sizes on the canvas. In the app, use Tailwind `md:` breakpoints instead.
- Section 3's screen is static markup copying Show.jsx's look with example numbers, labelled with
  `role="img"` and an `aria-label`. Option: build it from the real Show components fed fixed props, so it
  stays in step with the app. Optional: start the progress bar fill when the
  section scrolls into view (IntersectionObserver adds a class) instead of looping.
- Optional: pause animations when off screen (`animation-play-state: paused` via the same observer).
- Weight: about 10 KB CSS and 15 KB inline SVG before gzip.
- Moved off the homepage: the AI mixer section (now step 2), the two price cards and page
  explanation, and the three questions. The failed-message question is already on Pricing;
  add "What is a sender ID?" and "What happens to numbers on DND?" there.
- Suggested meta description: "Send bulk SMS to all your customers from your phone. See the cost
  before you send, and get your money back for messages that fail." (unchanged meaning, kept).
- No push, no deploy until Timothy approves.
