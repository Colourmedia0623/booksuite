{{-- Shared look for the menu page and the order page when they run across the page. --}}
<style>
/* Menu and order pages across the page: three columns of dishes. */
.omw { --ink: #1f2420; background: var(--bp-bg, #f7f4f0); color: var(--ink); min-height: 100vh; font-family: var(--bp-body); }
.omw-top { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: min(1180px, 100% - 40px); margin: 0 auto; padding: 22px 0; }
.omw-top img { max-height: 52px; width: auto; }
.omw-top .sh-name { font-family: var(--bp-head); font-size: 22px; font-weight: 700; }
.omw-wrap { width: min(1180px, 100% - 40px); margin: 0 auto; padding: 30px 0 60px; }
.omw-kick { text-transform: uppercase; letter-spacing: .16em; font-size: 13px; font-weight: 600; color: #6a6d66; margin: 0 0 10px; }
.omw h1 { font-family: var(--bp-head); font-weight: 400; font-size: clamp(34px, 4.6vw, 52px); margin: 0 0 6px; letter-spacing: -.01em; }
.omw-lead { color: #6a6d66; margin: 0 0 26px; }
.omw .menucard { background: transparent; box-shadow: none; border: 0; max-width: none; padding: 0; margin: 0; }
.omw .menucard > .bookcard-head { display: none; }
.omw .bookcard-body { padding: 0; }
.omw .pm-sec { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); column-gap: 44px; margin-top: 40px; }
.omw .pm-sec > :not(.pm-item) { grid-column: 1 / -1; }
.omw .pm-sec > h2 { font-family: var(--bp-head); font-weight: 400; font-size: 30px; margin: 0 0 6px; }
.omw .pm-item { padding: 20px 0 18px; border-bottom: 1px solid rgba(0, 0, 0, .1); flex-direction: row-reverse; align-items: flex-start; background: transparent; }
.omw .pm-item img { width: 72px; height: 72px; border-radius: 6px; }
.omw .pm-top h3 { font-family: var(--bp-head); font-weight: 500; font-size: 19px; }
.omw .pm-price { font-weight: 700; white-space: nowrap; }
.omw .pm-body p { color: #5d6159; font-size: 15px; line-height: 1.55; }
.omw .pm-tabs { justify-content: flex-start; }
.omw .pm-legal { margin-top: 40px; }
.omw .row:has(.pm-book) { justify-content: flex-start !important; }
.omw .pm-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; grid-template-areas: "body img" "add add"; column-gap: 14px; }
.omw .pm-item > img { grid-area: img; }
.omw .pm-item > .pm-body { grid-area: body; }
.omw .pm-item > .pm-add { grid-area: add; margin-top: 10px; }
.omw .ordercard .notice { max-width: 760px; }
</style>
