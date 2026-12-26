{{-- windsms splash: include it in resources/views/app.blade.php as the first line inside <body>, above @inertia:
     @include('partials.ws-splash')
     It is plain HTML + CSS, so it shows before any JavaScript has downloaded. The logo only fades in if
     loading takes longer than 0.3s; app.jsx removes the whole splash as soon as React has rendered. --}}
<div id="ws-splash" role="status" aria-label="Loading windsms">
    <svg class="wl wl--signature" viewBox="2 4 60 48" height="64" width="80.0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><style>/* windsms loader (WindLoader). Pure CSS on inline SVG, no libraries.
   Two variants:
     .wl--signature  the swirl W draws itself, then the sun dot drops in and bounces (full screen, first load)
     .wl--breeze     compact: the W writes itself and blows away, the sun dot pops (buttons, inline, nav pill)
   Colours: the W and dots use --wl-ink (Breeze Blue on light, white under .dark).
   Add .wl--current to take the surrounding text colour instead (e.g. white on a blue button). */

.wl { --wl-ink: #1B66C9; --wl-sun: #FFB020; display: inline-block; vertical-align: middle; overflow: visible; }
.dark .wl, .wl.wl--on-dark { --wl-ink: #FFFFFF; }
.wl.wl--current { --wl-ink: currentColor; }
.wl * { transform-box: fill-box; }
.wl .wl-w { fill: none; stroke: var(--wl-ink); stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 100 120; }
.wl .wl-sun { fill: var(--wl-sun); }
.wl .wl-dot { fill: var(--wl-ink); }
.wl .wl-ring { fill: none; stroke: var(--wl-sun); stroke-width: 1.2; opacity: 0; }

/* 1. Signature: 2.6s loop */
.wl--signature .wl-g    { animation: wl-fade 2.6s ease-in-out infinite; }
.wl--signature .wl-w    { animation: wl-draw 2.6s cubic-bezier(.65,0,.35,1) infinite; }
.wl--signature .wl-sun  { transform-origin: 50% 100%; animation: wl-drop 2.6s infinite; }
.wl--signature .wl-ring { transform-origin: 50% 50%; animation: wl-ring 2.6s ease-out infinite; }

@keyframes wl-draw { 0% { stroke-dashoffset: 104; } 40%, 100% { stroke-dashoffset: 0; } }
@keyframes wl-fade { 0%, 80% { opacity: 1; transform: none; } 94%, 100% { opacity: 0; transform: translateY(2px); } }
@keyframes wl-drop {
  0%, 39% { opacity: 0; transform: translateY(-30px); }
  40%     { opacity: 1; transform: translateY(-30px); animation-timing-function: cubic-bezier(.55,0,1,.45); }
  51%     { transform: translateY(0) scale(1.3, .7); animation-timing-function: cubic-bezier(0,.55,.45,1); }
  58%     { transform: translateY(-7px) scale(.92, 1.1); animation-timing-function: cubic-bezier(.55,0,1,.45); }
  64%     { transform: translateY(0) scale(1.1, .9); animation-timing-function: ease-out; }
  69%, 100% { opacity: 1; transform: none; }
}
@keyframes wl-ring { 0%, 50% { opacity: 0; transform: scale(1); } 51% { opacity: .9; transform: scale(1); } 72%, 100% { opacity: 0; transform: scale(2.6); } }

/* 2. Breeze (compact): 1.6s loop, seamless */
.wl--breeze .wl-w   { animation: wl-breeze 1.6s cubic-bezier(.45,0,.55,1) infinite; }
.wl--breeze .wl-sun { transform-origin: 50% 50%; animation: wl-pop 1.6s ease-in-out infinite; }

@keyframes wl-breeze { 0% { stroke-dashoffset: 104; } 50% { stroke-dashoffset: 0; } 100% { stroke-dashoffset: -104; } }
@keyframes wl-pop { 0%, 38% { transform: scale(.45); opacity: .5; } 52% { transform: scale(1.35); opacity: 1; } 62%, 72% { transform: scale(1); opacity: 1; } 100% { transform: scale(.45); opacity: .5; } }

/* Reduce motion: show the finished logo and gently fade it in and out instead */
@media (prefers-reduced-motion: reduce) {
  .wl * { animation: none !important; }
  .wl .wl-w { stroke-dashoffset: 0; }
  .wl .wl-sun, .wl .wl-dot { opacity: 1; transform: none; }
  .wl .wl-ring { display: none; }
  .wl { animation: wl-breathe 1.8s ease-in-out infinite; }
}
@keyframes wl-breathe { 50% { opacity: .45; } }

</style><g class="wl-g"><path class="wl-w" pathLength="100" stroke-width="5.5" d="M10 22C12 34 14 44 19 44C24 44 26 33 30 26C34 33 36 44 41 44C46 44 48 34 50 25C51 18 46 15 43 19"/><circle class="wl-ring" cx="53" cy="44" r="4"/><circle class="wl-sun" cx="53" cy="44" r="4"/></g></svg>
</div>
<style>
    #ws-splash { position: fixed; inset: 0; z-index: 9999; display: grid; place-items: center; background: #F5F9FF; transition: opacity .25s ease; }
    html.dark #ws-splash { background: #0B1E3A; }
    html.dark #ws-splash .wl { --wl-ink: #FFFFFF; }
    #ws-splash > svg { width: 84px; height: auto; opacity: 0; animation: ws-splash-in .3s ease .3s forwards; }
    /* Start drawing when it appears, not while it is still hidden. */
    #ws-splash .wl * { animation-delay: .3s; animation-fill-mode: backwards; }
    @media (prefers-reduced-motion: reduce) {
        #ws-splash > svg { animation: ws-splash-in .3s ease .3s forwards, wl-breathe 1.8s ease-in-out .6s infinite; }
    }
    #ws-splash.is-done { opacity: 0; pointer-events: none; }
    @keyframes ws-splash-in { to { opacity: 1; } }
</style>
