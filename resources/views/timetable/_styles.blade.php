<style>
    /* Timetable surface — shared by the manager, class schedule, editor and grid pages.
       Colours come from CSS variables so the global light/dark theme drives them. */
    .tt-wrap { --tt-ink:#1f2937; --tt-muted:#6b7280; --tt-line:#e5e7eb; --tt-bg:#f8fafc;
               --tt-surface:#ffffff; --tt-surface-2:#f8fafc; --tt-seg-bg:#eef2f7; --tt-row-line:#f1f5f9;
               --tt-accent:#2563eb; --tt-ok:#047857; --tt-danger:#b91c1c;
               --tt-chip-ok-bg:#d1fae5; --tt-chip-ok-ink:#065f46;
               --tt-chip-draft-bg:#f1f5f9; --tt-chip-draft-ink:#475569;
               color:var(--tt-ink); }
    .tt-wrap input, .tt-wrap select, .tt-wrap textarea, .tt-wrap button, .tt-wrap .btn { font-family:inherit; }
    .tt-head { display:flex; flex-wrap:wrap; gap:1rem; justify-content:space-between; align-items:flex-end; margin-bottom:1.25rem; }
    .tt-title { font-weight:700; font-size:1.7rem; letter-spacing:-.02em; margin:0; line-height:1.15; color:var(--tt-ink); }
    .tt-sub { color:var(--tt-muted); margin:.3rem 0 0; font-size:.9rem; }
    .tt-term { display:flex; align-items:center; gap:.5rem; }
    .tt-term label { font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--tt-muted); margin:0; }
    .tt-term select { border-radius:8px; border-color:var(--tt-line); min-width:120px; background:var(--tt-surface); color:var(--tt-ink); }
    .tt-seg { display:inline-flex; background:var(--tt-seg-bg); border-radius:10px; padding:4px; gap:2px; }
    .tt-seg a { padding:.42rem 1.1rem; border-radius:7px; font-weight:600; font-size:.88rem; color:var(--tt-muted); text-decoration:none; line-height:1.2; }
    .tt-seg a:hover { color:var(--tt-ink); }
    .tt-seg a.is-active { background:var(--tt-surface); color:var(--tt-accent); box-shadow:0 1px 3px rgba(15,23,42,.14); }
    .tt-panel { background:var(--tt-surface); border:1px solid var(--tt-line); border-radius:12px; box-shadow:0 1px 2px rgba(15,23,42,.04); margin-bottom:1.25rem; }
    .tt-panel-head { padding:.85rem 1.15rem; border-bottom:1px solid var(--tt-line); display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; }
    .tt-panel-title { font-weight:700; font-size:.8rem; margin:0; letter-spacing:.06em; text-transform:uppercase; color:var(--tt-muted); }
    .tt-panel-body { padding:1.15rem; }
    .tt-label { font-size:.74rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--tt-muted); margin-bottom:.25rem; display:block; }
    .tt-field { margin-bottom:.9rem; }
    .tt-field .form-control { border-radius:8px; border-color:var(--tt-line); background:var(--tt-surface); color:var(--tt-ink); }
    .tt-field .form-control:focus { border-color:var(--tt-accent); box-shadow:0 0 0 .15rem rgba(37,99,235,.15); }
    .tt-btn { display:inline-flex; align-items:center; justify-content:center; gap:.35rem; border-radius:8px; font-weight:600; font-size:.85rem; padding:.48rem .95rem; border:1px solid transparent; cursor:pointer; line-height:1.2; }
    .tt-btn:disabled { opacity:.55; cursor:not-allowed; }
    .tt-btn-primary { background:var(--tt-accent); color:#fff; }
    .tt-btn-primary:hover:not(:disabled) { filter:brightness(.92); color:#fff; }
    .tt-btn-success { background:var(--tt-ok); color:#fff; }
    .tt-btn-success:hover:not(:disabled) { filter:brightness(.92); color:#fff; }
    .tt-btn-ghost { background:var(--tt-surface); border-color:var(--tt-line); color:var(--tt-ink); }
    .tt-btn-ghost:hover { background:var(--tt-surface-2); color:var(--tt-ink); }
    .tt-btn-danger { background:var(--tt-surface); border-color:#fecaca; color:var(--tt-danger); }
    .tt-btn-danger:hover { background:#fef2f2; color:var(--tt-danger); }
    .tt-btn-sm { padding:.32rem .65rem; font-size:.78rem; }
    .tt-chip { display:inline-flex; align-items:center; padding:.15rem .55rem; border-radius:999px; font-size:.73rem; font-weight:700; letter-spacing:.02em; }
    .tt-chip-ok { background:var(--tt-chip-ok-bg); color:var(--tt-chip-ok-ink); }
    .tt-chip-draft { background:var(--tt-chip-draft-bg); color:var(--tt-chip-draft-ink); }
    .tt-table { width:100%; margin:0; }
    .tt-table th { font-size:.7rem; text-transform:uppercase; letter-spacing:.06em; color:var(--tt-muted); border-bottom:1px solid var(--tt-line); padding:.65rem 1rem; font-weight:700; }
    .tt-table td { padding:.8rem 1rem; border-bottom:1px solid var(--tt-row-line); vertical-align:middle; font-size:.9rem; color:var(--tt-ink); }
    .tt-table tr:last-child td { border-bottom:0; }
    .tt-empty { padding:2rem 1rem; text-align:center; color:var(--tt-muted); font-size:.88rem; }
    .tt-empty strong { display:block; color:var(--tt-ink); font-size:1rem; margin-bottom:.2rem; }
    .tt-day { margin-bottom:1.15rem; }
    .tt-day-head { display:flex; align-items:baseline; gap:.55rem; margin:0 0 .45rem; }
    .tt-day-date { font-weight:700; font-size:.98rem; }
    .tt-day-name { font-size:.78rem; color:var(--tt-muted); text-transform:uppercase; letter-spacing:.05em; }
    .tt-paper { display:flex; flex-wrap:wrap; gap:.6rem 1.15rem; align-items:center; padding:.7rem 1rem; background:var(--tt-surface); border:1px solid var(--tt-line); border-radius:10px; margin-bottom:.5rem; }
    .tt-paper-time { font-variant-numeric:tabular-nums; font-weight:700; min-width:126px; color:var(--tt-accent); font-size:.88rem; }
    .tt-paper-duration { font-weight:400; color:var(--tt-muted); font-size:.76rem; display:block; }
    .tt-paper-sub { font-weight:600; min-width:150px; }
    .tt-paper-meta { color:var(--tt-muted); font-size:.83rem; }
    .tt-paper-actions { margin-left:auto; display:flex; gap:.4rem; }
    .tt-paper details { flex-basis:100%; border-top:1px dashed var(--tt-line); padding-top:.55rem; }
    .tt-paper summary { cursor:pointer; font-size:.78rem; color:var(--tt-muted); font-weight:600; outline:none; }
    .tt-paper summary:hover { color:var(--tt-accent); }
    .tt-rule { border:0; border-top:1px solid var(--tt-line); margin:.9rem 0; }

    /* List / Grid toggle */
    .tt-view-toggle { display:inline-flex; border:1px solid var(--tt-line); border-radius:8px; overflow:hidden; }
    .tt-view-toggle a { padding:.35rem .8rem; font-size:.78rem; font-weight:600; color:var(--tt-muted); text-decoration:none; background:var(--tt-surface); }
    .tt-view-toggle a.is-active { background:var(--tt-accent); color:#fff; }

    /* Calendar grids: rows x columns of dates */
    .tt-grid-wrap { overflow:auto; max-width:100%; border-radius:0 0 12px 12px; }
    table.tt-cal { border-collapse:separate; border-spacing:0; width:100%; font-size:.82rem; }
    table.tt-cal th, table.tt-cal td { border-right:1px solid var(--tt-line); border-bottom:1px solid var(--tt-line); padding:.5rem .6rem; vertical-align:top; }
    table.tt-cal thead th { position:sticky; top:0; z-index:1; background:var(--tt-surface-2); color:var(--tt-ink); font-weight:700; white-space:nowrap; font-size:.76rem; }
    table.tt-cal thead th:first-child { left:0; z-index:2; }
    table.tt-cal tbody th { position:sticky; left:0; z-index:1; background:var(--tt-surface-2); color:var(--tt-ink); font-weight:600; white-space:nowrap; min-width:128px; font-size:.8rem; }
    table.tt-cal td.tt-cell { min-width:150px; }
    table.tt-cal tr:last-child th, table.tt-cal tr:last-child td { border-bottom:0; }
    table.tt-cal th:last-child, table.tt-cal td:last-child { border-right:0; }
    .tt-cal-day { display:block; font-size:.66rem; font-weight:600; color:var(--tt-muted); text-transform:uppercase; letter-spacing:.05em; }
    .tt-cal-paper { display:block; padding:.32rem .5rem; border-radius:7px; background:var(--tt-surface-2); margin-bottom:.28rem; line-height:1.25; border-left:3px solid var(--tt-accent); }
    .tt-cal-paper:last-child { margin-bottom:0; }
    .tt-cal-time { font-variant-numeric:tabular-nums; font-weight:700; color:var(--tt-accent); font-size:.74rem; display:block; }
    .tt-cal-sub { font-weight:600; color:var(--tt-ink); }
    .tt-cal-meta { color:var(--tt-muted); font-size:.71rem; display:block; }
    .tt-cal-empty { color:var(--tt-muted); font-size:.75rem; }

    @media (max-width:576px) { .tt-paper-actions { margin-left:0; } .tt-seg { width:100%; } .tt-seg a { flex:1; text-align:center; } }
    @media print {
        .tt-no-print { display:none !important; }
        table.tt-cal thead th, table.tt-cal tbody th { position:static; }
        .tt-panel { box-shadow:none; }
        .tt-grid-wrap { overflow:visible; }
    }
</style>
