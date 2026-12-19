@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<style>
    /* =====================================================
       LAYOUT: panel kanan menempel penuh dari TOPBAR sampai FOOTER
       (topbar 68px + footer ±50px = 118px)
       Panel kanan bisa ditutup (tombol di panel) dan dibuka lagi (tab di tepi kanan)
       ===================================================== */
    .dash-grid {
        position: relative;
        display: grid; grid-template-columns: 1fr 360px; align-items: start; gap: 0;
        margin: -24px -28px;
    }
    .dash-grid.panel-closed { grid-template-columns: minmax(0, 1fr); }
    .dash-grid.panel-closed .right-side { display: none; }
    /* kiri mengikuti scroll halaman (footer baru muncul di ujung bawah halaman);
       kanan menempel di bawah topbar dan punya scroll sendiri */
    .left-side { min-width: 0; }
    .right-side { position: sticky; top: 68px; align-self: start; height: calc(100vh - 68px); height: calc(100dvh - 68px); min-width: 0; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: transparent transparent; }
    .right-side:hover { scrollbar-color: var(--border-color) transparent; }
    .right-side::-webkit-scrollbar { width: 6px; }
    .right-side::-webkit-scrollbar-track { background: transparent; }
    .right-side::-webkit-scrollbar-thumb { background: transparent; border-radius: 6px; }
    .right-side:hover::-webkit-scrollbar-thumb { background: var(--border-color); }
    .left-side { padding: 24px 28px 30px; scroll-behavior: smooth; }

    /* kalau ada alert flash di atas dashboard */
    .alert ~ .dash-grid { margin-top: 0; }
    .alert ~ .dash-grid .right-side { position: static; height: auto; overflow: visible; }

    .section-header { display: flex; justify-content: space-between; align-items: center; margin: 26px 0 12px; }
    .section-title { font-size: 15px; font-weight: 600; color: var(--text-main); }
    .section-sub { font-size: 11.5px; color: var(--text-muted); margin-top: 2px; }
    .btn-view { padding: 6px 14px; border-radius: 8px; border: none; background: var(--accent-soft); color: var(--accent); font-size: 11.5px; font-weight: 600; text-decoration: none; cursor: pointer; font-family: inherit; }
    .btn-view:hover { background: var(--accent); color: #fff; }

    /* tab pembuka panel (muncul saat panel ditutup) */
    .panel-open-btn { display: none; position: fixed; right: 0; top: 164px; z-index: 40; width: 34px; height: 46px; place-items: center; border: 1px solid var(--border-color); border-right: none; border-radius: 14px 0 0 14px; background: var(--bg-card); color: var(--accent); cursor: pointer; box-shadow: -6px 8px 18px rgba(37,99,235,.14); transition: width .15s, background .15s; }
    .panel-open-btn:hover { width: 40px; background: var(--accent-soft); }
    .panel-open-btn svg { width: 17px; height: 17px; }
    .dash-grid.panel-closed .panel-open-btn { display: grid; }
    .panel-open-btn .notif-dot { top: 8px; right: auto; left: 7px; }

    /* === BANNER === */
    .banner {
        position: relative; overflow: hidden; border-radius: 24px; padding: 30px 34px 26px; color: #fff;
        background:
            radial-gradient(circle at 85% 15%, rgba(167,139,250,.55) 0, transparent 45%),
            radial-gradient(circle at 10% 110%, rgba(56,189,248,.45) 0, transparent 50%),
            linear-gradient(135deg, #2563eb 0%, #4338ca 100%);
        box-shadow: 0 18px 36px rgba(37, 99, 235, .32);
    }
    .banner::before { content: ''; position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,.16) 1.2px, transparent 1.2px); background-size: 20px 20px; opacity: .55; -webkit-mask-image: linear-gradient(90deg, transparent 35%, #000 100%); mask-image: linear-gradient(90deg, transparent 35%, #000 100%); }
    .banner-body { position: relative; z-index: 2; display: flex; justify-content: space-between; align-items: center; gap: 20px; }
    .banner-text { max-width: 58%; }
    .banner-tag { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: rgba(255,255,255,.18); font-size: 11px; font-weight: 500; margin-bottom: 12px; }
    .banner-tag i { width: 6px; height: 6px; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 3px rgba(52,211,153,.35); }
    .banner-text h1 { font-size: 28px; font-weight: 700; line-height: 1.2; margin-bottom: 8px; letter-spacing: -.3px; }
    .banner-text p { font-size: 12.5px; opacity: .92; line-height: 1.65; margin-bottom: 18px; }
    .banner-btn { display: inline-flex; align-items: center; gap: 8px; background: #fff; color: #2563eb; padding: 9px 18px; border: none; border-radius: 10px; font-size: 12px; font-weight: 600; text-decoration: none; cursor: pointer; font-family: inherit; box-shadow: 0 8px 18px rgba(0,0,0,.15); transition: transform .2s; }
    .banner-btn:hover { transform: translateY(-2px); }
    /* Satu-satunya animasi di dashboard: satu file gambar 3D yang sudah jadi (dirender lebih dulu),
       jadi browser hanya memutarnya. Pengguna yang mematikan animasi mendapat gambar diam. */
    .banner-art { flex: 0 0 250px; height: 170px; position: relative; }
    .banner-art img { position: absolute; right: 0; bottom: -18px; width: 248px; height: auto; display: block; }

    .banner-stats { position: relative; z-index: 2; display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 22px; }
    .stat-chip { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 14px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); color: #fff; text-align: left; cursor: pointer; font-family: inherit; transition: background .2s, transform .2s; }
    .stat-chip:hover { background: rgba(255,255,255,.26); transform: translateY(-2px); }
    .stat-chip.on { background: rgba(255,255,255,.3); border-color: rgba(255,255,255,.7); }
    .stat-ic { width: 34px; height: 34px; border-radius: 10px; background: rgba(255,255,255,.22); display: grid; place-items: center; flex-shrink: 0; }
    .stat-ic svg { width: 17px; height: 17px; }
    .stat-chip b { display: block; font-size: 19px; line-height: 1.1; font-weight: 700; }
    .stat-chip span { font-size: 10.5px; opacity: .88; }

    /* === SEARCH === */
    .search-wrap { position: relative; margin: 18px 0 0; }
    .search-input {
        width: 100%; max-width: none; padding: 14px 90px 14px 48px; border: 1px solid var(--border-color); border-radius: 14px;
        background: var(--bg-card); color: var(--text-main); font-size: 13px; outline: none; box-shadow: 0 6px 18px rgba(37,99,235,.06);
        transition: border-color .2s, box-shadow .2s;
    }
    .search-input:focus { border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(59,130,246,.14); }
    .search-wrap .s-ic { position: absolute; left: 17px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: var(--accent); }
    .search-wrap kbd { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-family: inherit; font-size: 10.5px; color: var(--text-muted); background: var(--bg-soft); border: 1px solid var(--border-color); padding: 3px 8px; border-radius: 6px; }
    .empty-note { display: none; font-size: 12.5px; color: var(--text-muted); padding: 14px 4px; }

    /* === AKSES CEPAT === */
    .scroll-controls { display: flex; gap: 6px; }
    .btn-scroll { width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-muted); cursor: pointer; font-weight: bold; font-family: inherit; }
    .btn-scroll:hover:not(:disabled) { background: var(--accent); color: #fff; border-color: var(--accent); }
    .btn-scroll:disabled { opacity: .4; cursor: default; }
    .quick-scroll-container { display: flex; gap: 14px; overflow-x: auto; scroll-behavior: smooth; padding: 6px 2px 14px; scrollbar-width: none; }
    .quick-scroll-container::-webkit-scrollbar { display: none; }
    .quick-card {
        position: relative; flex: 0 0 148px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px;
        padding: 16px; text-decoration: none; display: flex; flex-direction: column; overflow: hidden;
        transition: transform .22s, box-shadow .22s, border-color .22s;
    }
    .quick-card::after { content: ''; position: absolute; right: -22px; top: -22px; width: 80px; height: 80px; border-radius: 50%; background: var(--tint); opacity: .12; transition: transform .3s; }
    .quick-card:hover { transform: translateY(-5px); box-shadow: 0 14px 28px rgba(37,99,235,.14); border-color: var(--tint); }
    .quick-card:hover::after { transform: scale(1.6); }
    .quick-icon { width: 42px; height: 42px; border-radius: 13px; display: grid; place-items: center; margin-bottom: 14px; color: #fff; background: var(--tint); box-shadow: 0 8px 16px color-mix(in srgb, var(--tint) 40%, transparent); }
    .quick-icon svg { width: 20px; height: 20px; }
    .qc-1 { --tint: #2563eb; } .qc-2 { --tint: #f97316; } .qc-3 { --tint: #d946ef; } .qc-4 { --tint: #10b981; } .qc-5 { --tint: #ef4444; }
    .quick-card strong { font-size: 13px; color: var(--text-main); margin-bottom: 2px; }
    .quick-card small { font-size: 11px; color: var(--text-muted); }

    /* === KARTU DATA (KPI): selalu 4 kolom, mengecil mengikuti lebar area kiri (panel kanan terbuka/tertutup) === */
    .cq { container-type: inline-size; }
    .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    @container (max-width: 540px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .kpi { position: relative; overflow: hidden; min-width: 0; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 14px 14px 8px; display: flex; flex-direction: column; }
    .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 10px; }
    .kpi-ic { width: 30px; height: 30px; flex: none; border-radius: 10px; display: grid; place-items: center; color: #fff; background: var(--tint); box-shadow: 0 6px 12px color-mix(in srgb, var(--tint) 35%, transparent); }
    .kpi-ic svg { width: 15px; height: 15px; }
    .kpi-delta { font-size: 10.5px; font-weight: 600; padding: 3px 8px; border-radius: 20px; white-space: nowrap; }
    .kpi-delta.up { color: #059669; background: rgba(16,185,129,.14); }
    .kpi-delta.down { color: #dc2626; background: rgba(239,68,68,.14); }
    .kpi-val { font-size: 22px; font-weight: 700; line-height: 1.1; color: var(--text-main); letter-spacing: -.3px; white-space: nowrap; }
    .kpi-val small { font-size: 12px; font-weight: 500; color: var(--text-muted); letter-spacing: 0; }
    .kpi-lbl { margin-top: 5px; font-size: 11.5px; font-weight: 600; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kpi-sub { font-size: 10.5px; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kpi .spark { display: block; width: calc(100% + 28px); margin: 6px -14px 0; height: 30px; }
    .kpi .spark path { vector-effect: non-scaling-stroke; }

    /* === CHART STATISTIK: kartu gelap dengan dekorasi === */
    .cdl-card { position: relative; border-radius: 22px; padding: 20px 20px 16px; color: #e8ecff; background: linear-gradient(155deg, #0c1445 0%, #1b1b72 52%, #2d2a8f 100%); box-shadow: 0 20px 40px rgba(30,41,140,.28); }
    .cdl-card::before { content: ''; position: absolute; left: 24px; right: 24px; top: 0; height: 2px; border-radius: 2px; background: linear-gradient(90deg, transparent, #38bdf8, #a78bfa, #f472b6, transparent); }
    .cdl-deco { position: absolute; inset: 0; border-radius: inherit; overflow: hidden; pointer-events: none; }
    .cdl-deco .g1 { position: absolute; width: 270px; height: 270px; right: -80px; top: -100px; border-radius: 50%; background: radial-gradient(circle, rgba(56,189,248,.38), transparent 65%); }
    .cdl-deco .g2 { position: absolute; width: 300px; height: 300px; left: -100px; bottom: -130px; border-radius: 50%; background: radial-gradient(circle, rgba(167,139,250,.42), transparent 65%); }
    .cdl-deco .dots { position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,.14) 1.1px, transparent 1.1px); background-size: 18px 18px; -webkit-mask-image: linear-gradient(200deg, #000 0%, transparent 55%); mask-image: linear-gradient(200deg, #000 0%, transparent 55%); }
    .cdl-deco .rings { position: absolute; right: -34px; top: -34px; width: 220px; height: 220px; opacity: .55; }
    .cdl-in { position: relative; z-index: 1; }

    .cdl-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 6px; }
    .cdl-name { display: flex; align-items: center; gap: 10px; font-size: 12px; color: rgba(232,236,255,.78); }
    .cdl-live { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 20px; background: rgba(52,211,153,.14); border: 1px solid rgba(52,211,153,.35); color: #6ee7b7; font-size: 10.5px; font-weight: 600; }
    .cdl-live i { width: 6px; height: 6px; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 3px rgba(52,211,153,.25); }
    .cdl-sum { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
    .cdl-sum b { font-size: 34px; font-weight: 700; line-height: 1; color: #fff; letter-spacing: -.6px; text-shadow: 0 0 24px rgba(125,180,255,.55); }
    .cdl-chg { font-size: 11.5px; font-weight: 600; padding: 3px 10px; border-radius: 20px; }
    .cdl-chg.up { color: #6ee7b7; background: rgba(52,211,153,.14); }
    .cdl-chg.down { color: #fda4af; background: rgba(251,113,133,.15); }

    /* dropdown berikon */
    .cdl-ctrl { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
    .dd { position: relative; }
    .dd-btn { display: flex; align-items: center; gap: 8px; height: 36px; padding: 0 10px 0 11px; border-radius: 12px; border: 1px solid rgba(255,255,255,.16); background: rgba(255,255,255,.08); color: #fff; font-size: 12px; font-weight: 600; cursor: pointer; transition: background .15s, border-color .15s; }
    .dd-btn:hover, .dd.open .dd-btn { background: rgba(255,255,255,.16); border-color: rgba(255,255,255,.34); }
    .dd-btn svg { width: 16px; height: 16px; flex: none; }
    .dd-btn .chev { width: 13px; height: 13px; opacity: .7; transition: transform .2s; }
    .dd.open .chev { transform: rotate(180deg); }
    .dd-menu { position: absolute; right: 0; top: calc(100% + 8px); min-width: 176px; padding: 6px; border-radius: 14px; background: #141a5a; border: 1px solid rgba(255,255,255,.16); box-shadow: 0 18px 40px rgba(2,6,40,.5); z-index: 30; display: none; }
    .dd.open .dd-menu { display: block; }
    .dd-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 10px; border: none; border-radius: 9px; background: none; color: #dbe2ff; font-size: 12.5px; font-weight: 500; text-align: left; cursor: pointer; font-family: inherit; }
    .dd-item:hover { background: rgba(255,255,255,.1); }
    .dd-item.on { background: rgba(96,165,250,.22); color: #fff; font-weight: 600; }
    .dd-item svg { width: 16px; height: 16px; flex: none; }
    .dd-item .ck { margin-left: auto; width: 14px; height: 14px; opacity: 0; color: #7dd3fc; }
    .dd-item.on .ck { opacity: 1; }
    .dd-num { min-width: 28px; height: 22px; padding: 0 6px; display: grid; place-items: center; border-radius: 7px; background: rgba(255,255,255,.14); font-weight: 700; font-size: 12px; }

    .cdl-wrap { position: relative; }
    .cdl-wrap svg { display: block; width: 100%; height: 290px; touch-action: pan-y; overflow: visible; }
    .cdl-wrap .cg { stroke: rgba(255,255,255,.1); stroke-width: 1; stroke-dasharray: 3 5; }
    .cdl-wrap .ct { fill: rgba(232,236,255,.62); font-size: 10px; font-family: inherit; }
    .cdl-wrap .cu rect { filter: drop-shadow(0 0 5px rgba(52,211,153,.5)); }
    .cdl-wrap .cd rect { filter: drop-shadow(0 0 5px rgba(251,113,133,.45)); }
    .cdl-wrap .cdl-line { filter: drop-shadow(0 0 6px rgba(125,180,255,.7)); }
    .cdl-tip { position: absolute; top: 8px; left: 0; display: none; z-index: 5; min-width: 156px; pointer-events: none; background: rgba(12,18,74,.92); border: 1px solid rgba(255,255,255,.18); border-radius: 12px; box-shadow: 0 14px 30px rgba(2,6,40,.5); backdrop-filter: blur(8px); padding: 10px 12px; font-size: 11.5px; color: #e8ecff; }
    .cdl-tip b { display: block; margin-bottom: 5px; font-size: 12px; color: #fff; }
    .cdl-tip div { display: flex; justify-content: space-between; gap: 16px; line-height: 1.75; }
    .cdl-tip span { color: rgba(232,236,255,.62); }

    .cdl-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 12px; }
    @container (max-width: 560px) { .cdl-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .cdl-stat { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 10px 12px; border-radius: 14px; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.1); }
    .cdl-stat .si { width: 28px; height: 28px; flex: none; border-radius: 9px; display: grid; place-items: center; background: var(--c); color: #fff; }
    .cdl-stat .si svg { width: 14px; height: 14px; }
    .cdl-stat b { display: block; font-size: 15px; line-height: 1.1; color: #fff; }
    .cdl-stat span { display: block; font-size: 10.5px; color: rgba(232,236,255,.65); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cdl-legend { display: flex; flex-wrap: wrap; gap: 8px 16px; font-size: 11px; color: rgba(232,236,255,.7); margin-top: 12px; }
    .cdl-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .cdl-legend i.ln { width: 14px; height: 3px; border-radius: 3px; vertical-align: 2px; }

    /* === TABEL === */
    .filter-row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 6px; }
    .f-chip { padding: 6px 14px; border-radius: 20px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-muted); font-size: 11.5px; font-weight: 500; cursor: pointer; font-family: inherit; transition: .15s; }
    .f-chip:hover { border-color: var(--accent); color: var(--accent); }
    .f-chip.on { background: var(--accent); border-color: var(--accent); color: #fff; }
    .table-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; padding: 10px 16px 16px; }
    .tbl { width: 100%; border-collapse: separate; border-spacing: 0 3px; background: transparent; }
    .tbl th { background: none; border: none; text-transform: none; font-size: 11.5px; font-weight: 500; color: var(--text-muted); padding: 10px 14px; }
    .tbl td { border: none; font-size: 12.5px; padding: 13px 14px; background: transparent; }
    .tbl tbody tr { cursor: pointer; }
    .tbl tbody td { transition: background-color .15s; }
    .tbl tbody tr:hover td { background: rgba(37,99,235,.07); }
    .tbl tbody tr td:first-child { border-radius: 10px 0 0 10px; font-weight: 500; }
    .tbl tbody tr td:last-child { border-radius: 0 10px 10px 0; text-align: right; }
    .tbl tbody tr.selected td { background: rgba(37,99,235,.14); }
    .dots { border: none; background: none; color: inherit; font-size: 18px; line-height: 1; cursor: pointer; padding: 2px 8px; border-radius: 6px; font-family: inherit; opacity: .7; }
    .dots:hover { opacity: 1; background: rgba(127,127,127,.18); }
    .st { display: inline-flex; align-items: center; gap: 8px; }
    .st i { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
    .tbl-empty { text-align: center; color: var(--text-muted); padding: 26px 0 !important; }
    .pagination { display: flex; justify-content: flex-end; gap: 6px; margin-top: 12px; }
    .page-btn { padding: 5px 11px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); cursor: pointer; font-size: 12px; font-family: inherit; }
    .page-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }

    /* =====================================================
       PANEL KANAN: menempel penuh (topbar -> footer), bukan kotak
       ===================================================== */
    .right-side { background: var(--bg-card); border-left: 1px solid var(--border-color); padding: 22px 26px 10px; }
    .r-sec { padding: 20px 0; border-top: 1px solid var(--border-color); }
    .kpi { text-decoration: none; }
    .kpi-delta.flat { color: var(--text-muted); background: var(--bg-soft); }
    .tl-body h5 a { color: inherit; text-decoration: none; }
    .tl-body h5 a:hover { color: var(--accent); }
    .av img { width: 100%; height: 100%; object-fit: cover; border-radius: inherit; display: block; }
    .page-btn:disabled { opacity: .4; cursor: default; }
    .r-sec:first-child { border-top: none; padding-top: 0; }
    .r-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .r-head .section-title { font-size: 14px; }

    .profile-mini { position: relative; display: flex; align-items: center; gap: 10px; }
    .avatar-ph { width: 46px; height: 46px; border-radius: 50%; background: linear-gradient(135deg, #2563eb, #7c3aed); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 14px; box-shadow: 0 0 0 4px var(--accent-soft); flex-shrink: 0; }
    .profile-mini .info { min-width: 0; flex: 1; }
    .profile-mini h4 { font-size: 14px; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .profile-mini p { font-size: 11px; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .notif, .panel-x { position: relative; width: 32px; height: 32px; min-width: 32px; padding: 0; border-radius: 9px; border: none; background: var(--bg-soft); display: grid; place-items: center; color: var(--accent); flex: 0 0 32px; cursor: pointer; }
    .notif:hover, .panel-x:hover { background: var(--accent-soft); }
    .notif svg, .panel-x svg { width: 15px; height: 15px; }
    .panel-x { color: var(--text-muted); }
    /* titik merah notifikasi: ukuran dikunci supaya selalu bulat (tidak gepeng) */
    .notif-dot { position: absolute; top: 4px; right: 4px; box-sizing: border-box; width: 10px; height: 10px; min-width: 10px; max-width: 10px; min-height: 10px; max-height: 10px; aspect-ratio: 1 / 1; padding: 0; margin: 0; border-radius: 50%; background: #ef4444; border: 2px solid var(--bg-card); font-size: 0; line-height: 0; flex: none; display: block; pointer-events: none; }
    /* popover notifikasi: position fixed agar tidak terpotong panel kanan */
    .notif-pop { position: fixed; z-index: 160; width: 320px; max-width: calc(100vw - 24px); max-height: calc(100vh - 24px); display: none; flex-direction: column; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; box-shadow: var(--shadow-pop); overflow: hidden; }
    .notif-pop.open { display: flex; }
    .np-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 8px 7px 12px; }
    .np-title { display: flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 600; color: var(--text-main); }
    .np-count { flex: none; white-space: nowrap; font-size: 10px; font-weight: 700; line-height: 1; background: #ef4444; color: #fff; padding: 3px 7px; border-radius: 6px; }
    .np-link { border: none; background: none; color: var(--accent); font-size: 11px; font-weight: 600; cursor: pointer; font-family: inherit; padding: 4px 6px; border-radius: 6px; }
    .np-link:hover { background: var(--accent-soft); }
    .np-search { display: flex; align-items: center; gap: 8px; height: 32px; margin: 0 10px 6px; padding: 0 10px; border-radius: 8px; background: var(--bg-soft); color: var(--text-muted); border: 1px solid transparent; }
    .np-search:focus-within { border-color: var(--accent); }
    .np-search svg { width: 14px; height: 14px; flex: none; }
    .np-search input { flex: 1; min-width: 0; border: none; outline: none; background: none; color: var(--text-main); font-size: 12px; }
    .np-list { overflow-y: auto; border-top: 1px solid var(--border-color); }
    .np-item { display: grid; grid-template-columns: 26px minmax(0, 1fr); gap: 9px; align-items: center; width: 100%; text-align: left; padding: 7px 12px; border: none; border-bottom: 1px solid var(--border-color); background: none; cursor: pointer; font-family: inherit; }
    .np-item:last-child { border-bottom: none; }
    .np-item:hover { background: var(--bg-hover); }
    .np-item.unread { background: var(--accent-soft); }
    .np-ic { width: 26px; height: 26px; border-radius: 7px; display: grid; place-items: center; color: #fff; }
    .np-ic svg { width: 13px; height: 13px; }
    .np-tx { min-width: 0; }
    .np-row { display: flex; align-items: baseline; gap: 8px; }
    .np-tx b { flex: 1; min-width: 0; font-size: 12px; font-weight: 500; color: var(--text-main); }
    .np-item.unread .np-tx b { font-weight: 600; }
    .np-tx small { flex: none; font-size: 10px; color: var(--text-muted); }
    .np-tx > span:last-child { display: block; font-size: 11px; color: var(--text-muted); }
    .np-tx b, .np-tx > span:last-child { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.45; }
    .np-empty { padding: 22px 16px; text-align: center; color: var(--text-muted); font-size: 12px; }
    .np-foot { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--border-color); padding: 6px 8px 6px 6px; }
    .np-pager { display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--text-muted); }
    .np-pager button { width: 24px; height: 24px; padding: 0; display: grid; place-items: center; border: 1px solid var(--border-color); border-radius: 6px; background: none; color: var(--text-main); cursor: pointer; }
    .np-pager button:disabled { opacity: .4; cursor: default; }
    .np-pager svg { width: 12px; height: 12px; }

    /* KALENDER 7 HARI: 5 kotak terlihat, sisanya digeser ke samping */
    .cal-month { font-size: 11.5px; color: var(--accent); font-weight: 600; background: var(--accent-soft); padding: 4px 12px; border-radius: 20px; }
    .cal-wrap { position: relative; }
    .calendar-row { position: relative; display: flex; gap: 6px; overflow-x: auto; scroll-snap-type: x proximity; scrollbar-width: none; -ms-overflow-style: none; padding: 2px 0 6px; }
    .calendar-row::-webkit-scrollbar { display: none; }
    .cal-item { flex: 0 0 calc((100% - 24px) / 5); scroll-snap-align: start; text-align: center; padding: 8px 0; border-radius: 14px; border: none; background: none; cursor: pointer; font-family: inherit; transition: background .2s; }
    .cal-item:hover { background: var(--accent-soft); }
    .cal-day { font-size: 10.5px; color: var(--text-muted); }
    .cal-date { font-size: 15px; font-weight: 700; color: var(--text-main); margin-top: 2px; }
    .cal-item.weekend .cal-day { color: #ef4444; }
    .cal-item.today .cal-date::after { content: ''; display: block; width: 4px; height: 4px; border-radius: 50%; background: #2563eb; margin: 3px auto 0; }
    .cal-item.active { background: linear-gradient(160deg, #3b82f6, #2563eb); box-shadow: 0 10px 18px rgba(37,99,235,.35); }
    .cal-item.active .cal-day, .cal-item.active .cal-date { color: #fff; }
    .cal-item.active.today .cal-date::after { background: #fff; }
    .cal-nav { display: none; position: absolute; top: 50%; transform: translateY(-58%); z-index: 3; width: 24px; height: 24px; padding: 0; place-items: center; border-radius: 50%; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--accent); cursor: pointer; box-shadow: 0 4px 10px rgba(15,23,42,.14); }
    .cal-nav svg { width: 12px; height: 12px; }
    .cal-nav.l { left: -8px; }
    .cal-nav.r { right: -8px; }
    .cal-nav.show { display: grid; }
    .cal-nav:hover { background: var(--accent); color: #fff; }

    /* TIMELINE v2: kolom jam | rel | konten */
    .sch-sub { font-size: 11px; color: var(--text-muted); margin-top: 2px; }
    .timeline { display: flex; flex-direction: column; }
    .tl-item { display: grid; grid-template-columns: 42px 16px minmax(0, 1fr); column-gap: 12px; }

    .tl-time { line-height: 16px; text-align: right; }
    .tl-time b { display: block; font-size: 12.5px; font-weight: 700; color: var(--text-main); letter-spacing: .2px; }
    .tl-time small { display: block; font-size: 9.5px; color: var(--text-muted); margin-top: 1px; }

    .tl-rail { position: relative; }
    .tl-dot { position: absolute; left: 0; top: 0; width: 16px; height: 16px; border-radius: 50%; display: grid; place-items: center; background: var(--bg-card); border: 2px solid var(--dot); color: #fff; z-index: 1; box-sizing: border-box; }
    .tl-dot svg { width: 9px; height: 9px; }
    .tl-rail::after { content: ''; position: absolute; left: 7px; top: 22px; bottom: 4px; width: 2px; border-radius: 2px; background: var(--border-color); }
    .tl-item:last-child .tl-rail::after { display: none; }

    .tl-body { min-width: 0; padding-bottom: 20px; }
    .tl-item:last-child .tl-body { padding-bottom: 0; }
    .tl-body h5 { font-size: 13px; line-height: 16px; font-weight: 600; color: var(--text-main); margin: 0 0 6px; overflow-wrap: anywhere; }
    .tl-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 8px; }
    .tl-place { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: var(--text-muted); min-width: 0; overflow-wrap: anywhere; }
    .tl-place svg { width: 11px; height: 11px; flex-shrink: 0; }
    .tl-tag { font-size: 10px; font-weight: 600; padding: 2px 9px; border-radius: 20px; color: var(--dot); background: color-mix(in srgb, var(--dot) 14%, transparent); white-space: nowrap; }
    .tl-live { font-size: 10px; font-weight: 600; padding: 2px 9px; border-radius: 20px; color: #fff; background: var(--dot); white-space: nowrap; }

    /* selesai */
    .tl-item.done .tl-dot { background: var(--dot); }
    .tl-item.done .tl-rail::after { background: color-mix(in srgb, var(--dot) 55%, transparent); }
    .tl-item.done .tl-time b, .tl-item.done .tl-body h5 { color: var(--text-muted); }
    .tl-item.done .tl-tag { color: var(--text-muted); background: var(--bg-soft); }

    /* sedang berlangsung */
    .tl-item.now .tl-dot { background: var(--dot); box-shadow: 0 0 0 4px color-mix(in srgb, var(--dot) 25%, transparent); }
    .tl-item.now .tl-dot::after { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #fff; }
    .tl-empty { font-size: 12px; color: var(--text-muted); padding: 6px 0; }

    /* HUBUNGI (semua role, berpaginasi) */
    .row-item { display: flex; align-items: center; gap: 12px; padding: 9px 0; }
    .row-item .av { width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center; color: #fff; font-size: 11.5px; font-weight: 700; flex-shrink: 0; }
    .row-item .tx { flex: 1; min-width: 0; }
    .row-item h5 { font-size: 12.5px; color: var(--text-main); font-weight: 600; }
    .row-item p { font-size: 10.5px; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wa-btn { width: 30px; height: 30px; border-radius: 50%; background: var(--accent-soft); color: var(--accent); display: grid; place-items: center; text-decoration: none; transition: .2s; flex-shrink: 0; }
    .wa-btn:hover { background: #10b981; color: #fff; }
    .wa-btn svg { width: 14px; height: 14px; }
    .c-pag { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 8px; padding-top: 10px; border-top: 1px dashed var(--border-color); }
    .c-pag span { font-size: 11px; color: var(--text-muted); }

    /* PENGGUNA BARU */
    .train-wrap { display: flex; gap: 14px; overflow-x: auto; scroll-behavior: smooth; scrollbar-width: none; padding-bottom: 6px; }
    .train-wrap::-webkit-scrollbar { display: none; }
    .user-card { flex: 0 0 118px; text-align: center; padding: 4px 0; }
    .user-card .av { width: 54px; height: 54px; border-radius: 50%; color: #fff; display: grid; place-items: center; margin: 0 auto 8px; font-weight: 700; font-size: 14px; box-shadow: 0 0 0 4px var(--accent-soft); }
    .user-card h5 { font-size: 12px; color: var(--text-main); font-weight: 600; line-height: 1.25; }
    .user-card p { font-size: 10.5px; color: var(--text-muted); margin-bottom: 10px; }
    .btn-detail { width: 100%; padding: 6px 0; border: none; border-radius: 8px; background: var(--accent); color: #fff; font-size: 11px; font-weight: 600; cursor: pointer; font-family: inherit; transition: background .2s, transform .15s; }
    .btn-detail:hover { background: #1d4ed8; transform: translateY(-1px); }

    /* MODAL, MENU, TOAST */
    .modal-ov { position: fixed; inset: 0; z-index: 200; background: rgba(15,23,42,.55); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 20px; }
    .modal-ov.open { display: flex; }
    .modal-box { width: 100%; max-width: 420px; background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-pop); }
    .m-top { display: flex; align-items: center; gap: 14px; margin-bottom: 16px; }
    .m-top .av { width: 56px; height: 56px; border-radius: 50%; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 16px; flex-shrink: 0; }
    .m-top h3 { font-size: 16px; color: var(--text-main); }
    .m-top p { font-size: 12px; color: var(--text-muted); }
    .m-row { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; border-top: 1px solid var(--border-color); font-size: 12.5px; }
    .m-row span { color: var(--text-muted); }
    .m-row b { color: var(--text-main); font-weight: 600; text-align: right; }
    .m-note { font-size: 12.5px; color: var(--text-muted); line-height: 1.6; margin-bottom: 8px; }
    .m-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
    .m-btn { padding: 9px 18px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); font-size: 12.5px; font-weight: 500; cursor: pointer; font-family: inherit; text-decoration: none; }
    .m-btn.primary { background: #2563eb; border-color: #2563eb; color: #fff; }

    .row-menu { position: fixed; z-index: 150; min-width: 170px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; box-shadow: var(--shadow-pop); padding: 6px; display: none; }
    .row-menu.open { display: block; }
    .row-menu button { display: block; width: 100%; text-align: left; padding: 9px 12px; border: none; background: none; border-radius: 8px; font-size: 12.5px; color: var(--text-main); cursor: pointer; font-family: inherit; }
    .row-menu button:hover { background: var(--bg-hover); }

    .toast { position: fixed; left: 50%; bottom: 28px; transform: translate(-50%, 20px); background: #111827; color: #fff; padding: 10px 18px; border-radius: 10px; font-size: 12.5px; opacity: 0; pointer-events: none; transition: .25s; z-index: 300; }
    .toast.show { opacity: 1; transform: translate(-50%, 0); }

    button:focus-visible, a:focus-visible, .search-input:focus-visible { outline: 2px solid #3b82f6; outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) {
        .quick-card, .stat-chip, .btn-detail { transition: none !important; }
    }

    @media (max-width: 1024px) {
        .dash-grid { grid-template-columns: minmax(0, 1fr); margin: 0; }
        .right-side { position: static; height: auto; overflow: visible; }
        .left-side { padding: 0 0 10px; }
        .right-side { border: 1px solid var(--border-color); border-radius: 20px; margin-top: 20px; }
        .banner-art { display: none; }
        .banner-text { max-width: 100%; }
        .panel-open-btn { top: 84px; }
    }
    @media (max-width: 600px) { .banner-stats { grid-template-columns: 1fr; } }
</style>

@php
    $u = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    $initials = mb_strtoupper(collect(preg_split('/\s+/', trim($u->name)))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->join(''));
    $waIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>';
    $icons = \App\Support\RoleDashboard::ICONS;
    $todayIdx = now()->dayOfWeekIso - 1; // 0 = Senin ... 6 = Minggu
    $dayNames = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
@endphp

<div class="dash-grid" id="dashGrid">

    <!-- tab pembuka panel kanan -->
    <button type="button" class="panel-open-btn" id="panelOpen" aria-label="Buka panel samping" title="Buka panel samping">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg>
        <span class="notif-dot" id="panelOpenDot" style="display:none"></span>
    </button>

    <!-- ================= KIRI ================= -->
    <div class="left-side" id="leftSide">

        <!-- BANNER -->
        <div class="banner">
            <div class="banner-body">
                <div class="banner-text">
                    <div class="banner-tag"><i></i> SIM-BU · {{ $dash['role'] }}</div>
                    <h1>{{ $greeting }}, {{ explode(' ', $u->name)[0] }}! 👋</h1>

                    <p>{{ $dash['banner']['text'] }}</p>
                    <a href="{{ $dash['banner']['url'] }}" class="banner-btn">{{ $dash['banner']['label'] }}
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>

                <!-- ANIMASI 3D: satu file per role, lihat RoleDashboard::ROLES -->
                <div class="banner-art" aria-hidden="true">
                    <picture>
                        <source media="(prefers-reduced-motion: reduce)" srcset="{{ asset('images/dashboard/'.$dash['art'].'-diam.webp') }}">
                        <img src="{{ asset('images/dashboard/'.$dash['art'].'.webp') }}" width="440" height="384" alt="" loading="lazy" decoding="async">
                    </picture>
                </div>
            </div>

            <!-- chip statistik: klik = filter tabel -->
            <div class="banner-stats">
                @foreach($dash['table']['groups'] as $i => $group)
                    <button type="button" class="stat-chip" data-filter="{{ $group['name'] }}">
                        <div class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$group['icon']] !!}</svg></div>
                        <div><b id="cnt-{{ $i }}">0</b><span>{{ $group['name'] }}</span></div>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- SEARCH DI BAWAH BANNER -->
        <div class="search-wrap">
            <svg class="s-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="searchQuick" class="search-input" placeholder="Cari fitur... (Enter untuk membuka)" autocomplete="off">
            <kbd>Ctrl K</kbd>
        </div>

        <!-- AKSES CEPAT -->
        <div class="section-header">
            <div class="section-title">Akses Cepat</div>
            <div class="scroll-controls">
                <button type="button" class="btn-scroll" onclick="scrollBox('quickScroll', -200)">&lt;</button>
                <button type="button" class="btn-scroll" onclick="scrollBox('quickScroll', 200)">&gt;</button>
            </div>
        </div>

        <div class="quick-scroll-container" id="quickScroll">
            @foreach($dash['menus'] as $menu)
                <a href="{{ $menu['url'] }}" class="quick-card qc-{{ $loop->index % 5 + 1 }}" data-name="{{ strtolower($menu['name'].' '.$menu['desc']) }}" @if($menu['url'] === '#') data-help="1" @endif>
                    <div class="quick-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $icons[$menu['icon']] !!}</svg>
                    </div>
                    <strong>{{ $menu['name'] }}</strong>
                    <small>{{ $menu['desc'] }}</small>
                </a>
            @endforeach
        </div>
        <div class="empty-note" id="emptyNote">Fitur tidak ditemukan.</div>

        <!-- RINGKASAN (KARTU DATA) -->
        <div class="section-header">
            <div>
                <div class="section-title">Ringkasan Bulan Ini</div>
                <div class="section-sub">Dibandingkan tanggal yang sama bulan lalu</div>
            </div>
        </div>
        <div class="cq"><div class="kpi-grid" id="kpiGrid"></div></div>

        <!-- CHART STATISTIK -->
        <div class="section-header">
            <div>
                <div class="section-title">Statistik Aktivitas</div>
                <div class="section-sub" id="cdlSub"></div>
            </div>
        </div>
        <div class="cq">
            <div class="cdl-card">
                <div class="cdl-deco" aria-hidden="true">
                    <i class="g1"></i><i class="g2"></i><i class="dots"></i>
                    <svg class="rings" viewBox="0 0 200 200" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="1.2"><circle cx="150" cy="50" r="30"/><circle cx="150" cy="50" r="52"/><circle cx="150" cy="50" r="76"/><circle cx="150" cy="50" r="102"/></svg>
                </div>
                <div class="cdl-in">
                    <div class="cdl-top">
                        <div>
                            <div class="cdl-name"><span class="cdl-live"><i></i>Data harian</span><span id="cdlMetricName"></span></div>
                            <div class="cdl-sum"><b id="cdlLast">0</b><span class="cdl-chg" id="cdlChg"></span></div>
                        </div>
                        <div class="cdl-ctrl" id="cdlCtrl"></div>
                    </div>
                    <div class="cdl-wrap" id="cdlWrap">
                        <svg id="cdlSvg" role="img" aria-label="Grafik statistik aktivitas harian"></svg>
                        <div class="cdl-tip" id="cdlTip"></div>
                    </div>
                    <div class="cdl-stats" id="cdlStats"></div>
                    <div class="cdl-legend" id="cdlLegend"></div>
                </div>
            </div>
        </div>

        <!-- TABEL -->
        <div class="section-header" id="pengajuan">
            <div>
                <div class="section-title">{{ $dash['table']['title'] }}</div>
                <div class="section-sub">{{ $dash['table']['sub'] }}</div>
            </div>
            <button type="button" class="btn-view" id="btnAll">Lihat Semua</button>
        </div>
        <div class="filter-row" id="filterRow"></div>
        <div class="table-card">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>{{ $dash['table']['number'] }}</th>
                        <th>{{ $dash['table']['category'] }}</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="tableBody"></tbody>
            </table>
            <div class="pagination" id="tablePagination"></div>
        </div>
    </div>

    <!-- ================= KANAN: MENEMPEL PENUH ================= -->
    <div class="right-side">

        <!-- PROFIL + NOTIFIKASI + TUTUP PANEL -->
        <div class="r-sec">
            <div class="profile-mini">
                <x-avatar :user="$u" class="avatar-ph">{{ $initials }}</x-avatar>
                <div class="info">
                    <h4>{{ $u->name }}</h4>
                    <p>{{ $u->roles->pluck('name')->join(', ') ?: 'Tanpa Role' }}</p>
                </div>
                <button type="button" class="notif" id="notifBtn" aria-label="Notifikasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                    <span class="notif-dot" id="notifBadge"></span>
                </button>
                <button type="button" class="panel-x" id="panelClose" aria-label="Tutup panel samping" title="Tutup panel">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </button>
            </div>
        </div>

        <!-- KALENDER: 7 HARI (Senin - Minggu), geser ke samping -->
        <div class="r-sec">
            <div class="r-head">
                <div class="section-title">Kalender Minggu Ini</div>
                <div class="cal-month" id="calMonth"></div>
            </div>
            <div class="cal-wrap">
                <button type="button" class="cal-nav l" id="calPrev" aria-label="Geser ke kiri">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg>
                </button>
                <div class="calendar-row" id="calRow">
                    @foreach($dayNames as $i => $d)
                        @php $dt = now()->startOfWeek()->addDays($i); @endphp
                        <button type="button" class="cal-item {{ $i === $todayIdx ? 'today' : '' }} {{ $i >= 5 ? 'weekend' : '' }}" data-idx="{{ $i }}" data-date="{{ $dt->format('Y-m-d') }}">
                            <div class="cal-day">{{ $d }}</div>
                            <div class="cal-date">{{ $dt->format('d') }}</div>
                        </button>
                    @endforeach
                </div>
                <button type="button" class="cal-nav r" id="calNext" aria-label="Geser ke kanan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </button>
            </div>
        </div>

        <!-- JADWAL (TIMELINE) -->
        <div class="r-sec">
            <div class="r-head">
                <div><div class="section-title" id="schTitle">Jadwal Hari Ini</div><div class="sch-sub" id="schSub"></div></div>
                <button type="button" class="btn-view" id="btnToday">Hari Ini</button>
            </div>
            <div class="timeline" id="timeline"></div>
        </div>

        <!-- KONTAK: nomor HP dari profil, berpaginasi -->
        <div class="r-sec">
            <div class="r-head">
                <div>
                    <div class="section-title">{{ $dash['contacts']['title'] }}</div>
                    <div class="sch-sub" id="cSub"></div>
                </div>
            </div>
            <div id="contactList"></div>
            <div class="c-pag" id="cPag">
                <button type="button" class="btn-scroll" id="cPrev" aria-label="Sebelumnya">&lt;</button>
                <span id="cInfo"></span>
                <button type="button" class="btn-scroll" id="cNext" aria-label="Berikutnya">&gt;</button>
            </div>
        </div>

        <!-- KARTU ORANG -->
        <div class="r-sec">
            <div class="r-head">
                <div class="section-title">{{ $dash['people']['title'] }}</div>
                <div class="scroll-controls">
                    <button type="button" class="btn-scroll" onclick="scrollBox('userScroll', -150)">&lt;</button>
                    <button type="button" class="btn-scroll" onclick="scrollBox('userScroll', 150)">&gt;</button>
                </div>
            </div>
            <div class="train-wrap" id="userScroll"></div>
        </div>

    </div>
</div>

<!-- MODAL, MENU BARIS, TOAST -->
<div class="modal-ov" id="modal"><div class="modal-box" id="modalBox"></div></div>
<div class="row-menu" id="rowMenu">
    <button type="button" id="rmDetail">Lihat Detail</button>
    <button type="button" id="rmCopy">Salin Nomor</button>
</div>
<div class="toast" id="toast"></div>

<div class="notif-pop" id="notifMenu" role="dialog" aria-label="Notifikasi">
    <div class="np-head">
        <div class="np-title">Notifikasi <span class="np-count" id="npCount"></span></div>
        <button type="button" class="np-link" id="markAll">Tandai semua dibaca</button>
    </div>
    <label class="np-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" id="npSearch" maxlength="100" autocomplete="off" placeholder="Cari notifikasi..." aria-label="Cari notifikasi">
    </label>
    <div class="np-list" id="notifList"></div>
    <div class="np-foot">
        <button type="button" class="np-link" id="clearAll">Hapus semua</button>
        <div class="np-pager" id="npPager">
            <button type="button" id="npPrev" aria-label="Sebelumnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m15 6-6 6 6 6"/></svg></button>
            <span id="npInfo"></span>
            <button type="button" id="npNext" aria-label="Berikutnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg></button>
        </div>
    </div>
</div>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); };
    var fmtNum = function (n, d) { return Number(n).toLocaleString('id-ID', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); };

    var applyI18N = function () { if (window.I18N) window.I18N.apply(); };
    var avatar = function (p) { return '<div class="av" style="background:' + p.color + '" data-no-i18n>' + (p.photo ? '<img src="' + esc(p.photo) + '" alt="">' : esc(p.initials)) + '</div>'; };

    /* ---------- util ---------- */
    window.scrollBox = function (id, amount) { $(id).scrollBy({ left: amount, behavior: 'smooth' }); };
    function toast(msg) { var t = $('toast'); t.textContent = msg; t.classList.add('show'); applyI18N(); clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2000); }

    function openModal(html) { $('modalBox').innerHTML = html; $('modal').classList.add('open'); applyI18N(); }
    function closeModal() { $('modal').classList.remove('open'); }
    $('modal').addEventListener('click', function (e) { if (e.target === this) closeModal(); });
    $('modalBox').addEventListener('click', function (e) { if (e.target.closest('[data-close]')) closeModal(); });

    /* ---------- PANEL KANAN: tutup / buka ---------- */
    var grid = $('dashGrid'), PANEL_KEY = 'simbu.dash.panel';
    function setPanel(open, save) {
        grid.classList.toggle('panel-closed', !open);
        closeNotif();
        if (save) { try { localStorage.setItem(PANEL_KEY, open ? '1' : '0'); } catch (e) {} }
        requestAnimationFrame(function () { drawChart(); updCalNav(); });
    }
    $('panelClose').onclick = function () { setPanel(false, true); };
    $('panelOpen').onclick = function () { setPanel(true, true); };

    /* ---------- SEARCH AKSES CEPAT ---------- */
    var searchEl = $('searchQuick');
    function visibleCards() { return Array.prototype.filter.call(document.querySelectorAll('#quickScroll .quick-card'), function (c) { return c.style.display !== 'none'; }); }
    searchEl.addEventListener('input', function (e) {
        var q = e.target.value.trim(), shown = 0;
        document.querySelectorAll('#quickScroll .quick-card').forEach(function (card) {
            var ok = window.textMatches(card, q);
            card.style.display = ok ? 'flex' : 'none';
            if (ok) shown++;
        });
        $('emptyNote').style.display = shown ? 'none' : 'block';
    });
    searchEl.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { var v = visibleCards(); if (v.length) v[0].click(); }
    });
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); searchEl.focus(); searchEl.select(); }
        if (e.key === 'Escape') { closeDrops(); closeModal(); $('rowMenu').classList.remove('open'); $('notifMenu').classList.remove('open'); }
    });

    /* Bantuan -> panduan singkat */
    document.querySelectorAll('#quickScroll .quick-card[data-help]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            openModal(
                '<div class="m-top"><div class="av" style="background:#2563eb">?</div><div><h3>Panduan Singkat</h3><p>Cara memakai dashboard SIM-BU</p></div></div>' +
                '<p class="m-note">1. Gunakan kolom pencarian (Ctrl K) untuk menemukan fitur, lalu tekan Enter untuk membukanya.</p>' +
                '<p class="m-note">2. Klik angka di banner untuk menyaring tabel.</p>' +
                '<p class="m-note">3. Klik tanggal di kalender untuk melihat jadwal hari tersebut. Geser ke samping untuk Sabtu dan Minggu.</p>' +
                '<p class="m-note">4. Arahkan kursor ke grafik untuk melihat detail harian.</p>' +
                '<p class="m-note">5. Hubungi petugas lewat tombol telepon (WhatsApp) di panel kanan. Nomornya dari profil masing-masing. Panel bisa ditutup dengan tombol panah.</p>' +
                '<div class="m-actions"><button type="button" class="m-btn primary" data-close>Mengerti</button></div>'
            );
        });
    });

    /* ---------- KARTU DATA (KPI) ---------- */
    var kpis = @json($dash['kpis']);
    var ICONS = @json($icons);
    function sparkPath(arr) {
        var mn = Math.min.apply(null, arr), mx = Math.max.apply(null, arr), rg = (mx - mn) || 1;
        var pts = arr.map(function (v, i) { return [i / (arr.length - 1) * 100, 30 - (v - mn) / rg * 24]; });
        var line = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
        return { line: line, area: line + ' L100 34 L0 34 Z' };
    }
    function renderKpis() {
        $('kpiGrid').innerHTML = kpis.map(function (k, i) {
            var sp = sparkPath(k.sp);
            return '<a class="kpi" href="' + esc(k.url) + '" style="--tint:' + k.c + '">' +
                '<div class="kpi-top"><div class="kpi-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">' + ICONS[k.ic] + '</svg></div>' +
                '<span class="kpi-delta ' + (k.good === null ? 'flat' : (k.good ? 'up' : 'down')) + '">' + (k.dir ? (k.dir > 0 ? '&#9650; ' : '&#9660; ') : '') + esc(k.d) + '</span></div>' +
                '<div class="kpi-val">' + esc(k.v) + '<small>' + esc(k.u) + '</small></div>' +
                '<div class="kpi-lbl" title="' + esc(k.t) + '">' + esc(k.t) + '</div>' +
                '<div class="kpi-sub" title="' + esc(k.s) + '">' + esc(k.s) + '</div>' +
                '<svg class="spark" viewBox="0 0 100 34" preserveAspectRatio="none" aria-hidden="true">' +
                    '<defs><linearGradient id="spg' + i + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + k.c + '" stop-opacity=".28"/><stop offset="1" stop-color="' + k.c + '" stop-opacity="0"/></linearGradient></defs>' +
                    '<path d="' + sp.area + '" fill="url(#spg' + i + ')"/>' +
                    '<path d="' + sp.line + '" fill="none" stroke="' + k.c + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' +
                '</svg></a>';
        }).join('');
    }

    /* ---------- CHART STATISTIK ----------
       Jumlah harian dari server. o = jumlah kemarin, c = jumlah hari itu, v = yang diproses. */
    var METRICS = @json($dash['series']);
    Object.keys(METRICS).forEach(function (k) { METRICS[k].ic = ICONS[METRICS[k].ic]; });
    var RANGES = [7, 14, 30];
    var TYPES = [
        { v: 'candle', label: 'Candlestick', ic: '<path d="M7 3v18M17 3v18"/><rect x="4.5" y="8" width="5" height="7" rx="1"/><rect x="14.5" y="6" width="5" height="9" rx="1"/>' },
        { v: 'area',   label: 'Area',        ic: '<path d="M3 18l5-7 4 3 5-8 4 6v6H3z"/>' },
        { v: 'bar',    label: 'Batang',      ic: '<path d="M5 20V11M12 20V4M19 20v-6"/>' }
    ];
    var DD = [
        { k: 'metric', title: 'Pilih data',  ic: '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
          items: Object.keys(METRICS).map(function (k) { return { v: k, label: METRICS[k].label, ic: METRICS[k].ic }; }) },
        { k: 'range',  title: 'Pilih rentang hari', ic: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
          items: RANGES.map(function (n) { return { v: n, label: n + ' Hari', num: n }; }) },
        { k: 'type',   title: 'Pilih tipe grafik', ic: '<path d="M4 20h16"/><rect x="5" y="11" width="3.5" height="7" rx="1"/><rect x="10.5" y="6" width="3.5" height="12" rx="1"/><rect x="16" y="9" width="3.5" height="9" rx="1"/>',
          items: TYPES }
    ];
    var cs = { metric: Object.keys(METRICS)[0], range: 14, type: 'candle' }, seriesCache = {}, geo = null;
    var SVG_ATTR = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';

    function getSeries(key) {
        if (seriesCache[key]) return seriesCache[key];
        var days = METRICS[key].days;
        return (seriesCache[key] = days.map(function (d, i) {
            var p = d.date.split('-'), prev = i ? days[i - 1].n : d.n;
            return { date: new Date(+p[0], +p[1] - 1, +p[2]), o: prev, h: Math.max(prev, d.n), l: Math.min(prev, d.n), c: d.n, v: d.v };
        }));
    }
    var shortDate = function (d) { return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }); };

    /* kurva halus (Catmull-Rom -> Bezier) */
    function smooth(pts) {
        if (pts.length < 2) return '';
        var f = function (v) { return v.toFixed(1); };
        var d = 'M' + f(pts[0][0]) + ' ' + f(pts[0][1]);
        for (var i = 0; i < pts.length - 1; i++) {
            var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
            d += ' C' + f(p1[0] + (p2[0] - p0[0]) / 6) + ' ' + f(p1[1] + (p2[1] - p0[1]) / 6) + ' ' +
                 f(p2[0] - (p3[0] - p1[0]) / 6) + ' ' + f(p2[1] - (p3[1] - p1[1]) / 6) + ' ' + f(p2[0]) + ' ' + f(p2[1]);
        }
        return d;
    }

    /* ---- dropdown berikon ---- */
    var checkIc = '<svg class="ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
    function closeDrops() { document.querySelectorAll('#cdlCtrl .dd.open').forEach(function (d) { d.classList.remove('open'); }); }
    function renderDrops() {
        var box = $('cdlCtrl'); box.innerHTML = '';
        DD.forEach(function (d) {
            var cur = d.items.filter(function (it) { return String(it.v) === String(cs[d.k]); })[0] || d.items[0];
            var el = document.createElement('div');
            el.className = 'dd'; el.setAttribute('data-k', d.k);
            el.innerHTML =
                '<button type="button" class="dd-btn" aria-haspopup="true" title="' + esc(d.title) + '" aria-label="' + esc(d.title) + '">' +
                    '<svg ' + SVG_ATTR + '>' + d.ic + '</svg><span class="dd-lbl">' + esc(cur.label) + '</span>' +
                    '<svg class="chev" ' + SVG_ATTR + ' stroke-width="2.6"><path d="m6 9 6 6 6-6"/></svg></button>' +
                '<div class="dd-menu" role="menu">' + d.items.map(function (it) {
                    return '<button type="button" class="dd-item' + (String(it.v) === String(cs[d.k]) ? ' on' : '') + '" data-v="' + esc(it.v) + '">' +
                        (it.num != null ? '<span class="dd-num">' + it.num + '</span><span>Hari</span>' : '<svg ' + SVG_ATTR + '>' + it.ic + '</svg><span>' + esc(it.label) + '</span>') +
                        checkIc + '</button>';
                }).join('') + '</div>';
            box.appendChild(el);
        });
    }
    $('cdlCtrl').addEventListener('click', function (e) {
        var it = e.target.closest('.dd-item'), btn = e.target.closest('.dd-btn');
        if (it) {
            var k = it.closest('.dd').getAttribute('data-k'), v = it.getAttribute('data-v');
            cs[k] = (k === 'range') ? +v : v;
            renderDrops(); drawChart(); return;
        }
        if (btn) { var dd = btn.closest('.dd'), was = dd.classList.contains('open'); closeDrops(); if (!was) dd.classList.add('open'); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.dd')) closeDrops(); });

    function hideTip() {
        var t = $('cdlTip'); if (t) t.style.display = 'none';
        ['cdlHi', 'cdlY', 'cdlDot'].forEach(function (id) { var x = $(id); if (x) x.style.display = 'none'; });
    }

    function drawChart() {
        var wrap = $('cdlWrap'), svg = $('cdlSvg');
        if (!wrap || !svg || !wrap.clientWidth) return;
        var W = Math.max(280, wrap.clientWidth), H = 290, ml = 10, mr = 46, mt = 14, mb = 24, volH = 32, gap = 10, i;
        var data = getSeries(cs.metric).slice(-cs.range), n = data.length, m = METRICS[cs.metric];
        var lo = Math.min.apply(null, data.map(function (d) { return d.l; }));
        var hi = Math.max.apply(null, data.map(function (d) { return d.h; }));
        var pad = (hi - lo) * 0.08 || 1; lo = cs.type === 'bar' ? 0 : Math.max(0, Math.floor(lo - pad)); hi = Math.max(lo + 4, Math.ceil(hi + pad));
        var ph = H - mt - mb - volH - gap, base = mt + ph;
        var y = function (v) { return mt + (hi - v) / (hi - lo) * ph; };
        var step = (W - ml - mr) / n, xc = function (k) { return ml + step * k + step / 2; };
        var cw = Math.max(4, Math.min(22, step * 0.58));
        var vmax = Math.max.apply(null, data.map(function (d) { return d.v; })) || 1;
        var every = Math.ceil(n / 7), f1 = function (v) { return v.toFixed(1); };

        var s = '<defs>' +
            '<linearGradient id="gUp" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6ee7b7"/><stop offset="1" stop-color="#10b981"/></linearGradient>' +
            '<linearGradient id="gDn" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fda4af"/><stop offset="1" stop-color="#e11d48"/></linearGradient>' +
            '<linearGradient id="gArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#60a5fa" stop-opacity=".5"/><stop offset="1" stop-color="#60a5fa" stop-opacity="0"/></linearGradient>' +
            '<linearGradient id="gLine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#38bdf8"/><stop offset="1" stop-color="#c084fc"/></linearGradient>' +
            '</defs>';

        /* grid + angka sumbu (di kanan) */
        for (i = 0; i <= 4; i++) {
            var val = lo + (hi - lo) * i / 4, yy = y(val);
            s += '<line class="cg" x1="' + ml + '" x2="' + (W - mr) + '" y1="' + f1(yy) + '" y2="' + f1(yy) + '"/>' +
                 '<text class="ct" x="' + (W - mr + 8) + '" y="' + f1(yy + 3) + '">' + Math.round(val) + '</text>';
        }

        /* volume */
        data.forEach(function (d, k) {
            var vh = d.v / vmax * volH;
            s += '<rect class="cn" x="' + f1(xc(k) - cw / 2) + '" y="' + f1(H - mb - vh) + '" width="' + f1(cw) + '" height="' + f1(vh) + '" rx="2" fill="' + (d.c >= d.o ? '#34d399' : '#fb7185') + '" fill-opacity=".3"/>';
        });

        if (cs.type === 'area') {
            var cp = data.map(function (d, k) { return [xc(k), y(d.c)]; });
            s += '<path class="cn" d="' + smooth(cp) + ' L' + f1(xc(n - 1)) + ' ' + f1(base) + ' L' + f1(xc(0)) + ' ' + f1(base) + ' Z" fill="url(#gArea)"/>';
            s += '<path class="cdl-line" pathLength="1" d="' + smooth(cp) + '" fill="none" stroke="url(#gLine)" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>';
            if (n <= 14) data.forEach(function (d, k) { s += '<circle class="cn" cx="' + f1(xc(k)) + '" cy="' + f1(y(d.c)) + '" r="3" fill="#0c1445" stroke="#7dd3fc" stroke-width="1.6"/>'; });
            s += '<circle cx="' + f1(xc(n - 1)) + '" cy="' + f1(y(data[n - 1].c)) + '" r="4.5" fill="#fff" stroke="#38bdf8" stroke-width="2"/>';
        } else {
            data.forEach(function (d, k) {
                var up = d.c >= d.o, cx = xc(k), col = up ? '#34d399' : '#fb7185', grad = up ? 'gUp' : 'gDn';
                if (cs.type === 'candle') {
                    var top = y(Math.max(d.o, d.c)), bh = Math.max(2, Math.abs(y(d.o) - y(d.c)));
                    s += '<g class="cn ' + (up ? 'cu' : 'cd') + '">' +
                        '<line x1="' + f1(cx) + '" x2="' + f1(cx) + '" y1="' + f1(y(d.h)) + '" y2="' + f1(y(d.l)) + '" stroke="' + col + '" stroke-width="1.6" stroke-linecap="round"/>' +
                        '<rect x="' + f1(cx - cw / 2) + '" y="' + f1(top) + '" width="' + f1(cw) + '" height="' + f1(bh) + '" rx="2.5" fill="url(#' + grad + ')"/></g>';
                } else {
                    var bt = y(d.c);
                    s += '<g class="cn ' + (up ? 'cu' : 'cd') + '">' +
                        '<rect x="' + f1(cx - cw / 2) + '" y="' + f1(bt) + '" width="' + f1(cw) + '" height="' + f1(Math.max(2, base - bt)) + '" rx="4" fill="url(#' + grad + ')"/></g>';
                }
            });
            /* rata-rata bergerak */
            var w = n > 14 ? 5 : 3, mp = [];
            data.forEach(function (d, k) {
                if (k >= w - 1) { var sum = 0, j; for (j = k - w + 1; j <= k; j++) sum += data[j].c; mp.push([xc(k), y(sum / w)]); }
            });
            if (mp.length > 1) s += '<path class="cdl-line" pathLength="1" d="' + smooth(mp) + '" fill="none" stroke="#fbbf24" stroke-width="2" stroke-linecap="round"/>';
        }

        /* label tanggal */
        data.forEach(function (d, k) {
            if ((n - 1 - k) % every === 0) s += '<text class="ct" x="' + f1(xc(k)) + '" y="' + (H - 6) + '" text-anchor="middle">' + shortDate(d.date) + '</text>';
        });

        /* tag harga terakhir ala terminal trading */
        var ld = data[n - 1], ly = y(ld.c), lc = ld.c >= ld.o ? '#34d399' : '#fb7185';
        s += '<line x1="' + ml + '" x2="' + (W - mr) + '" y1="' + f1(ly) + '" y2="' + f1(ly) + '" stroke="' + lc + '" stroke-width="1" stroke-dasharray="4 4" opacity=".75"/>' +
             '<rect x="' + (W - mr + 2) + '" y="' + f1(ly - 9) + '" width="' + (mr - 4) + '" height="18" rx="5" fill="' + lc + '"/>' +
             '<text x="' + f1(W - mr + 2 + (mr - 4) / 2) + '" y="' + f1(ly + 3.5) + '" text-anchor="middle" font-size="10.5" font-weight="700" fill="#06122e" font-family="inherit">' + ld.c + '</text>';

        /* elemen hover */
        s += '<rect id="cdlHi" x="0" y="' + mt + '" width="' + f1(step) + '" height="' + (H - mt - mb) + '" rx="6" fill="rgba(255,255,255,.07)" style="display:none"/>' +
             '<line id="cdlY" x1="' + ml + '" x2="' + (W - mr) + '" y1="0" y2="0" stroke="rgba(255,255,255,.4)" stroke-dasharray="3 3" style="display:none"/>' +
             '<circle id="cdlDot" r="4.5" fill="#fff" stroke="#38bdf8" stroke-width="2" style="display:none"/>';

        svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
        svg.innerHTML = s;
        geo = { W: W, ml: ml, step: step, n: n, data: data, y: y, xc: xc };

        /* ringkasan angka */
        var tot = data.reduce(function (a, d) { return a + d.c; }, 0), diff = ld.c - ld.o;
        $('cdlLast').textContent = fmtNum(tot);
        var chg = $('cdlChg');
        chg.className = 'cdl-chg ' + (diff >= 0 ? 'up' : 'down');
        chg.textContent = 'Hari ini ' + fmtNum(ld.c) + (diff ? (diff > 0 ? ', naik ' : ', turun ') + fmtNum(Math.abs(diff)) + ' dari kemarin' : ', sama dengan kemarin');
        $('cdlMetricName').textContent = m.desc + ' dalam ' + n + ' hari';
        $('cdlSub').textContent = {
            candle: 'Candlestick harian: perubahan jumlah dari kemarin ke hari itu.',
            area:   'Grafik area: jumlah setiap hari.',
            bar:    'Grafik batang: jumlah setiap hari, warna menunjukkan naik atau turun dari kemarin.'
        }[cs.type];

        /* kartu mini */
        var counts = data.map(function (d) { return d.c; }), done = data.reduce(function (a, d) { return a + d.v; }, 0);
        var stats = [
            ['Tertinggi', fmtNum(Math.max.apply(null, counts)), '#10b981', '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>'],
            ['Terendah', fmtNum(Math.min.apply(null, counts)), '#f43f5e', '<path d="M3 7l6 6 4-4 8 8"/><path d="M15 17h6v-6"/>'],
            ['Rata-rata', fmtNum(tot / n, 1), '#3b82f6', '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>'],
            [esc(m.processed), fmtNum(done), '#8b5cf6', '<path d="M5 12l5 5 9-10"/>']
        ];
        $('cdlStats').innerHTML = stats.map(function (t) {
            return '<div class="cdl-stat" style="--c:' + t[2] + '"><div class="si"><svg ' + SVG_ATTR + '>' + t[3] + '</svg></div><div><b>' + t[1] + '</b><span>' + t[0] + '</span></div></div>';
        }).join('');

        $('cdlLegend').innerHTML = (cs.type === 'area'
            ? '<span><i class="ln" style="background:linear-gradient(90deg,#38bdf8,#c084fc)"></i>Jumlah per hari</span>'
            : '<span><i style="background:#34d399"></i>Naik</span><span><i style="background:#fb7185"></i>Turun</span><span><i class="ln" style="background:#fbbf24"></i>Rata-rata bergerak ' + (n > 14 ? 5 : 3) + ' hari</span>') +
            '<span><i style="background:rgba(232,236,255,.35)"></i>Batang bawah: ' + esc(m.processed.toLowerCase()) + '</span>';
        applyI18N();
    }
    (function bindChart() {
        var wrap = $('cdlWrap'), tip = $('cdlTip');
        wrap.addEventListener('pointermove', function (e) {
            if (!geo) return;
            var r = wrap.getBoundingClientRect(), x = e.clientX - r.left;
            var i = Math.floor((x - geo.ml) / geo.step);
            if (i < 0 || i >= geo.n) { hideTip(); return; }
            var d = geo.data[i], cx = geo.xc(i), cy = geo.y(d.c);
            var eh = $('cdlHi'), ey = $('cdlY'), ed = $('cdlDot');
            if (eh) { eh.setAttribute('x', geo.ml + geo.step * i); eh.style.display = ''; }
            if (ey) { ey.setAttribute('y1', cy); ey.setAttribute('y2', cy); ey.style.display = ''; }
            if (ed) { ed.setAttribute('cx', cx); ed.setAttribute('cy', cy); ed.style.display = ''; }
            tip.innerHTML = '<b>' + d.date.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' }) + '</b>' +
                '<div><span>Jumlah</span>' + d.c + '</div><div><span>Kemarin</span>' + d.o + '</div>' +
                '<div><span>' + esc(METRICS[cs.metric].processed) + '</span>' + d.v + '</div>';
            tip.style.display = 'block';
            var tw = tip.offsetWidth, left = cx + 16;
            if (left + tw > r.width) left = cx - tw - 16;
            tip.style.left = Math.max(0, left) + 'px';
        });
        wrap.addEventListener('pointerleave', hideTip);
        var redraw = function () { if (!geo || Math.abs(wrap.clientWidth - geo.W) > 1) drawChart(); };
        if ('ResizeObserver' in window) { new ResizeObserver(redraw).observe(wrap); }
        else { window.addEventListener('resize', redraw); }
    })();

    /* ---------- TABEL PENGAJUAN ---------- */
    var groups = @json($dash['table']['groups']), C = { Dibatalkan: '#94a3b8' };
    groups.forEach(function (g) { C[g.name] = g.color; });
    var tableData = @json($dash['table']['rows']);
    var state = { filter: 'Semua', page: 1, per: 4, all: false, selected: null, menu: null };
    var fmtDate = function (iso) { var p = iso.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); };
    var filtered = function () { return tableData.filter(function (r) { return state.filter === 'Semua' || r.status === state.filter; }); };

    function renderCounts() {
        groups.forEach(function (g, i) {
            $('cnt-' + i).textContent = tableData.filter(function (r) { return r.status === g.name; }).length;
        });
        document.querySelectorAll('.stat-chip').forEach(function (c) { c.classList.toggle('on', c.getAttribute('data-filter') === state.filter); });
    }
    function renderFilters() {
        var row = $('filterRow'); row.innerHTML = '';
        ['Semua'].concat(groups.map(function (g) { return g.name; })).forEach(function (s) {
            var n = s === 'Semua' ? tableData.length : tableData.filter(function (r) { return r.status === s; }).length;
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'f-chip' + (state.filter === s ? ' on' : ''); b.textContent = s + ' (' + n + ')';
            b.onclick = function () { setFilter(s); };
            row.appendChild(b);
        });
    }
    function setFilter(s) { state.filter = (state.filter === s && s !== 'Semua') ? 'Semua' : s; state.page = 1; renderTable(); }

    function renderTable() {
        renderCounts(); renderFilters();
        var data = filtered(), tbody = $('tableBody'), pag = $('tablePagination');
        var pages = Math.max(1, Math.ceil(data.length / state.per));
        if (state.page > pages) state.page = pages;
        var rows = state.all ? data : data.slice((state.page - 1) * state.per, state.page * state.per);
        tbody.innerHTML = '';
        if (!rows.length) { tbody.innerHTML = '<tr><td colspan="5" class="tbl-empty">Belum ada data.</td></tr>'; }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            if (row.id === state.selected) tr.className = 'selected';
            tr.innerHTML = '<td data-no-i18n>' + esc(row.no) + '</td><td>' + esc(row.cat) + '</td><td>' + fmtDate(row.date) + '</td>' +
                '<td><span class="st"><i style="background:' + C[row.status] + '"></i>' + row.status + '</span></td>' +
                '<td><button type="button" class="dots" aria-label="Menu">&#8942;</button></td>';
            tr.addEventListener('click', function (e) {
                if (e.target.closest('.dots')) { e.stopPropagation(); showRowMenu(e.target.closest('.dots'), row); return; }
                state.selected = row.id; renderTable();
            });
            tbody.appendChild(tr);
        });
        pag.innerHTML = '';
        if (!state.all) {
            var go = function (label, to, name) {
                var b = document.createElement('button');
                b.type = 'button'; b.className = 'page-btn'; b.textContent = label; b.setAttribute('aria-label', name);
                b.disabled = to < 1 || to > pages;
                b.onclick = function () { state.page = to; renderTable(); };
                return b;
            };
            var pos = document.createElement('span');
            pos.className = 'page-btn'; pos.style.cursor = 'default'; pos.textContent = state.page + ' / ' + pages;
            pag.append(go('<', state.page - 1, 'Sebelumnya'), pos, go('>', state.page + 1, 'Berikutnya'));
        }
        $('btnAll').textContent = state.all ? 'Ringkas' : 'Lihat Semua';
        applyI18N();
    }

    function showRowMenu(btn, row) {
        state.menu = row;
        var r = btn.getBoundingClientRect(), m = $('rowMenu');
        m.classList.add('open');
        m.style.top = Math.min(r.bottom + 4, window.innerHeight - 110) + 'px';
        m.style.left = Math.max(8, r.right - 170) + 'px';
    }
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#rowMenu') && !e.target.closest('.dots')) $('rowMenu').classList.remove('open');
        if (!e.target.closest('#notifMenu') && !e.target.closest('#notifBtn')) $('notifMenu').classList.remove('open');
    });
    $('rmDetail').onclick = function () {
        $('rowMenu').classList.remove('open');
        var r = state.menu; if (!r) return;
        openModal(
            '<div class="m-top"><div class="av" style="background:' + C[r.status] + '">' + r.status.charAt(0) + '</div><div><h3>' + esc(r.no) + '</h3><p>' + esc(r.cat) + '</p></div></div>' +
            '<p class="m-note">' + esc(r.note) + '</p>' +
            '<div class="m-row"><span>' + esc(@json($dash['table']['person'])) + '</span><b data-no-i18n>' + esc(r.who) + '</b></div>' +
            '<div class="m-row"><span>Tanggal</span><b>' + fmtDate(r.date) + '</b></div>' +
            '<div class="m-row"><span>Status</span><b>' + esc(r.stage) + '</b></div>' +
            '<div class="m-actions"><button type="button" class="m-btn" data-close>Tutup</button><a class="m-btn primary" href="' + esc(r.url) + '">Buka</a></div>'
        );
    };
    $('rmCopy').onclick = function () {
        $('rowMenu').classList.remove('open');
        var txt = state.menu.no;
        function ok() { toast('Nomor ' + txt + ' disalin'); }
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(txt).then(ok, ok); }
        else { var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(t); ok(); }
    };
    $('btnAll').onclick = function () { state.all = !state.all; renderTable(); };
    document.querySelectorAll('.stat-chip').forEach(function (c) { c.addEventListener('click', function () { setFilter(c.getAttribute('data-filter')); $('pengajuan').scrollIntoView({ behavior: 'smooth', block: 'start' }); }); });
    window.gotoTable = function (s) { state.filter = s; state.page = 1; renderTable(); $('pengajuan').scrollIntoView({ behavior: 'smooth', block: 'start' }); };

    /* ---------- KALENDER 7 HARI + JADWAL ---------- */
    var todayIdx = {{ $todayIdx }};
    var dots = ['#2563eb', '#8b5cf6', '#ec4899', '#10b981'];
    var schedule = @json($dash['schedule']);
    var selDay = todayIdx;
    $('calMonth').textContent = new Date().toLocaleDateString('id-ID', { month: 'long' });

    var checkSvg = '<svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 6.3l2.4 2.4 4.6-5"/></svg>';
    var pinSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';

    function updCalNav() {
        var r = $('calRow');
        $('calPrev').classList.toggle('show', r.scrollLeft > 4);
        $('calNext').classList.toggle('show', r.scrollLeft + r.clientWidth < r.scrollWidth - 4);
    }
    function centerDay(btn, instant) {
        var r = $('calRow');
        r.scrollTo({ left: btn.offsetLeft - (r.clientWidth - btn.offsetWidth) / 2, behavior: instant ? 'auto' : 'smooth' });
    }
    $('calRow').addEventListener('scroll', updCalNav);
    $('calPrev').onclick = function () { var r = $('calRow'); r.scrollBy({ left: -r.clientWidth * 0.6, behavior: 'smooth' }); };
    $('calNext').onclick = function () { var r = $('calRow'); r.scrollBy({ left: r.clientWidth * 0.6, behavior: 'smooth' }); };

    var allSchedule = false;
    function renderSchedule(instant) {
        document.querySelectorAll('.cal-item').forEach(function (b) { b.classList.toggle('active', +b.getAttribute('data-idx') === selDay); });
        var tl = $('timeline'), title = $('schTitle'), sub = $('schSub');
        $('btnToday').style.display = selDay === todayIdx ? 'none' : '';
        tl.innerHTML = '';

        var btn = document.querySelector('.cal-item[data-idx="' + selDay + '"]'), p = btn.getAttribute('data-date').split('-');
        var d = new Date(+p[0], +p[1] - 1, +p[2]);
        title.textContent = selDay === todayIdx ? 'Jadwal Hari Ini' : 'Jadwal ' + d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' });
        centerDay(btn, instant);

        var items = schedule[selDay];
        if (!items.length) { sub.textContent = ''; tl.innerHTML = '<div class="tl-empty">Tidak ada jadwal.</div>'; applyI18N(); return; }

        /* daftar panjang: mulai dari yang belum selesai, sisanya dibuka lewat tombol */
        var MAX = 6, firstLeft = items.findIndex(function (it) { return it.state !== 'done'; });
        var from = items.length > MAX && !allSchedule ? Math.min(firstLeft < 0 ? items.length : firstLeft, items.length - MAX) : 0;
        var to = items.length > MAX && !allSchedule ? from + MAX : items.length;
        var doneCount = 0;
        items.forEach(function (it, i) {
            var st = it.state;
            if (st === 'done') doneCount++;
            if (i < from || i >= to) return;

            var el = document.createElement('div');
            el.className = 'tl-item ' + st;
            el.style.setProperty('--dot', dots[i % dots.length]);
            el.innerHTML =
                '<div class="tl-time"><b>' + it.time + '</b><small>' + it.until + '</small></div>' +
                '<div class="tl-rail"><span class="tl-dot">' + (st === 'done' ? checkSvg : '') + '</span></div>' +
                '<div class="tl-body"><h5>' + (it.url ? '<a href="' + esc(it.url) + '">' + esc(it.title) + '</a>' : esc(it.title)) + '</h5><div class="tl-meta">' +
                    (st === 'now' ? '<span class="tl-live">Berlangsung</span>' : '') +
                    '<span class="tl-place">' + pinSvg + esc(it.place) + '</span>' +
                    '<span class="tl-tag">' + esc(it.unit) + '</span>' +
                '</div></div>';
            tl.appendChild(el);
        });

        if (to - from < items.length) {
            var more = document.createElement('button');
            more.type = 'button'; more.className = 'btn-view'; more.style.cssText = 'display:block; width:100%; margin-top:10px;';
            more.textContent = 'Tampilkan ' + (items.length - MAX) + ' lainnya';
            more.onclick = function () { allSchedule = true; renderSchedule(); };
            tl.appendChild(more);
        }

        var txt = items.length + ' jadwal';
        if (selDay <= todayIdx) txt += doneCount === items.length ? ' · semua selesai' : ' · ' + doneCount + ' selesai';
        sub.textContent = txt;
        applyI18N();
    }
    document.querySelectorAll('.cal-item').forEach(function (b) { b.addEventListener('click', function () { selDay = +b.getAttribute('data-idx'); allSchedule = false; renderSchedule(); }); });
    $('btnToday').onclick = function () { selDay = todayIdx; allSchedule = false; renderSchedule(); };

    /* ---------- NOTIFIKASI ---------- */
    var notifs = @json($dash['notifications']).concat(@json($dispositionNotifs).map(function (n) { n.id = 'disp-' + n.t + n.u; return n; }));
    notifs.sort(function (a, b) { return b.at - a.at; });
    var NOTIF_KEY = 'simbu.dash.notif.{{ $u->id }}', seen = {};
    try { seen = JSON.parse(localStorage.getItem(NOTIF_KEY)) || {}; } catch (e) {}
    var allIds = notifs.map(function (n) { return n.id; });
    notifs = notifs.filter(function (n) { n.r = !!seen[n.id]; return seen[n.id] !== 'hapus'; });
    /* hanya notifikasi yang masih ada yang diingat, supaya simpanannya tidak terus membesar */
    function saveNotifs(remove) {
        var next = {};
        allIds.forEach(function (id) { if (seen[id]) next[id] = seen[id]; });
        notifs.forEach(function (n) { if (remove) next[n.id] = 'hapus'; else if (n.r) next[n.id] = 'baca'; });
        seen = next;
        try { localStorage.setItem(NOTIF_KEY, JSON.stringify(next)); } catch (e) {}
    }
    var nIcons = {
        approve: ['#10b981', '<path d="M5 12l5 5 9-10"/>'],
        mail:    ['#2563eb', '<path d="M3 8l9 6 9-6M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z"/>'],
        security: ['#ef4444', ICONS.shield],
        user:    ['#f59e0b', ICONS.users],
        calendar: ['#8b5cf6', ICONS.calendar],
        car:     ['#0ea5e9', ICONS.car],
        box:     ['#f97316', ICONS.box],
        money:   ['#10b981', ICONS.money],
        travel:  ['#ec4899', ICONS.travel]
    };
    var NP_SIZE = 5, npPage = 1;
    function renderNotifs() {
        var l = $('notifList'), term = $('npSearch').value.trim().toLowerCase();
        var found = notifs.filter(function (n) { return !term || (n.t + ' ' + n.d).toLowerCase().indexOf(term) > -1; });
        var pages = Math.max(1, Math.ceil(found.length / NP_SIZE));
        npPage = Math.min(Math.max(1, npPage), pages);
        l.innerHTML = '';
        if (!found.length) l.innerHTML = '<div class="np-empty">' + (term ? 'Tidak ada yang cocok.' : 'Tidak ada notifikasi.') + '</div>';
        $('npPager').style.display = pages > 1 ? 'flex' : 'none';
        $('npInfo').textContent = npPage + ' / ' + pages;
        $('npPrev').disabled = npPage === 1;
        $('npNext').disabled = npPage === pages;
        found.slice((npPage - 1) * NP_SIZE, npPage * NP_SIZE).forEach(function (n) {
            var ic = nIcons[n.k], b = document.createElement('button');
            b.type = 'button'; b.className = 'np-item' + (n.r ? '' : ' unread');
            b.innerHTML = '<span class="np-ic" style="background:' + ic[0] + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' + ic[1] + '</svg></span>' +
                '<span class="np-tx"><span class="np-row"><b>' + esc(n.t) + '</b><small>' + esc(n.s) + '</small></span><span>' + esc(n.d) + '</span></span>';
            b.title = n.t + ': ' + n.d;
            b.onclick = function () { n.r = true; saveNotifs(); if (n.u) { window.location.href = n.u; return; } renderNotifs(); };
            l.appendChild(b);
        });
        var u = notifs.filter(function (n) { return !n.r; }).length;
        $('notifBadge').style.display = u ? 'block' : 'none';
        $('panelOpenDot').style.display = u ? 'block' : 'none';
        $('npCount').style.display = u ? 'inline-block' : 'none';
        $('npCount').textContent = u + ' baru';
        $('markAll').style.visibility = u ? 'visible' : 'hidden';
        $('clearAll').closest('.np-foot').style.display = notifs.length ? 'flex' : 'none';
        applyI18N();
    }
    function closeNotif() { $('notifMenu').classList.remove('open'); }
    function placeNotif() {
        var r = $('notifBtn').getBoundingClientRect(), m = $('notifMenu'), w = m.offsetWidth || 320;
        m.style.left = Math.min(Math.max(12, r.right - w), window.innerWidth - w - 12) + 'px';
        m.style.top = (r.bottom + 10) + 'px';
    }
    $('notifBtn').onclick = function (e) {
        e.stopPropagation();
        var m = $('notifMenu');
        if (m.classList.contains('open')) { closeNotif(); return; }
        m.classList.add('open'); placeNotif();
    };
    $('notifMenu').addEventListener('click', function (e) { e.stopPropagation(); });
    $('npSearch').oninput = function () { npPage = 1; renderNotifs(); };
    $('npPrev').onclick = function () { npPage--; renderNotifs(); };
    $('npNext').onclick = function () { npPage++; renderNotifs(); };
    $('markAll').onclick = function () { notifs.forEach(function (n) { n.r = true; }); saveNotifs(); renderNotifs(); toast('Semua notifikasi ditandai dibaca'); };
    $('clearAll').onclick = function () { saveNotifs(true); notifs = []; renderNotifs(); closeNotif(); toast('Notifikasi dihapus'); };
    window.addEventListener('resize', closeNotif);
    document.querySelector('.right-side').addEventListener('scroll', closeNotif);

    /* ---------- KONTAK ---------- */
    var contacts = @json($dash['contacts']['list']);
    var waIcon = @json($waIcon);
    var userName = @json($u->name);
    var cState = { page: 1, per: 4 };
    function renderContacts() {
        var pages = Math.max(1, Math.ceil(contacts.length / cState.per));
        if (cState.page > pages) cState.page = pages;
        var start = (cState.page - 1) * cState.per, rows = contacts.slice(start, start + cState.per);
        $('contactList').innerHTML = rows.map(function (c) {
            var msg = encodeURIComponent('Halo ' + c.name + ', saya ' + userName + ' dari SIM-BU.');
            return '<div class="row-item">' + avatar(c) + '<div class="tx"><h5 data-no-i18n>' + esc(c.name) + '</h5><p>' + esc(c.role) + '</p></div>' +
                '<a href="https://wa.me/' + c.wa + '?text=' + msg + '" target="_blank" rel="noopener" class="wa-btn" title="Hubungi ' + esc(c.name) + ' via WhatsApp">' + waIcon + '</a></div>';
        }).join('') || '<div class="tl-empty">Belum ada yang mengisi nomor HP di profilnya.</div>';
        $('cPag').style.display = pages > 1 ? '' : 'none';
        $('cSub').textContent = contacts.length ? contacts.length + ' orang sudah mengisi nomor HP' : '';
        applyI18N();
        $('cInfo').textContent = (start + 1) + '–' + (start + rows.length) + ' dari ' + contacts.length;
        $('cPrev').disabled = cState.page <= 1;
        $('cNext').disabled = cState.page >= pages;
    }
    $('cPrev').onclick = function () { cState.page--; renderContacts(); };
    $('cNext').onclick = function () { cState.page++; renderContacts(); };

    /* ---------- KARTU ORANG ---------- */
    var people = @json($dash['people']['list']), uw = $('userScroll');
    uw.innerHTML = people.map(function (p, i) {
        return '<div class="user-card">' + avatar(p) + '<h5 data-no-i18n>' + esc(p.name) + '</h5><p>' + esc(p.role) + '</p><button type="button" class="btn-detail" data-i="' + i + '">Detail</button></div>';
    }).join('') || '<div class="tl-empty">Belum ada orang lain.</div>';
    uw.addEventListener('click', function (e) {
        var b = e.target.closest('.btn-detail'); if (!b) return;
        var p = people[+b.getAttribute('data-i')];
        openModal(
            '<div class="m-top">' + avatar(p) + '<div data-no-i18n><h3>' + esc(p.name) + '</h3><p>' + esc(p.email) + '</p></div></div>' +
            p.info.map(function (row) { return '<div class="m-row"><span>' + esc(row[0]) + '</span><b>' + esc(row[1]) + '</b></div>'; }).join('') +
            '<div class="m-actions"><button type="button" class="m-btn" data-close>Tutup</button>' + (p.url ? '<a class="m-btn primary" href="' + esc(p.url) + '">Kelola</a>' : '') + '</div>'
        );
    });

    /* ---------- init ---------- */
    var savedPanel = null;
    try { savedPanel = localStorage.getItem(PANEL_KEY); } catch (e) {}
    if (savedPanel === '0') grid.classList.add('panel-closed');

    renderTable(); renderKpis(); renderDrops(); renderSchedule(true); renderNotifs(); renderContacts();
    drawChart(); updCalNav();

    /* hormati alert flash */
    if (grid.previousElementSibling && grid.previousElementSibling.classList.contains('alert')) { grid.style.marginTop = '0'; }
})();
</script>
@endsection
