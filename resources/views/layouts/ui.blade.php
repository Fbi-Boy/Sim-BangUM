<style>
/* ================= UI KIT SIM-BU (dipakai semua halaman menu) ================= */
[hidden] { display: none !important; }

/* ---------- kepala halaman ---------- */
.page-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
.page-head h2 { font-size: 20px; font-weight: 700; letter-spacing: -.2px; color: var(--text-main); }
.page-head p { font-size: 13px; color: var(--text-muted); margin-top: 4px; }

/* ---------- kepala halaman menu (komponen page-hero): ukuran sama di semua menu, gambar diam ---------- */
.page-hero {
    position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; gap: 20px;
    min-height: 182px; margin-bottom: 20px; padding: 20px 32px; border-radius: 24px; color: #fff;
    background: linear-gradient(120deg, #172a6e 0%, #2150d8 55%, #3aa0f5 118%);
    box-shadow: 0 20px 42px rgba(30, 64, 175, .26);
}
.page-hero::before {
    content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .5;
    background-image: radial-gradient(rgba(255,255,255,.22) 1.2px, transparent 1.2px); background-size: 22px 22px;
    -webkit-mask-image: linear-gradient(100deg, #000 0, transparent 55%); mask-image: linear-gradient(100deg, #000 0, transparent 55%);
}
.page-hero::after {
    content: ''; position: absolute; width: 300px; height: 300px; right: -80px; top: -140px; border-radius: 50%; pointer-events: none;
    background: radial-gradient(circle, rgba(255,255,255,.2), transparent 68%);
}
.ph-text { position: relative; z-index: 2; display: flex; flex-direction: column; gap: 10px; min-width: 0; }
.ph-text h2 { font-size: 26px; line-height: 1.15; font-weight: 800; letter-spacing: -.4px; color: #fff; }
.ph-text p { max-width: 500px; font-size: 13.5px; line-height: 1.6; color: rgba(255,255,255,.84); }
.ph-pill {
    align-self: flex-start; display: inline-flex; align-items: center; gap: 8px; padding: 6px 13px; border-radius: 20px;
    background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.24); font-size: 12px; font-weight: 600;
}
.ph-pill i { width: 8px; height: 8px; border-radius: 50%; background: #fbbf24; }
.ph-scene {
    position: relative; z-index: 1; flex-shrink: 0; width: 360px; height: 130px; border-radius: 16px;
    background: linear-gradient(rgba(255,255,255,.1) 1px, transparent 1px) 0 0 / 24px 24px, linear-gradient(90deg, rgba(255,255,255,.1) 1px, transparent 1px) 0 0 / 24px 24px;
}
.ph-scene > svg { display: block; width: 100%; height: 100%; overflow: visible; }

/* tombol di atas latar biru */
.ph-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 2px; }
.ph-actions .ph-pill { align-self: center; }
.page-hero .ph-actions .sbtn { --b-h: 36px; --b-fs: 12.5px; --b-bg: #fff; --b-bg-h: #eaf1ff; --b-fg: #1d4ed8; --b-bd: transparent; --b-sh: none; --b-sh-h: none; }
.page-hero .ph-actions .sbtn-secondary, .page-hero .ph-actions .sbtn-success-soft { --b-bg: rgba(255,255,255,.16); --b-bg-h: rgba(255,255,255,.28); --b-fg: #fff; --b-bd: rgba(255,255,255,.3); }
.page-hero .ph-actions .btn-ghost { height: 36px; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.3); color: #fff; }
.page-hero .ph-actions .btn-ghost:hover { background: rgba(255,255,255,.28); color: #fff; }
.page-hero .ph-actions :focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
.page-hero .ph-actions .form-control { height: 36px; border-color: transparent; }

@media (max-width: 900px) { .ph-scene { display: none; } .page-hero { min-height: 0; padding: 24px; } .ph-text h2 { font-size: 22px; } }
@media print {
    .page-hero { min-height: 0; padding: 0; background: none; box-shadow: none; }
    .page-hero::before, .page-hero::after, .ph-scene, .ph-actions, .ph-pill { display: none; }
    .ph-text h2, .ph-text p { color: #111827; }
}

/* ---------- kartu statistik ---------- */
.stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 20px; }
.stat-card {
    display: flex; align-items: center; gap: 14px; padding: 16px 18px;
    background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px;
    transition: transform .2s, box-shadow .2s;
}
.stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(20,30,80,.08); }
.stat-ico { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; flex-shrink: 0; }
.stat-ico svg { width: 22px; height: 22px; }
.stat-ico.blue  { background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
.stat-ico.red   { background: rgba(239,68,68,.12);  color: #dc2626; }
.stat-ico.amber { background: rgba(245,158,11,.15); color: #d97706; }
.stat-ico.green { background: rgba(16,185,129,.14); color: #059669; }
body.dark-mode .stat-ico.red   { color: #f87171; }
body.dark-mode .stat-ico.amber { color: #fbbf24; }
body.dark-mode .stat-ico.green { color: #34d399; }
.stat-val { font-size: 23px; font-weight: 700; line-height: 1.1; color: var(--text-main); }
.stat-lbl { font-size: 12px; color: var(--text-muted); margin-top: 3px; }
.stat-lbl small { opacity: .75; font-size: 10.5px; }

/* ---------- kartu tabel ---------- */
.table-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; overflow: hidden; margin-bottom: 16px; }
.table-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 16px 18px; border-bottom: 1px solid var(--border-color); }
.tb-search {
    flex: 1; min-width: 230px; max-width: 340px; height: 40px; display: flex; align-items: center; gap: 9px; padding: 0 12px;
    background: var(--bg-soft, #f3f6fd); border: 1px solid transparent; border-radius: 12px; color: var(--text-muted);
    transition: border-color .2s, box-shadow .2s;
}
.tb-search:focus-within { border-color: var(--accent, #2563eb); box-shadow: 0 0 0 3px var(--accent-soft, #eef3ff); }
.tb-search svg { width: 17px; height: 17px; flex-shrink: 0; }
.tb-search input, .tb-search input:focus {
    border: none; outline: none; box-shadow: none; background: transparent; padding: 0; max-width: none; width: 100%;
    font-size: 13px; color: var(--text-main); border-radius: 0;
}
.chips { display: flex; gap: 8px; flex-wrap: wrap; }
.chip {
    padding: 7px 14px; border-radius: 20px; border: 1px solid var(--border-color); background: transparent;
    color: var(--text-muted); font-size: 12px; font-weight: 500; cursor: pointer; transition: all .2s;
}
.chip:hover { background: var(--bg-hover); color: var(--text-main); }
.chip.on { background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); border-color: var(--accent, #2563eb); font-weight: 600; }

.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 13.5px; background: transparent; }
.data-table th {
    padding: 12px 18px; text-align: left; white-space: nowrap; font-size: 11px; font-weight: 600; letter-spacing: .8px;
    text-transform: uppercase; color: var(--text-muted); background: var(--table-header); border-bottom: 1px solid var(--border-color);
}
.data-table td { padding: 14px 18px; vertical-align: middle; color: var(--text-main); background: transparent; border-bottom: 1px solid var(--border-color); }
.data-table tbody tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover td { background: var(--bg-hover); }
.data-table tr[data-href] { cursor: pointer; }
.data-table .col-action { text-align: right; white-space: nowrap; }

.cell-main { display: flex; flex-direction: column; gap: 3px; min-width: 220px; max-width: 380px; }
.cell-title { font-weight: 600; line-height: 1.35; color: var(--text-main); }
.cell-sub { font-size: 12px; line-height: 1.4; color: var(--text-muted); }

.person { display: flex; align-items: center; gap: 10px; white-space: nowrap; }
.avatar-sm {
    width: 32px; height: 32px; border-radius: 10px; flex-shrink: 0; display: grid; place-items: center;
    font-size: 11.5px; font-weight: 700; letter-spacing: .4px; color: #fff; background: linear-gradient(135deg, #2433d6, #6aa0ff);
}

/* ---------- tabel 3 bagian: kepala (.th), isi (.table-wrap), paginasi (.sbp) menyatu dalam satu kartu ---------- */
.table-card:has(> .th) { overflow: visible; }
.table-card > .th { border-radius: 18px 18px 0 0; }
.table-card > .th + .table-wrap:last-child { border-radius: 0 0 18px 18px; }
.th { padding: 16px 18px; border-bottom: 1px solid var(--border-color); }
.th-top { display: flex; align-items: center; justify-content: space-between; gap: 12px 18px; flex-wrap: wrap; }
.th-tools { display: flex; align-items: center; gap: 10px; flex: 1 1 280px; min-width: 0; }
.th-search { flex: 1; max-width: 340px; min-width: 0; margin: 0; }
.th-search .tb-search { min-width: 0; }
.th-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.th-filter { position: relative; flex-shrink: 0; }
.th-filter summary {
    display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 14px; border-radius: 12px; cursor: pointer; list-style: none; user-select: none;
    background: var(--bg-soft, #f3f6fd); border: 1px solid transparent; font-size: 13px; font-weight: 600; color: var(--text-main); white-space: nowrap;
}
.th-filter summary::-webkit-details-marker { display: none; }
.th-filter summary svg { width: 16px; height: 16px; color: var(--text-muted); }
.th-filter summary:hover, .th-filter[open] summary { border-color: var(--accent, #2563eb); }
.th-filter summary.on { background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
.th-filter summary.on svg { color: inherit; }
.th-menu {
    position: absolute; left: 0; top: calc(100% + 8px); z-index: 40; width: 270px; max-height: 380px; overflow-y: auto; padding: 8px;
    background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 14px; box-shadow: 0 18px 40px rgba(20,30,80,.18);
}
.th-menu > a { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 11px; border-radius: 9px; font-size: 13px; color: var(--text-main); text-decoration: none; }
.th-menu > a:hover { background: var(--bg-hover); }
.th-menu > a.on { background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); font-weight: 600; }
.th-menu > a b { font-size: 12px; font-weight: 600; color: var(--text-muted); }
.th-menu form { display: grid; gap: 10px; padding: 8px; margin: 0; }
.th-menu > a + form { border-top: 1px solid var(--border-color); margin-top: 6px; }
.th-reset { text-align: center; font-size: 12.5px; font-weight: 600; color: var(--accent, #2563eb); text-decoration: none; }
@media (max-width: 600px) { .th-top { flex-direction: column; align-items: stretch; } .th-tools { flex: none; } .th-search { max-width: none; } .th-actions .sbtn { flex: 1 1 auto; } }
@media print { .th, .tt { display: none !important; } }
/* ---------- menu di atas tabel untuk halaman dengan lebih dari satu tabel ---------- */
.tt { display: flex; gap: 26px; margin: 0 4px 16px; border-bottom: 1px solid var(--border-color); overflow-x: auto; scrollbar-width: none; }
.tt::-webkit-scrollbar { display: none; }
.tt a { display: inline-flex; align-items: center; gap: 7px; padding: 10px 2px 11px; margin-bottom: -1px; border-bottom: 2.5px solid transparent; color: var(--text-muted); font-size: 14px; font-weight: 500; text-decoration: none; white-space: nowrap; transition: color .2s, border-color .2s; }
.tt a:hover { color: var(--text-main); }
.tt a.on { color: #2563eb; border-bottom-color: #2563eb; font-weight: 600; }
body.dark-mode .tt a.on { color: #60a5fa; border-bottom-color: #60a5fa; }
.tt b { font-size: 12px; font-weight: 600; opacity: .7; }

/* ---------- badge ---------- */
.badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 20px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
.badge svg { width: 12px; height: 12px; }
.badge .dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.badge-success { background: rgba(16,185,129,.13); color: #059669; }
.badge-info    { background: rgba(59,130,246,.13); color: #2563eb; }
.badge-warning { background: rgba(245,158,11,.16); color: #b45309; }
.badge-danger  { background: rgba(239,68,68,.13);  color: #dc2626; }
.badge-muted   { background: var(--bg-soft, #f3f6fd); color: var(--text-muted); }
body.dark-mode .badge-success { color: #34d399; }
body.dark-mode .badge-info    { color: #60a5fa; }
body.dark-mode .badge-warning { color: #fbbf24; }
body.dark-mode .badge-danger  { color: #f87171; }

/* ---------- tenggat ---------- */
.due { display: inline-flex; flex-direction: column; gap: 2px; white-space: nowrap; }
.due-date { display: inline-flex; align-items: center; gap: 6px; font-weight: 500; }
.due-date svg { width: 14px; height: 14px; opacity: .7; }
.due-note { font-size: 11px; color: var(--text-muted); padding-left: 20px; }
.due.soon    .due-date, .due.soon    .due-note { color: #d97706; }
.due.overdue .due-date, .due.overdue .due-note { color: #dc2626; font-weight: 600; }
body.dark-mode .due.soon    .due-date, body.dark-mode .due.soon    .due-note { color: #fbbf24; }
body.dark-mode .due.overdue .due-date, body.dark-mode .due.overdue .due-note { color: #f87171; }

/* ---------- tombol aksi ---------- */
.btn-open {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 10px; text-decoration: none;
    background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); font-size: 12.5px; font-weight: 600;
    transition: background .2s, color .2s;
}
.btn-open svg { width: 14px; height: 14px; transition: transform .2s; }
.btn-open:hover { background: #2563eb; color: #fff; }
.btn-open:hover svg { transform: translateX(3px); }

/* ---------- form & pesan ---------- */
.form-label { display: block; font-size: 12.5px; font-weight: 600; color: var(--text-main); margin-bottom: 6px; }
.form-control {
    width: 100%; padding: 11px 14px; background: var(--bg-soft, #f3f6fd); border: 1px solid var(--border-color);
    border-radius: 10px; color: var(--text-main); font-size: 13px; outline: none; transition: border-color .2s, box-shadow .2s;
}
.form-control:focus { border-color: var(--accent, #2563eb); box-shadow: 0 0 0 3px var(--accent-soft, #eef3ff); }
.alert { padding: 12px 16px; border-radius: 12px; font-size: 13px; line-height: 1.5; }
.alert-success { background: rgba(16,185,129,.13); color: #059669; }
.alert-error   { background: rgba(239,68,68,.13);  color: #dc2626; }
body.dark-mode .alert-success { color: #34d399; }
body.dark-mode .alert-error   { color: #f87171; }

/* ---------- halaman selain menu utama: detail, tambah, ubah (acuan: Detail Disposisi pegawai) ---------- */
.ph-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px; font-size: 13px; color: var(--text-muted); text-decoration: none; }
.ph-back:hover { color: var(--accent, #2563eb); }
.ph-back svg { width: 16px; height: 16px; }
.ph-title { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.ph-buttons { display: flex; gap: 8px; flex-wrap: wrap; }

.iv-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 24px; align-items: start; }
.iv-grid > *, .form-grid > * { min-width: 0; }
.iv-grid .table-card { margin-bottom: 24px; border-radius: 16px; }
.iv-grid .cell-main { min-width: 140px; }
.iv-card { padding: 24px; margin-bottom: 24px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,.02); }
.iv-card > h3, .iv-title, .form-grid > h3 { margin: 0 0 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color); font-size: 16px; font-weight: 700; color: var(--text-main); }
.iv-title { margin: 0; padding: 20px 24px 14px; border-bottom: 0; }
.iv-rows { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr)); gap: 16px; margin: 0; }
.iv-row { min-width: 0; }
.iv-row.wide { grid-column: 1 / -1; }
.iv-row dt { margin-bottom: 4px; font-size: 12px; color: var(--text-muted); }
.iv-row dd { margin: 0; font-size: 14px; font-weight: 500; line-height: 1.55; color: var(--text-main); overflow-wrap: anywhere; }
.iv-row.wide dd { white-space: pre-line; }
.iv-text { margin-bottom: 14px; font-size: 13px; line-height: 1.6; color: var(--text-muted); }
.iv-text:last-child { margin-bottom: 0; }
.iv-form { display: grid; gap: 16px; }
.iv-quote { padding: 18px 20px; border-left: 4px solid #3b82f6; border-radius: 12px; background: var(--bg-soft); font-size: 14px; font-style: italic; line-height: 1.6; color: var(--text-main); overflow-wrap: anywhere; }
.iv-list > div { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border-color); font-size: 13px; color: var(--text-main); }
.iv-list > div:last-child { border-bottom: 0; padding-bottom: 0; }

/* formulir tambah dan ubah */
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 20px; }
.form-grid > h3, .form-grid > .wide, .form-grid > .form-foot, .form-grid > div:has(> textarea), .form-grid > div:has(> input[type=file]) { grid-column: 1 / -1; }
.form-grid > h3 { margin-bottom: 0; } .form-grid > * + h3 { margin-top: 8px; }
.form-hint { display: block; margin-top: 6px; font-size: 11.5px; line-height: 1.5; color: var(--text-muted); }
.form-error { margin-top: 5px; font-size: 11.5px; color: #dc2626; }
.form-foot { display: flex; gap: 8px; flex-wrap: wrap; padding-top: 18px; border-top: 1px solid var(--border-color); }
@media (max-width: 900px) { .iv-grid { grid-template-columns: minmax(0, 1fr); gap: 0; } }
@media (max-width: 640px) { .form-grid { grid-template-columns: minmax(0, 1fr); } .iv-card { padding: 18px; } }

/* lampiran */
.at-list { display: flex; flex-direction: column; gap: 8px; }
.at-item { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 10px; background: var(--bg-soft); }
.at-item:hover { border-color: var(--accent); }
.at-ico { width: 38px; height: 38px; flex: none; display: grid; place-items: center; border-radius: 8px; background: rgba(59,130,246,.14); color: #2563eb; }
.at-ico.pdf { background: rgba(239,68,68,.13); color: #dc2626; }
.at-ico svg { width: 19px; height: 19px; }
.at-text { flex: 1; min-width: 0; }
.at-text b { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; font-weight: 600; color: var(--text-main); }
.at-text small { font-size: 11px; color: var(--text-muted); }

/* riwayat bergaya git: titik tersambung garis, yang terbaru di atas, cabang menjorok ke kanan */
.hs { position: relative; }
.hs-step { --in: calc(var(--d, 0) * 24px); position: relative; padding: 0 0 24px calc(32px + var(--in)); }
.hs-step:last-child { padding-bottom: 0; }
.hs-step::before { content: ''; position: absolute; z-index: 2; left: calc(4px + var(--in)); top: 3px; width: 12px; height: 12px; border-radius: 50%; background: var(--tone, var(--accent)); }
.hs-step:not(:last-child)::after { content: ''; position: absolute; left: 9px; top: 9px; bottom: -9px; width: 2px; background: var(--border-color); }
.hs-step:first-child::before { box-shadow: 0 0 0 4px color-mix(in srgb, var(--tone, var(--accent)) 22%, transparent); }
.hs-branch::after { top: 0 !important; }
.hs-branch > i { position: absolute; left: 10px; top: 12px; bottom: 2px; width: var(--in); border: solid color-mix(in srgb, var(--tone, var(--accent)) 45%, transparent); border-width: 0 2px 2px 0; border-radius: 0 0 12px 0; }
.hs-success { --tone: #10b981; } .hs-danger { --tone: #ef4444; } .hs-warning { --tone: #f59e0b; } .hs-muted { --tone: #9ca3af; }
.hs-time { margin-bottom: 3px; font-size: 11px; color: var(--text-muted); }
.hs-name { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 13px; font-weight: 700; color: var(--text-main); }
.hs-note { margin-top: 6px; padding: 8px 12px; border-radius: 8px; background: var(--bg-soft); font-size: 13px; line-height: 1.5; color: var(--text-main); overflow-wrap: anywhere; white-space: pre-line; }

/* ---------- keadaan kosong ---------- */
.empty-state { text-align: center; padding: 56px 20px; }
.empty-ico { width: 70px; height: 70px; border-radius: 22px; margin: 0 auto 16px; display: grid; place-items: center; background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
.empty-ico svg { width: 30px; height: 30px; }
.empty-state h3 { font-size: 15px; font-weight: 600; color: var(--text-main); }
.empty-state p { font-size: 13px; color: var(--text-muted); margin-top: 6px; }

/* ---------- footer tabel ---------- */
.table-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 14px 18px; border-top: 1px solid var(--border-color); }
.foot-info { font-size: 12.5px; color: var(--text-muted); }
.pager-list { display: flex; gap: 6px; list-style: none; }
.pager-list a, .pager-list span {
    min-width: 34px; height: 34px; padding: 0 10px; display: grid; place-items: center; border-radius: 10px;
    font-size: 12.5px; font-weight: 500; text-decoration: none; color: var(--text-muted); border: 1px solid var(--border-color); transition: all .2s;
}
.pager-list a:hover { background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); border-color: transparent; }
.pager-list .active span { background: #2563eb; color: #fff; border-color: #2563eb; }
body.dark-mode .pager-list .active span { background: #60a5fa; border-color: #60a5fa; color: #0f172a; }
.pager-list .disabled span { opacity: .4; }
.pager-list .dots span { border: none; }
.pager-list svg { width: 14px; height: 14px; }

@media (max-width: 720px) {
    .table-toolbar { padding: 14px; }
    .tb-search { max-width: none; }
    .data-table th, .data-table td { padding: 12px 14px; }
}
</style>
@include('partials.ui-extras')
