<style>
    .bm-grid { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(0,1fr); gap:0 24px; align-items:start; } .bm-grid > * { min-width:0; }
    .bm-grid .table-card { margin-bottom:24px; border-radius:16px; }
    .bm-card { padding:24px; margin-bottom:24px; }
    .bm-card h3, .bm-title { font-size:16px; font-weight:700; margin-bottom:16px; color:var(--text-main); }
    .bm-card > h3 { padding-bottom:12px; border-bottom:1px solid var(--border-color); }
    .bm-title { padding:20px 24px 0; }
    .bm-rows { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:16px 24px; margin:0; }
    .bm-row dt { margin-bottom:4px; font-size:12px; color:var(--text-muted); } .bm-row dd { margin:0; font-size:14px; font-weight:500; line-height:1.55; color:var(--text-main); overflow-wrap:anywhere; }
    .bm-form { display:grid; gap:16px; }
    .bm-form fieldset { border:0; padding:0; margin:0; min-width:0; }
    .bm-print-only { display:none; }
    .bm-num { text-align:right !important; white-space:nowrap; }
    @media (max-width:900px) { .bm-grid { grid-template-columns:1fr; } }
    @media (max-width:700px) { .bm-rows { grid-template-columns:1fr; } }
    @media print {
        @page { size:A4 landscape; margin:12mm; }
        .sidebar, .topbar, .footer, .page-head, .page-hero, .bm-no-print, .alert { display:none !important; }
        body, .main, .content, .table-card { background:#fff !important; box-shadow:none !important; color:#000 !important; }
        .content { padding:0 !important; } .bm-grid { display:block; } .table-wrap { overflow:visible !important; }
        .data-table { font-size:10px; width:100%; } .data-table th, .data-table td { border:1px solid #555 !important; padding:4px 6px !important; color:#000 !important; }
        .bm-card { padding:10px 14px; margin-bottom:10px; } .bm-title { padding:10px 14px 0; } .bm-card h3, .bm-title { font-size:12px; margin-bottom:8px; } .bm-rows { gap:0 24px; } .bm-row { display:grid; grid-template-columns:140px 1fr; gap:12px; margin-bottom:4px; } .bm-row dt, .bm-row dd { margin:0; font-size:11px; }
        .table-card { border-radius:0 !important; } .bm-row .badge { padding:0; background:none; color:#000; }
        .bm-print-only { display:block; }
        .bm-heading { text-align:center; margin-bottom:12px; font-size:13px; line-height:1.5; }
        .bm-sign { display:flex; justify-content:space-between; margin-top:16px; font-size:11px; text-align:center; break-inside:avoid; }
        .bm-sign div { width:240px; } .bm-sign span { display:block; margin-top:56px; border-top:1px solid #000; padding-top:3px; }
    }
</style>
