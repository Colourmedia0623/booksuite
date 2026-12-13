<style>
  body { background: #fff; }
  .sheet { max-width: 1050px; margin: 20px auto; padding: 0 20px; color: #111; }
  .sheet h1 { font-size: 22px; margin: 0; }
  .sheet h2 { font-size: 17px; margin: 18px 0 6px; }
  .sheet .meta { color: #555; margin: 4px 0 16px; }
  .sheet table { width: 100%; border-collapse: collapse; font-size: 13px; }
  .sheet th, .sheet td { border-bottom: 1px solid #ccc; padding: 7px 6px; text-align: left; vertical-align: top; }
  .sheet th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #555; }
  .sheet .time { font-weight: 800; white-space: nowrap; }
  .sheet .health { color: #b3141f; font-weight: 800; }
  .sheet .tick { width: 22px; height: 22px; border: 1.5px solid #888; border-radius: 4px; }
  .sheet .num { text-align: right; white-space: nowrap; }
  .sheet .page { break-after: page; }
  .sheet .page:last-child { break-after: auto; }
  .noprint { margin-bottom: 14px; display: flex; gap: 8px; flex-wrap: wrap; }
  @media print { .noprint { display: none; } .sheet { margin: 0; max-width: none; } tr { break-inside: avoid; } }
</style>
