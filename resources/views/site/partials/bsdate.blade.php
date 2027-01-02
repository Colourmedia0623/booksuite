{{-- BookSuite's own calendar for every date box on the website (the same two-month calendar as the booking pages), in the template's colours. --}}
<style>
.site-cal { --brand: var(--accent); --brand-ink: var(--on-accent); --ink-3: var(--muted); }
.bsdate-input { position: absolute !important; opacity: 0; width: 1px !important; height: 1px !important; padding: 0 !important; border: 0 !important; pointer-events: none; }
.bsdate-btn { display: inline-flex; align-items: center; gap: 8px; min-height: 42px; padding: 9px 14px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); background: var(--bg); font: inherit; color: var(--ink); cursor: pointer; text-align: left; width: 100%; }
.bsdate-btn::before { content: ""; width: 16px; height: 16px; flex-shrink: 0; background: currentColor; opacity: .55; -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M3 10h18M8 3v4M16 3v4'/%3E%3C/svg%3E") center / contain no-repeat; mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M3 10h18M8 3v4M16 3v4'/%3E%3C/svg%3E") center / contain no-repeat; }
.bsdate-btn:hover { border-color: var(--accent); }
/* In the slim bars: an underlined field, like the guests box beside it. */
.bookbar .bsdate-btn { border: 0; border-bottom: 1px solid var(--ink); border-radius: 0; background: transparent; padding: 8px 0; min-height: 0; font-size: 15px; text-transform: none; letter-spacing: 0; }
.spop { position: absolute; background: var(--bg); color: var(--ink); border-radius: min(var(--r), 20px); box-shadow: 0 18px 50px rgba(0,0,0,.18); padding: 22px; z-index: 200; border: 1px solid var(--line); }
.bsdate-pop { width: min(700px, calc(100vw - 16px)); }
.scal-head { display: flex; align-items: center; justify-content: space-between; }
.scal-hint { margin: 0; font-size: 15px; font-weight: 600; color: var(--ink); }
.scal-nav { width: 38px; height: 38px; border-radius: 50%; border: 0; background: transparent; font-size: 26px; line-height: 1; cursor: pointer; color: var(--ink); }
.scal-nav:hover { background: var(--surface); }
.scal-nav:disabled { opacity: .25; cursor: default; }
.scal-months { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 4px; }
.scal-title { text-align: center; font-size: 17px; font-weight: 600; margin: 0 0 10px; }
.scal-grid { display: grid; grid-template-columns: repeat(7, 1fr); row-gap: 4px; }
.scal-wd { text-align: center; font-size: 11.5px; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); padding-bottom: 8px; }
.scal-d { height: 42px; border: 0; background: transparent; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1px; cursor: pointer; color: var(--ink); font: inherit; padding: 0; }
.scal-d b { font-size: 15.5px; font-weight: 500; }
.scal-d small { font-size: 10.5px; color: var(--muted); min-height: 0; }
.scal-d:hover:not(:disabled) { box-shadow: inset 0 0 0 1.5px var(--accent); }
.scal-d.past, .scal-d:disabled { opacity: .35; cursor: default; }
.scal-d.taken b { text-decoration: line-through; }
.scal-d.start, .scal-d.mid, .scal-d.end { background: var(--accent); color: var(--on-accent); opacity: 1; }
.scal-d.today:not(.start) b { text-decoration: underline; text-underline-offset: 3px; }
.bsdate-foot { display: flex; justify-content: space-between; margin: 10px 0 0; }
.bsdate-foot button { border: 0; background: transparent; font: inherit; font-size: 14px; text-decoration: underline; cursor: pointer; color: var(--ink); }
@media (max-width: 760px) { .scal-months { grid-template-columns: 1fr; } .spop { position: fixed; top: auto !important; bottom: 0; left: 0 !important; right: 0; width: auto; border-radius: 20px 20px 0 0; max-height: 88vh; overflow: auto; } }
</style>
<script src="{{ $bsUrl(asset('assets/bsdate.js')) }}?v={{ @filemtime(public_path('assets/bsdate.js')) }}" defer></script>
