@extends('layouts.app')
@section('title', 'Dashboard Pengemudi')

@section('content')
<style>
    /* =====================================================
       LAYOUT: panel kanan menempel penuh dari TOPBAR sampai FOOTER
       Panel kanan bisa ditutup (tombol di panel) dan dibuka lagi (tab di tepi kanan)
       ===================================================== */
    .dash-grid {
        position: relative;
        display: grid; grid-template-columns: 1fr 360px; align-items: start; gap: 0;
        margin: -24px -28px;
    }
    .dash-grid.panel-closed { grid-template-columns: minmax(0, 1fr); }
    .dash-grid.panel-closed .right-side { display: none; }
    .left-side { min-width: 0; }
    .right-side { position: sticky; top: 68px; align-self: start; height: calc(100vh - 68px); height: calc(100dvh - 68px); min-width: 0; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: transparent transparent; }
    .right-side:hover { scrollbar-color: var(--border-color) transparent; }
    .right-side::-webkit-scrollbar { width: 6px; }
    .right-side::-webkit-scrollbar-track { background: transparent; }
    .right-side::-webkit-scrollbar-thumb { background: transparent; border-radius: 6px; }
    .right-side:hover::-webkit-scrollbar-thumb { background: var(--border-color); }
    .left-side { padding: 24px 28px 30px; scroll-behavior: smooth; }

    .alert ~ .dash-grid { margin-top: 0; }
    .alert ~ .dash-grid .right-side { position: static; height: auto; overflow: visible; }

    .section-header { display: flex; justify-content: space-between; align-items: center; margin: 26px 0 12px; }
    .section-title { font-size: 15px; font-weight: 600; color: var(--text-main); }
    .section-sub { font-size: 11.5px; color: var(--text-muted); margin-top: 2px; }
    .btn-view { padding: 6px 14px; border-radius: 8px; border: none; background: var(--accent-soft); color: var(--accent); font-size: 11.5px; font-weight: 600; text-decoration: none; cursor: pointer; font-family: inherit; }
    .btn-view:hover { background: var(--accent); color: #fff; }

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
    .banner-text { max-width: 54%; }
    .banner-tag { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: rgba(255,255,255,.18); backdrop-filter: blur(6px); font-size: 11px; font-weight: 500; margin-bottom: 12px; }
    .banner-tag i { width: 6px; height: 6px; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 3px rgba(52,211,153,.35); }
    .banner-text h1 { font-size: 28px; font-weight: 700; line-height: 1.2; margin-bottom: 8px; letter-spacing: -.3px; }
    .banner-text p { font-size: 12.5px; opacity: .92; line-height: 1.65; margin-bottom: 18px; }
    .banner-btn { display: inline-flex; align-items: center; gap: 8px; background: #fff; color: #2563eb; padding: 9px 18px; border: none; border-radius: 10px; font-size: 12px; font-weight: 600; text-decoration: none; cursor: pointer; font-family: inherit; box-shadow: 0 8px 18px rgba(0,0,0,.15); transition: transform .2s; }
    .banner-btn:hover { transform: translateY(-2px); }
    .banner-art { flex: 0 0 290px; height: 197px; position: relative; }
    .banner-art svg { width: 100%; height: 100%; overflow: visible; }
    .float { animation: floaty 5s ease-in-out infinite; }
    .float.d2 { animation-delay: -1.8s; }
    @keyframes floaty { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }

    /* === ANIMASI PENGEMUDI: pria berjas hitam berdasi merah merokok di samping mobil sport ===
       Siklus 8 detik: lengan naik ke mulut, bara menyala, kepala sedikit mendongak,
       lalu lengan turun dan asap dihembuskan. Asap tipis terus naik dari rokok.
       Kondisi dasar = pose santai (lengan turun), jadi tanpa animasi tetap tampil rapi. */
    .dv-arm-u { transform-origin: 167px 75px; animation: dvArmU 8s ease-in-out infinite; }
    .dv-arm-f { transform-origin: 169px 95px; animation: dvArmF 8s ease-in-out infinite; }
    .dv-head  { transform-origin: 150px 68px; animation: dvHead 8s ease-in-out infinite; }
    .dv-ember { opacity: .25; animation: dvEmber 8s ease-in-out infinite; }
    .dv-wisp-rest { animation: dvWispRest 8s linear infinite; }
    .dv-wisp-up { opacity: 0; animation: dvWispUp 8s linear infinite; }
    .dv-puff { opacity: 0; transform-box: fill-box; transform-origin: center; animation: dvPuff 2.6s linear infinite; }
    .dv-puff.p2 { animation-delay: -.9s; }
    .dv-puff.p3 { animation-delay: -1.8s; }
    .dv-exh { opacity: 0; transform-box: fill-box; transform-origin: center; animation: dvExhale 8s ease-out infinite; }
    .dv-exh.e2 { animation-delay: .25s; }
    .dv-exh.e3 { animation-delay: .5s; }
    .dv-tw { animation: dvTw 3s ease-in-out infinite; }
    .dv-glow { animation: dvGlow 3.2s ease-in-out infinite alternate; }

    @keyframes dvArmU { 0%, 8% { transform: rotate(0); } 24%, 42% { transform: rotate(64deg); } 56%, 100% { transform: rotate(0); } }
    @keyframes dvArmF { 0%, 8% { transform: rotate(0); } 24%, 42% { transform: rotate(136deg); } 56%, 100% { transform: rotate(0); } }
    @keyframes dvHead { 0%, 22% { transform: rotate(0); } 30%, 38% { transform: rotate(-3deg); } 46%, 62% { transform: rotate(-7deg); } 72%, 100% { transform: rotate(0); } }
    @keyframes dvEmber { 0%, 18% { opacity: .25; } 28%, 38% { opacity: 1; } 46%, 100% { opacity: .25; } }
    @keyframes dvWispRest { 0%, 7% { opacity: 1; } 12%, 52% { opacity: 0; } 58%, 100% { opacity: 1; } }
    @keyframes dvWispUp { 0%, 24% { opacity: 0; } 30%, 40% { opacity: 1; } 46%, 100% { opacity: 0; } }
    @keyframes dvPuff { 0% { opacity: 0; transform: translate(0, 0) scale(.5); } 15% { opacity: .75; } 100% { opacity: 0; transform: translate(6px, -30px) scale(2.2); } }
    @keyframes dvExhale { 0%, 44% { opacity: 0; transform: translate(0, 0) scale(.4); } 50% { opacity: .7; } 80%, 100% { opacity: 0; transform: translate(-3px, -34px) scale(3.4); } }
    @keyframes dvTw { 0%, 100% { opacity: .25; } 50% { opacity: 1; } }
    @keyframes dvGlow { from { opacity: .6; } to { opacity: 1; } }

    /* hemat baterai: dijeda saat banner tidak terlihat / tab disembunyikan */
    .banner-art.paused * { animation-play-state: paused !important; }

    .banner-stats { position: relative; z-index: 2; display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 22px; }
    .stat-chip { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 14px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); backdrop-filter: blur(8px); color: #fff; text-align: left; cursor: pointer; font-family: inherit; transition: background .2s, transform .2s; }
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

    /* === KARTU DATA (KPI) === */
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

    /* === CHART STATISTIK === */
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
    .cdl-live i { width: 6px; height: 6px; border-radius: 50%; background: #34d399; animation: cdlPulse 1.8s ease-out infinite; }
    @keyframes cdlPulse { 0% { box-shadow: 0 0 0 0 rgba(52,211,153,.55); } 100% { box-shadow: 0 0 0 8px rgba(52,211,153,0); } }
    .cdl-sum { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
    .cdl-sum b { font-size: 34px; font-weight: 700; line-height: 1; color: #fff; letter-spacing: -.6px; text-shadow: 0 0 24px rgba(125,180,255,.55); }
    .cdl-chg { font-size: 11.5px; font-weight: 600; padding: 3px 10px; border-radius: 20px; }
    .cdl-chg.up { color: #6ee7b7; background: rgba(52,211,153,.14); }
    .cdl-chg.down { color: #fda4af; background: rgba(251,113,133,.15); }

    .cdl-ctrl { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
    .dd { position: relative; }
    .dd-btn { display: flex; align-items: center; gap: 8px; height: 36px; padding: 0 10px 0 11px; border-radius: 12px; border: 1px solid rgba(255,255,255,.16); background: rgba(255,255,255,.08); color: #fff; font-size: 12px; font-weight: 600; cursor: pointer; backdrop-filter: blur(6px); transition: background .15s, border-color .15s; }
    .dd-btn:hover, .dd.open .dd-btn { background: rgba(255,255,255,.16); border-color: rgba(255,255,255,.34); }
    .dd-btn svg { width: 16px; height: 16px; flex: none; }
    .dd-btn .chev { width: 13px; height: 13px; opacity: .7; transition: transform .2s; }
    .dd.open .chev { transform: rotate(180deg); }
    .dd-menu { position: absolute; right: 0; top: calc(100% + 8px); min-width: 176px; padding: 6px; border-radius: 14px; background: #141a5a; border: 1px solid rgba(255,255,255,.16); box-shadow: 0 18px 40px rgba(2,6,40,.5); z-index: 30; display: none; }
    .dd.open .dd-menu { display: block; animation: pop .16s ease; }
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
    .cdl-ping { transform-box: fill-box; transform-origin: center; animation: cdlPing 1.8s ease-out infinite; }
    @keyframes cdlPing { 0% { transform: scale(1); opacity: .7; } 100% { transform: scale(3); opacity: 0; } }
    .cdl-wrap.anim .cn { opacity: 0; animation: cdlRise .5s ease forwards; animation-delay: var(--d, 0ms); }
    @keyframes cdlRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
    .cdl-wrap.anim .cdl-line { stroke-dasharray: 1; stroke-dashoffset: 1; animation: cdlDraw 1.1s ease .15s forwards; }
    @keyframes cdlDraw { to { stroke-dashoffset: 0; } }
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
    @media (prefers-reduced-motion: reduce) { .cdl-wrap.anim .cn, .cdl-wrap.anim .cdl-line, .cdl-ping, .cdl-live i { animation: none !important; opacity: 1; stroke-dasharray: none; stroke-dashoffset: 0; } }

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
    .row-dots { border: none; background: none; color: inherit; font-size: 18px; line-height: 1; cursor: pointer; padding: 2px 8px; border-radius: 6px; font-family: inherit; opacity: .7; }
    .row-dots:hover { opacity: 1; background: rgba(127,127,127,.18); }
    .st { display: inline-flex; align-items: center; gap: 8px; }
    .st i { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
    .tbl-empty { text-align: center; color: var(--text-muted); padding: 26px 0 !important; }
    .pagination { display: flex; justify-content: flex-end; gap: 6px; margin-top: 12px; }
    .page-btn { padding: 5px 11px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); cursor: pointer; font-size: 12px; font-family: inherit; }
    .page-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }

    /* =====================================================
       PANEL KANAN
       ===================================================== */
    .right-side { background: var(--bg-card); border-left: 1px solid var(--border-color); padding: 22px 26px 10px; }
    .r-sec { padding: 20px 0; border-top: 1px solid var(--border-color); }
    .r-sec:first-child { border-top: none; padding-top: 0; }
    .r-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .r-head .section-title { font-size: 14px; }

    .profile-mini { position: relative; display: flex; align-items: center; gap: 10px; }
    .avatar-ph { width: 46px; height: 46px; border-radius: 50%; background: linear-gradient(135deg, #2563eb, #7c3aed); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 14px; box-shadow: 0 0 0 4px var(--accent-soft); flex-shrink: 0; }
    .profile-mini .info { min-width: 0; flex: 1; }
    .profile-mini h4 { font-size: 14px; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .profile-mini p { font-size: 11px; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .notif, .panel-x { position: relative; width: 36px; height: 36px; min-width: 36px; padding: 0; border-radius: 50%; border: none; background: var(--bg-soft); display: grid; place-items: center; color: var(--accent); flex: 0 0 36px; cursor: pointer; }
    .notif:hover, .panel-x:hover { background: var(--accent-soft); }
    .notif svg, .panel-x svg { width: 17px; height: 17px; }
    .panel-x { color: var(--text-muted); }
    .notif-dot { position: absolute; top: 6px; right: 7px; box-sizing: border-box; width: 10px; height: 10px; min-width: 10px; max-width: 10px; min-height: 10px; max-height: 10px; aspect-ratio: 1 / 1; padding: 0; margin: 0; border-radius: 50%; background: #ef4444; border: 2px solid var(--bg-card); font-size: 0; line-height: 0; flex: none; display: block; pointer-events: none; }
    .notif-pop { position: fixed; z-index: 160; width: 360px; max-width: calc(100vw - 24px); max-height: min(70vh, 480px); display: none; flex-direction: column; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 18px; box-shadow: var(--shadow-pop); overflow: hidden; }
    .notif-pop.open { display: flex; animation: pop .18s ease; }
    .np-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--border-color); }
    .np-title { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; color: var(--text-main); }
    .np-count { flex: none; white-space: nowrap; font-size: 10.5px; font-weight: 700; line-height: 1; background: #ef4444; color: #fff; padding: 4px 9px; border-radius: 20px; }
    .np-link { border: none; background: none; color: var(--accent); font-size: 11.5px; font-weight: 600; cursor: pointer; font-family: inherit; padding: 5px 8px; border-radius: 8px; }
    .np-link:hover { background: var(--accent-soft); }
    .np-list { overflow-y: auto; padding: 6px; }
    .np-item { display: grid; grid-template-columns: 36px minmax(0, 1fr) 10px; gap: 12px; align-items: start; width: 100%; text-align: left; padding: 12px 10px; border: none; background: none; border-radius: 12px; cursor: pointer; font-family: inherit; }
    .np-item:hover { background: var(--bg-hover); }
    .np-item.unread { background: var(--accent-soft); }
    .np-ic { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; color: #fff; }
    .np-ic svg { width: 17px; height: 17px; }
    .np-tx { min-width: 0; }
    .np-tx b { display: block; font-size: 12.5px; font-weight: 600; color: var(--text-main); line-height: 1.35; overflow-wrap: anywhere; }
    .np-tx span { display: block; margin-top: 2px; font-size: 11.5px; color: var(--text-muted); line-height: 1.45; overflow-wrap: anywhere; }
    .np-tx small { display: block; margin-top: 5px; font-size: 10.5px; color: var(--text-muted); opacity: .85; }
    .np-dot { display: block; box-sizing: border-box; width: 8px; height: 8px; min-width: 8px; aspect-ratio: 1 / 1; border-radius: 50%; background: var(--accent); margin: 6px 0 0 1px; padding: 0; flex: none; visibility: hidden; }
    .np-item.unread .np-dot { visibility: visible; }
    .np-empty { padding: 34px 16px; text-align: center; color: var(--text-muted); font-size: 12.5px; }
    .np-foot { border-top: 1px solid var(--border-color); padding: 6px; text-align: center; }

    /* KALENDER 7 HARI */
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

    /* TIMELINE */
    .sch-sub { font-size: 11px; color: var(--text-muted); margin-top: 2px; }
    .timeline { display: flex; flex-direction: column; }
    .tl-item { display: grid; grid-template-columns: 42px 16px minmax(0, 1fr); column-gap: 12px; animation: tlIn .35s ease both; animation-delay: calc(var(--i, 0) * 60ms); }
    @keyframes tlIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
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
    .tl-item.done .tl-dot { background: var(--dot); }
    .tl-item.done .tl-rail::after { background: color-mix(in srgb, var(--dot) 55%, transparent); }
    .tl-item.done .tl-time b, .tl-item.done .tl-body h5 { color: var(--text-muted); }
    .tl-item.done .tl-tag { color: var(--text-muted); background: var(--bg-soft); }
    .tl-item.now .tl-dot { background: var(--dot); animation: tlPulse 1.8s ease-out infinite; }
    .tl-item.now .tl-dot::after { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #fff; }
    @keyframes tlPulse { 0% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--dot) 45%, transparent); } 100% { box-shadow: 0 0 0 9px transparent; } }
    .tl-empty { font-size: 12px; color: var(--text-muted); padding: 6px 0; }
    @media (prefers-reduced-motion: reduce) { .tl-item, .tl-item.now .tl-dot { animation: none !important; } }

    /* HUBUNGI */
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

    /* ARMADA */
    .train-wrap { display: flex; gap: 14px; overflow-x: auto; scroll-behavior: smooth; scrollbar-width: none; padding-bottom: 6px; }
    .train-wrap::-webkit-scrollbar { display: none; }
    .armada-card { flex: 0 0 124px; text-align: center; padding: 4px 0; }
    .armada-card .av { width: 54px; height: 54px; border-radius: 50%; color: #fff; display: grid; place-items: center; margin: 0 auto 8px; box-shadow: 0 0 0 4px var(--accent-soft); }
    .armada-card .av svg { width: 24px; height: 24px; }
    .armada-card h5 { font-size: 12px; color: var(--text-main); font-weight: 600; line-height: 1.25; }
    .armada-card p { font-size: 10.5px; color: var(--text-muted); margin-bottom: 8px; }
    .fuel { display: flex; align-items: center; gap: 6px; margin: 0 6px 10px; font-size: 9.5px; color: var(--text-muted); }
    .fuel em { flex: 1; height: 5px; border-radius: 4px; background: var(--bg-soft); overflow: hidden; font-style: normal; }
    .fuel em i { display: block; height: 100%; border-radius: 4px; }
    .btn-detail { width: 100%; padding: 6px 0; border: none; border-radius: 8px; background: var(--accent); color: #fff; font-size: 11px; font-weight: 600; cursor: pointer; font-family: inherit; transition: background .2s, transform .15s; }
    .btn-detail:hover { background: #1d4ed8; transform: translateY(-1px); }

    /* MODAL, MENU, TOAST */
    .modal-ov { position: fixed; inset: 0; z-index: 200; background: rgba(15,23,42,.55); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 20px; }
    .modal-ov.open { display: flex; }
    .modal-box { width: 100%; max-width: 420px; background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-pop); animation: pop .2s ease; }
    @keyframes pop { from { transform: translateY(10px) scale(.97); opacity: 0; } to { transform: none; opacity: 1; } }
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
        .float, .modal-box, .notif-pop.open { animation: none !important; }
        .quick-card, .stat-chip, .btn-detail { transition: none !important; }
        /* animasi pengemudi: tampil statis (pose santai) */
        .dv * { animation: none !important; }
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
    $todayIdx = now()->dayOfWeekIso - 1; // 0 = Senin ... 6 = Minggu
    $dayNames = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];

    // helper route aman: kalau nama route belum ada, kembalikan '#'
    // TODO: sesuaikan nama route pengemudi di bawah ini dengan route aplikasi Anda.
    $rt = fn($name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : '#';

    // Kontak khusus pengemudi: [nama, keterangan, nomor WA, warna, inisial]
    // TODO: ganti nomor WA dengan nomor asli.
    $contacts = [
        ['Admin Kendaraan', 'Penugasan & jadwal',        '62812345705', '#ef4444', 'KD'],
        ['Bengkel Rekanan', 'Servis & derek 24 jam',     '62812345720', '#f97316', 'BK'],
        ['Pos Keamanan',    'Gerbang & parkir',          '62812345721', '#0ea5e9', 'PK'],
        ['Bagian Umum',     'Persuratan & aset',         '62812345679', '#10b981', 'BU'],
        ['Keuangan',        'BBM, tol & uang jalan',     '62812345681', '#ec4899', 'KU'],
        ['Kepegawaian',     'Data & absensi',            '62812345680', '#f59e0b', 'KP'],
        ['IT Support',      'Bantuan sistem',            '62812345678', '#2563eb', 'IT'],
    ];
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
                    <div class="banner-tag"><i></i> SIM-BU · Layanan Pengemudi</div>
                    <h1>{{ $greeting }}, {{ explode(' ', $u->name)[0] }}! 🚗</h1>
                    <p id="bannerDesc">Cek penugasan kendaraan dinas Anda, isi logbook, dan pantau jadwal perjalanan langsung dari sini.</p>
                    <button type="button" class="banner-btn" onclick="gotoTable('Semua')">Lihat Tugas Saya
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </div>

                <!-- ANIMASI PENGEMUDI: pria berjas di samping mobil sport -->
                <div class="banner-art" id="bannerArt" aria-hidden="true">
                    <svg class="dv" viewBox="0 0 250 170" fill="none">
                        <defs>
                            <clipPath id="dvClip"><rect x="6" y="14" width="238" height="138" rx="20"/></clipPath>
                            <clipPath id="dvBody"><path d="M24 136 Q24 129 36 126 L90 116 L113 103 Q128 99 146 101 L188 117 L222 120 Q229 122 229 130 L229 140 L24 140 Z"/></clipPath>
                            <linearGradient id="dvSky" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#1e1b4b" stop-opacity=".92"/>
                                <stop offset=".65" stop-color="#4338ca" stop-opacity=".55"/>
                                <stop offset="1" stop-color="#7c3aed" stop-opacity=".35"/>
                            </linearGradient>
                            <linearGradient id="dvCar" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#fbbf24"/><stop offset="1" stop-color="#ea580c"/>
                            </linearGradient>
                            <linearGradient id="dvBeamL" x1="1" y1="0" x2="0" y2="0">
                                <stop offset="0" stop-color="#fef3c7" stop-opacity=".8"/><stop offset="1" stop-color="#fef3c7" stop-opacity="0"/>
                            </linearGradient>
                            <radialGradient id="dvLampG">
                                <stop offset="0" stop-color="#fde68a" stop-opacity=".55"/><stop offset="1" stop-color="#fde68a" stop-opacity="0"/>
                            </radialGradient>
                        </defs>

                        <ellipse cx="125" cy="159" rx="104" ry="5" fill="rgba(15,23,42,.25)"/>

                        <g clip-path="url(#dvClip)">
                            <!-- langit malam -->
                            <rect x="6" y="14" width="238" height="138" fill="url(#dvSky)"/>
                            <g fill="#fff">
                                <circle class="dv-tw" cx="30" cy="30" r="1"/>
                                <circle class="dv-tw" style="animation-delay:-1s" cx="62" cy="22" r="1"/>
                                <circle class="dv-tw" style="animation-delay:-2s" cx="92" cy="36" r="1"/>
                                <circle class="dv-tw" style="animation-delay:-.5s" cx="124" cy="24" r="1.1"/>
                                <circle class="dv-tw" style="animation-delay:-1.5s" cx="158" cy="32" r="1"/>
                                <circle class="dv-tw" style="animation-delay:-2.4s" cx="186" cy="22" r="1"/>
                                <circle class="dv-tw" style="animation-delay:-.8s" cx="236" cy="60" r="1"/>
                                <circle class="dv-tw" style="animation-delay:-1.8s" cx="20" cy="58" r="1"/>
                            </g>
                            <circle cx="212" cy="38" r="15" fill="#fde68a" opacity=".12"/>
                            <circle cx="212" cy="38" r="7" fill="#fef3c7"/>

                            <!-- gedung kota -->
                            <g fill="#14123b" opacity=".88">
                                <rect x="8" y="92" width="20" height="38"/><rect x="30" y="78" width="16" height="52"/>
                                <rect x="48" y="98" width="22" height="32"/><rect x="74" y="70" width="18" height="60"/>
                                <rect x="96" y="92" width="24" height="38"/><rect x="124" y="84" width="16" height="46"/>
                                <rect x="144" y="100" width="22" height="30"/><rect x="170" y="74" width="20" height="56"/>
                                <rect x="194" y="96" width="22" height="34"/><rect x="218" y="82" width="26" height="48"/>
                            </g>
                            <g fill="#fde68a">
                                <rect class="dv-tw" x="12" y="98" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-1s" x="20" y="104" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-2s" x="34" y="86" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-.6s" x="38" y="96" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-1.4s" x="80" y="78" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-2.2s" x="84" y="92" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-.3s" x="100" y="100" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-1.7s" x="128" y="92" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-2.6s" x="176" y="82" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-.9s" x="182" y="96" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-1.2s" x="198" y="104" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-2.1s" x="222" y="90" width="3" height="3"/>
                                <rect class="dv-tw" style="animation-delay:-.4s" x="232" y="104" width="3" height="3"/>
                            </g>

                            <!-- lampu jalan -->
                            <circle class="dv-glow" cx="21" cy="87" r="28" fill="url(#dvLampG)"/>
                            <rect x="13.3" y="86" width="2.4" height="45" fill="#312e81"/>
                            <rect x="13.3" y="84.5" width="9" height="2" rx="1" fill="#312e81"/>
                            <circle cx="21" cy="87.4" r="2.4" fill="#fef3c7"/>

                            <!-- jalan -->
                            <rect x="6" y="130" width="238" height="22" fill="#0b0b25" opacity=".78"/>
                            <rect x="6" y="130" width="238" height="1.5" fill="rgba(255,255,255,.2)"/>
                            <ellipse class="dv-glow" cx="126" cy="147" rx="104" ry="5" fill="#f97316" opacity=".25"/>

                            <!-- sorot lampu depan (mobil menghadap kiri) -->
                            <path class="dv-glow" d="M28 130 L6 118 L6 140 L28 134 Z" fill="url(#dvBeamL)"/>

                            <!-- MOBIL SPORT (orisinal), menghadap kiri -->
                            <path d="M24 136 Q24 129 36 126 L90 116 L113 103 Q128 99 146 101 L188 117 L222 120 Q229 122 229 130 L229 140 L24 140 Z" fill="url(#dvCar)"/>
                            <g clip-path="url(#dvBody)">
                                <rect x="24" y="133" width="206" height="8" fill="#9a3412" opacity=".4"/>
                                <path d="M40 127 L92 118 L114 105" stroke="#fff" stroke-opacity=".55" stroke-width="1.2" stroke-linecap="round"/>
                                <path d="M120 116 L124 139" stroke="#7c2d12" stroke-opacity=".6" stroke-width=".9"/>
                                <path d="M172 119 L176 138" stroke="#7c2d12" stroke-opacity=".6" stroke-width=".9"/>
                                <path d="M146 124 L186 128 L186 136 L148 134 Z" fill="#431407" opacity=".85"/>
                                <path d="M152 127 L184 130.5 M152 130 L184 133" stroke="#7c2d12" stroke-width=".8"/>
                                <circle cx="64" cy="136" r="13" fill="#0b1220"/>
                                <circle cx="186" cy="136" r="13" fill="#0b1220"/>
                            </g>
                            <path d="M99 116 L115 105 Q128 102 142 103.5 L168 114 L132 115.5 Z" fill="#0b1020"/>
                            <path d="M118 107 L124 105.5 L112 115 L106 115.5 Z" fill="#7dd3fc" opacity=".3"/>
                            <path d="M104 112 L109 109 L111 112 Z" fill="#c2410c"/>
                            <path d="M210 119 L229 117 L229 120.5 L212 123 Z" fill="#7c2d12"/>
                            <rect x="24" y="139" width="40" height="2.5" rx="1" fill="#1f2937"/>
                            <rect x="190" y="139" width="39" height="2.5" rx="1" fill="#1f2937"/>
                            <path d="M27 131 L45 127 L46 130 L28 134 Z" fill="#fef9c3"/>
                            <rect x="224" y="123.5" width="5" height="2.4" rx="1" fill="#ef4444"/>
                            <circle class="dv-glow" cx="227" cy="124.7" r="5" fill="#ef4444" opacity=".35"/>
                            <!-- roda -->
                            <g>
                                <circle cx="64" cy="136" r="10.5" fill="#0b0f19"/><circle cx="64" cy="136" r="7" fill="#e2e8f0"/>
                                <path d="M64 129v14M57 136h14M59 131l10 10M69 131l-10 10" stroke="#64748b" stroke-width="1.2"/>
                                <circle cx="64" cy="136" r="1.8" fill="#475569"/>
                                <path d="M60 130 A7 7 0 0 1 68 130" stroke="#ef4444" stroke-width="2"/>
                            </g>
                            <g>
                                <circle cx="186" cy="136" r="10.5" fill="#0b0f19"/><circle cx="186" cy="136" r="7" fill="#e2e8f0"/>
                                <path d="M186 129v14M179 136h14M181 131l10 10M191 131l-10 10" stroke="#64748b" stroke-width="1.2"/>
                                <circle cx="186" cy="136" r="1.8" fill="#475569"/>
                                <path d="M182 130 A7 7 0 0 1 190 130" stroke="#ef4444" stroke-width="2"/>
                            </g>

                            <!-- PRIA BERJAS (menghadap kita), berdiri di samping mobil -->
                            <g transform="translate(146 150) scale(.86) translate(-150 -150)">
                                <ellipse cx="150" cy="150" rx="22" ry="3" fill="rgba(0,0,0,.4)"/>

                                <!-- tangan kiri (di saku) -->
                                <path d="M133 77 Q128 96 134 108" stroke="#334155" stroke-width="8.2" stroke-linecap="round"/>
                                <path d="M133 77 Q128 96 134 108" stroke="#0b0f19" stroke-width="7" stroke-linecap="round"/>

                                <!-- kaki + sepatu -->
                                <rect x="138" y="110" width="11.5" height="37" rx="3" fill="#0b0f19" stroke="#334155" stroke-width=".8"/>
                                <rect x="150.5" y="110" width="11.5" height="37" rx="3" fill="#0b0f19" stroke="#334155" stroke-width=".8"/>
                                <rect x="136" y="146" width="14" height="4.5" rx="2.2" fill="#020617"/>
                                <rect x="150" y="146" width="14" height="4.5" rx="2.2" fill="#020617"/>

                                <!-- jas -->
                                <path d="M132 78 Q132 70 141 69 L159 69 Q168 70 168 78 L166 114 L134 114 Z" fill="#0b0f19" stroke="#334155" stroke-width=".8"/>
                                <polygon points="144,69.5 156,69.5 150,91" fill="#f8fafc"/>
                                <path d="M144 69.5 L150 91 L141 101 L136 80 Z" fill="#1e293b"/>
                                <path d="M156 69.5 L150 91 L159 101 L164 80 Z" fill="#1e293b"/>
                                <path d="M150 91 V114" stroke="#1e293b" stroke-width="1"/>
                                <circle cx="150" cy="106" r="1" fill="#334155"/>
                                <path d="M136 85 l5 -1.5 v3 z" fill="#fff"/>
                                <!-- dasi merah -->
                                <rect x="148" y="71.5" width="4" height="4.2" rx="1.1" fill="#b91c1c"/>
                                <polygon points="148.4,75.5 151.6,75.5 153.2,97 150,102 146.8,97" fill="#dc2626"/>
                                <path d="M150 77 V98" stroke="#f87171" stroke-opacity=".5" stroke-width=".7"/>

                                <!-- leher + kerah -->
                                <rect x="146.5" y="64" width="7" height="8" fill="#e8b998"/>
                                <polygon points="143,69 149,66.5 150,72" fill="#fff" stroke="#e2e8f0" stroke-width=".4"/>
                                <polygon points="157,69 151,66.5 150,72" fill="#fff" stroke="#e2e8f0" stroke-width=".4"/>

                                <!-- kepala -->
                                <g class="dv-head">
                                    <ellipse cx="141.5" cy="59" rx="1.6" ry="3" fill="#e8b998"/>
                                    <ellipse cx="158.5" cy="59" rx="1.6" ry="3" fill="#e8b998"/>
                                    <ellipse cx="150" cy="58" rx="8.4" ry="10" fill="#f3cfae"/>
                                    <path d="M141.2 56 Q140 45.5 150 45.6 Q160 45.5 158.8 56 Q157 50.5 150 50.4 Q143 50.5 141.2 56 Z" fill="#0b0f1a"/>
                                    <rect x="142.4" y="54.6" width="6.6" height="4" rx="1.4" fill="#020617"/>
                                    <rect x="151" y="54.6" width="6.6" height="4" rx="1.4" fill="#020617"/>
                                    <rect x="149" y="55.4" width="2" height="1" fill="#020617"/>
                                    <path d="M143.5 55.7 h2" stroke="#94a3b8" stroke-width=".6" stroke-linecap="round"/>
                                    <path d="M150 58 L149 62 L151 62" stroke="#c9976f" stroke-width=".7"/>
                                    <path d="M147.2 65 Q150 66.4 152.8 65" stroke="#8b4a2b" stroke-width="1" stroke-linecap="round"/>
                                </g>

                                <!-- tangan kanan memegang rokok: lengan atas -> lengan bawah -->
                                <g class="dv-arm-u">
                                    <path d="M167 77 L169 95" stroke="#334155" stroke-width="8.2" stroke-linecap="round"/>
                                    <path d="M167 77 L169 95" stroke="#0b0f19" stroke-width="7" stroke-linecap="round"/>
                                    <g class="dv-arm-f">
                                        <path d="M169 95 L169 114" stroke="#334155" stroke-width="7.4" stroke-linecap="round"/>
                                        <path d="M169 95 L169 114" stroke="#0b0f19" stroke-width="6.2" stroke-linecap="round"/>
                                        <path d="M169 111.2 L169 113.6" stroke="#f8fafc" stroke-width="6.4"/>
                                        <!-- rokok -->
                                        <rect x="159.5" y="116.3" width="14.5" height="1.8" rx=".9" fill="#f8fafc"/>
                                        <rect x="168.5" y="116.3" width="5.5" height="1.8" rx=".9" fill="#f59e0b"/>
                                        <circle class="dv-ember" cx="159.6" cy="117.2" r="3.4" fill="#f97316"/>
                                        <circle cx="159.6" cy="117.2" r="1.2" fill="#fb923c"/>
                                        <circle cx="169" cy="117" r="3.3" fill="#f3cfae"/>
                                    </g>
                                </g>

                                <!-- asap tipis dari rokok -->
                                <g class="dv-wisp-rest" fill="#e2e8f0">
                                    <circle class="dv-puff p1" cx="159.6" cy="114" r="1.8"/>
                                    <circle class="dv-puff p2" cx="159.6" cy="114" r="1.8"/>
                                    <circle class="dv-puff p3" cx="159.6" cy="114" r="1.8"/>
                                </g>
                                <g class="dv-wisp-up" fill="#e2e8f0">
                                    <circle class="dv-puff p1" cx="166.3" cy="65" r="1.8"/>
                                    <circle class="dv-puff p2" cx="166.3" cy="65" r="1.8"/>
                                    <circle class="dv-puff p3" cx="166.3" cy="65" r="1.8"/>
                                </g>
                                <!-- hembusan asap dari mulut -->
                                <g fill="#fff">
                                    <circle class="dv-exh e1" cx="151" cy="66" r="3"/>
                                    <circle class="dv-exh e2" cx="150" cy="66" r="3"/>
                                    <circle class="dv-exh e3" cx="152" cy="66" r="3"/>
                                </g>
                            </g>
                        </g>
                    </svg>
                </div>
            </div>

            <!-- chip statistik: klik = filter tabel -->
            <div class="banner-stats">
                <button type="button" class="stat-chip" data-filter="Dijadwalkan">
                    <div class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></div>
                    <div><b id="cnt-Dijadwalkan">0</b><span>Dijadwalkan</span></div>
                </button>
                <button type="button" class="stat-chip" data-filter="Berjalan">
                    <div class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 13l2-5a2 2 0 0 1 1.9-1.4h10.2A2 2 0 0 1 19 8l2 5v4H3z"/><circle cx="7.5" cy="17" r="1.5"/><circle cx="16.5" cy="17" r="1.5"/></svg></div>
                    <div><b id="cnt-Berjalan">0</b><span>Berjalan</span></div>
                </button>
                <button type="button" class="stat-chip" data-filter="Selesai">
                    <div class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></div>
                    <div><b id="cnt-Selesai">0</b><span>Selesai</span></div>
                </button>
            </div>
        </div>

        <!-- SEARCH -->
        <div class="search-wrap">
            <svg class="s-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="searchQuick" class="search-input" placeholder="Cari fitur, misalnya tugas, logbook, BBM... (Enter untuk membuka)" autocomplete="off">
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
            @php
                $quickMenus = [
                    ['name'=>'Tugas Saya',     'desc'=>'Penugasan',         'url'=>$rt('driver.tasks.index'),          'class'=>'qc-1', 'icon'=>'<circle cx="6" cy="19" r="2"></circle><circle cx="18" cy="5" r="2"></circle><path d="M8 19h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7"></path>'],
                    ['name'=>'Logbook',        'desc'=>'Catatan KM',        'url'=>$rt('driver.logbook.index'),        'class'=>'qc-2', 'icon'=>'<path d="M9 4h6v3H9z"></path><path d="M8 5H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 12h6M9 16h4"></path>'],
                    ['name'=>'Cek Kendaraan',  'desc'=>'Pemeriksaan harian','url'=>$rt('driver.vehicle-checks.index'), 'class'=>'qc-4', 'icon'=>'<path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>'],
                    ['name'=>'BBM & Servis',   'desc'=>'Riwayat & jadwal',  'url'=>$rt('driver.fuel.index'),           'class'=>'qc-3', 'icon'=>'<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M4 21h10M4 10h10"></path><path d="M14 8l3 2v7a1.5 1.5 0 0 0 3 0V9l-3-3"></path>'],
                    ['name'=>'Laporan',        'desc'=>'Rekap Tugas',       'url'=>$rt('reports.index'),               'class'=>'qc-5', 'icon'=>'<path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>'],
                    ['name'=>'Bantuan',        'desc'=>'Panduan',           'url'=>'#',                                'class'=>'qc-1', 'icon'=>'<path d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>', 'help'=>true],
                ];
            @endphp

            @foreach($quickMenus as $qm)
                <a href="{{ $qm['url'] }}" class="quick-card {{ $qm['class'] }}" data-name="{{ strtolower($qm['name'].' '.$qm['desc']) }}"
                   @if(!empty($qm['help'])) data-help="1" @elseif($qm['url'] === '#') data-soon="1" @endif>
                    <div class="quick-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $qm['icon'] !!}</svg>
                    </div>
                    <strong>{{ $qm['name'] }}</strong>
                    <small>{{ $qm['desc'] }}</small>
                </a>
            @endforeach
        </div>
        <div class="empty-note" id="emptyNote">Fitur tidak ditemukan.</div>

        <!-- RINGKASAN (KARTU DATA) -->
        <div class="section-header">
            <div>
                <div class="section-title">Ringkasan Bulan Ini</div>
                <div class="section-sub">Perbandingan dengan bulan lalu</div>
            </div>
        </div>
        <div class="cq"><div class="kpi-grid" id="kpiGrid"></div></div>

        <!-- CHART STATISTIK -->
        <div class="section-header">
            <div>
                <div class="section-title">Statistik Perjalanan</div>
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
                        <svg id="cdlSvg" role="img" aria-label="Grafik statistik perjalanan harian"></svg>
                        <div class="cdl-tip" id="cdlTip"></div>
                    </div>
                    <div class="cdl-stats" id="cdlStats"></div>
                    <div class="cdl-legend" id="cdlLegend"></div>
                </div>
            </div>
        </div>

        <!-- TABEL -->
        <div class="section-header" id="pengajuan">
            <div class="section-title">Penugasan Terbaru</div>
            <button type="button" class="btn-view" id="btnAll">Lihat Semua</button>
        </div>
        <div class="filter-row" id="filterRow"></div>
        <div class="table-card">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>No. Tugas</th>
                        <th>Jenis Tugas</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="tableBody"></tbody>
            </table>
            <div class="pagination" id="tablePagination"></div>
        </div>
    </div>

    <!-- ================= KANAN ================= -->
    <div class="right-side">

        <!-- PROFIL + NOTIFIKASI + TUTUP PANEL -->
        <div class="r-sec">
            <div class="profile-mini">
                <div class="avatar-ph">{{ $initials }}</div>
                <div class="info">
                    <h4>{{ $u->name }}</h4>
                    <p>{{ $u->roles->pluck('name')->join(', ') ?: 'Pengemudi' }}</p>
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

        <!-- KALENDER 7 HARI -->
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

        <!-- JADWAL TUGAS (TIMELINE) -->
        <div class="r-sec">
            <div class="r-head">
                <div><div class="section-title" id="schTitle">Jadwal Hari Ini</div><div class="sch-sub" id="schSub"></div></div>
                <button type="button" class="btn-view" id="btnToday">Hari Ini</button>
            </div>
            <div class="timeline" id="timeline"></div>
        </div>

        <!-- HUBUNGI -->
        <div class="r-sec">
            <div class="r-head">
                <div>
                    <div class="section-title">Hubungi Bagian</div>
                    <div class="sch-sub" id="cSub"></div>
                </div>
            </div>
            <div id="contactList"></div>
            <div class="c-pag">
                <button type="button" class="btn-scroll" id="cPrev" aria-label="Sebelumnya">&lt;</button>
                <span id="cInfo"></span>
                <button type="button" class="btn-scroll" id="cNext" aria-label="Berikutnya">&gt;</button>
            </div>
        </div>

        <!-- ARMADA DINAS -->
        <div class="r-sec">
            <div class="r-head">
                <div class="section-title">Armada Dinas</div>
                <div class="scroll-controls">
                    <button type="button" class="btn-scroll" onclick="scrollBox('armadaScroll', -150)">&lt;</button>
                    <button type="button" class="btn-scroll" onclick="scrollBox('armadaScroll', 150)">&gt;</button>
                </div>
            </div>
            <div class="train-wrap" id="armadaScroll"></div>
        </div>

    </div>
</div>

<!-- MODAL, MENU BARIS, TOAST -->
<div class="modal-ov" id="modal"><div class="modal-box" id="modalBox"></div></div>
<div class="row-menu" id="rowMenu">
    <button type="button" id="rmDetail">Lihat Detail</button>
    <button type="button" id="rmCopy">Salin No. Tugas</button>
</div>
<div class="toast" id="toast"></div>

<div class="notif-pop" id="notifMenu" role="dialog" aria-label="Notifikasi">
    <div class="np-head">
        <div class="np-title">Notifikasi <span class="np-count" id="npCount"></span></div>
        <button type="button" class="np-link" id="markAll">Tandai semua dibaca</button>
    </div>
    <div class="np-list" id="notifList"></div>
    <div class="np-foot"><button type="button" class="np-link" id="clearAll">Hapus semua</button></div>
</div>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); };
    var fmtNum = function (n, d) { return Number(n).toLocaleString('id-ID', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); };

    /* ---------- util ---------- */
    window.scrollBox = function (id, amount) { $(id).scrollBy({ left: amount, behavior: 'smooth' }); };
    function toast(msg) { var t = $('toast'); t.textContent = msg; t.classList.add('show'); clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2000); }

    function openModal(html) { $('modalBox').innerHTML = html; $('modal').classList.add('open'); }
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
        var q = e.target.value.toLowerCase().trim(), shown = 0;
        document.querySelectorAll('#quickScroll .quick-card').forEach(function (card) {
            var ok = card.getAttribute('data-name').indexOf(q) !== -1;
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

    /* menu yang route-nya belum tersedia */
    document.querySelectorAll('#quickScroll .quick-card[data-soon]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); toast('Halaman ini belum tersedia'); });
    });

    /* Bantuan -> panduan singkat */
    document.querySelectorAll('#quickScroll .quick-card[data-help]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            openModal(
                '<div class="m-top"><div class="av" style="background:#2563eb">?</div><div><h3>Panduan Singkat</h3><p>Cara memakai dashboard pengemudi</p></div></div>' +
                '<p class="m-note">1. Gunakan kolom pencarian (Ctrl K) untuk menemukan fitur, lalu tekan Enter untuk membukanya.</p>' +
                '<p class="m-note">2. Klik angka Dijadwalkan / Berjalan / Selesai untuk menyaring tabel penugasan.</p>' +
                '<p class="m-note">3. Klik tanggal di kalender untuk melihat jadwal tugas hari tersebut. Geser ke samping untuk Sabtu dan Minggu.</p>' +
                '<p class="m-note">4. Arahkan kursor ke grafik untuk melihat detail jarak, BBM, dan tugas per hari.</p>' +
                '<p class="m-note">5. Tombol telepon (WhatsApp) di panel kanan menghubungkan Anda ke admin kendaraan, bengkel, dan bagian terkait. Cek juga kondisi BBM dan jadwal servis di bagian Armada Dinas.</p>' +
                '<div class="m-actions"><button type="button" class="m-btn primary" data-close>Mengerti</button></div>'
            );
        });
    });

    /* ---------- KARTU DATA (KPI) ---------- */
    var kpis = [
        { t: 'Total Tugas',   v: '42',    u: '',      s: 'tugas bulan ini',    d: '+9,3%',  up: true,  good: true, c: '#2563eb', sp: [4, 6, 5, 8, 7, 9, 8, 11, 10, 12],
          ic: '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7"/>' },
        { t: 'Jarak Tempuh',  v: '1.284', u: ' km',   s: 'km bulan ini',       d: '+6,8%',  up: true,  good: true, c: '#f97316', sp: [40, 52, 48, 60, 55, 70, 64, 76, 72, 84],
          ic: '<path d="M3.3 17a9 9 0 1 1 17.4 0"/><path d="M12 14l4-4"/>' },
        { t: 'BBM Terpakai',  v: '96',    u: ' L',    s: 'liter bulan ini',    d: '-4,2%',  up: false, good: true, c: '#10b981', sp: [14, 13, 15, 12, 13, 11, 12, 10, 11, 9],
          ic: '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M4 21h10M4 10h10"/><path d="M14 8l3 2v7a1.5 1.5 0 0 0 3 0V9l-3-3"/>' },
        { t: 'Tepat Waktu',   v: '96',    u: '%',     s: 'tugas tepat waktu',  d: '+2,1%',  up: true,  good: true, c: '#d946ef', sp: [88, 90, 89, 92, 91, 94, 93, 95, 95, 96],
          ic: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' }
    ];
    function sparkPath(arr) {
        var mn = Math.min.apply(null, arr), mx = Math.max.apply(null, arr), rg = (mx - mn) || 1;
        var pts = arr.map(function (v, i) { return [i / (arr.length - 1) * 100, 30 - (v - mn) / rg * 24]; });
        var line = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
        return { line: line, area: line + ' L100 34 L0 34 Z' };
    }
    function renderKpis() {
        $('kpiGrid').innerHTML = kpis.map(function (k, i) {
            var sp = sparkPath(k.sp);
            return '<div class="kpi" style="--tint:' + k.c + '">' +
                '<div class="kpi-top"><div class="kpi-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">' + k.ic + '</svg></div>' +
                '<span class="kpi-delta ' + (k.good ? 'up' : 'down') + '">' + (k.up ? '&#9650; ' : '&#9660; ') + esc(k.d) + '</span></div>' +
                '<div class="kpi-val">' + esc(k.v) + '<small>' + esc(k.u) + '</small></div>' +
                '<div class="kpi-lbl" title="' + esc(k.t) + '">' + esc(k.t) + '</div>' +
                '<div class="kpi-sub" title="' + esc(k.s) + '">' + esc(k.s) + '</div>' +
                '<svg class="spark" viewBox="0 0 100 34" preserveAspectRatio="none" aria-hidden="true">' +
                    '<defs><linearGradient id="spg' + i + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + k.c + '" stop-opacity=".28"/><stop offset="1" stop-color="' + k.c + '" stop-opacity="0"/></linearGradient></defs>' +
                    '<path d="' + sp.area + '" fill="url(#spg' + i + ')"/>' +
                    '<path d="' + sp.line + '" fill="none" stroke="' + k.c + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' +
                '</svg></div>';
        }).join('');
    }

    /* ---------- CHART STATISTIK ----------
       Data di bawah adalah contoh (dibangkitkan acak tetap).
       Ganti getSeries() dengan data dari controller, bentuk per hari:
       { date: Date, o: buka, h: tertinggi, l: terendah, c: tutup, v: aktivitas } */
    var METRICS = {
        jarak: { label: 'Jarak Tempuh',  desc: 'Jarak tempuh harian (km)',   base: 62, vol: 14, seed: 11, ic: kpis[1].ic },
        bbm:   { label: 'BBM Terpakai',  desc: 'Pemakaian BBM harian (liter)', base: 12, vol: 4,  seed: 27, ic: kpis[2].ic },
        tugas: { label: 'Tugas Selesai', desc: 'Tugas selesai per hari',     base: 7,  vol: 3,  seed: 43, ic: kpis[0].ic }
    };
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
    var cs = { metric: 'jarak', range: 14, type: 'candle' }, seriesCache = {}, geo = null;
    var SVG_ATTR = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';

    function rng(seed) {
        return function () {
            seed = (seed + 0x6D2B79F5) | 0;
            var t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
            t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }
    function getSeries(key) {
        if (seriesCache[key]) return seriesCache[key];
        var m = METRICS[key], r = rng(m.seed), out = [], open = m.base, N = 30;
        var today = new Date(); today.setHours(0, 0, 0, 0);
        for (var i = 0; i < N; i++) {
            var close = Math.max(3, Math.round(open + (r() - 0.46) * m.vol * 1.6));
            var hi = Math.round(Math.max(open, close) + r() * m.vol * 0.7);
            var lo = Math.max(1, Math.round(Math.min(open, close) - r() * m.vol * 0.7));
            var d = new Date(today); d.setDate(today.getDate() - (N - 1 - i));
            out.push({ date: d, o: open, h: hi, l: lo, c: close, v: Math.round(m.base * 0.4 + r() * m.base * 0.9) });
            open = close;
        }
        return (seriesCache[key] = out);
    }
    var shortDate = function (d) { return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }); };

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
            renderDrops(); drawChart(true); return;
        }
        if (btn) { var dd = btn.closest('.dd'), was = dd.classList.contains('open'); closeDrops(); if (!was) dd.classList.add('open'); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.dd')) closeDrops(); });

    function hideTip() {
        var t = $('cdlTip'); if (t) t.style.display = 'none';
        ['cdlHi', 'cdlY', 'cdlDot'].forEach(function (id) { var x = $(id); if (x) x.style.display = 'none'; });
    }

    function drawChart(animate) {
        var wrap = $('cdlWrap'), svg = $('cdlSvg');
        if (!wrap || !svg || !wrap.clientWidth) return;
        var W = Math.max(280, wrap.clientWidth), H = 290, ml = 10, mr = 46, mt = 14, mb = 24, volH = 32, gap = 10, i;
        var data = getSeries(cs.metric).slice(-cs.range), n = data.length, m = METRICS[cs.metric];
        var lo = Math.min.apply(null, data.map(function (d) { return d.l; }));
        var hi = Math.max.apply(null, data.map(function (d) { return d.h; }));
        var pad = (hi - lo) * 0.08 || 1; lo = Math.max(0, Math.floor(lo - pad)); hi = Math.ceil(hi + pad);
        var ph = H - mt - mb - volH - gap, base = mt + ph;
        var y = function (v) { return mt + (hi - v) / (hi - lo) * ph; };
        var step = (W - ml - mr) / n, xc = function (k) { return ml + step * k + step / 2; };
        var cw = Math.max(4, Math.min(22, step * 0.58));
        var vmax = Math.max.apply(null, data.map(function (d) { return d.v; }));
        var every = Math.ceil(n / 7), f1 = function (v) { return v.toFixed(1); };

        var s = '<defs>' +
            '<linearGradient id="gUp" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6ee7b7"/><stop offset="1" stop-color="#10b981"/></linearGradient>' +
            '<linearGradient id="gDn" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fda4af"/><stop offset="1" stop-color="#e11d48"/></linearGradient>' +
            '<linearGradient id="gArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#60a5fa" stop-opacity=".5"/><stop offset="1" stop-color="#60a5fa" stop-opacity="0"/></linearGradient>' +
            '<linearGradient id="gLine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#38bdf8"/><stop offset="1" stop-color="#c084fc"/></linearGradient>' +
            '</defs>';

        for (i = 0; i <= 4; i++) {
            var val = lo + (hi - lo) * i / 4, yy = y(val);
            s += '<line class="cg" x1="' + ml + '" x2="' + (W - mr) + '" y1="' + f1(yy) + '" y2="' + f1(yy) + '"/>' +
                 '<text class="ct" x="' + (W - mr + 8) + '" y="' + f1(yy + 3) + '">' + Math.round(val) + '</text>';
        }

        data.forEach(function (d, k) {
            var vh = Math.max(2, d.v / vmax * volH);
            s += '<rect class="cn" style="--d:' + (k * 16) + 'ms" x="' + f1(xc(k) - cw / 2) + '" y="' + f1(H - mb - vh) + '" width="' + f1(cw) + '" height="' + f1(vh) + '" rx="2" fill="' + (d.c >= d.o ? '#34d399' : '#fb7185') + '" fill-opacity=".3"/>';
        });

        if (cs.type === 'area') {
            var cp = data.map(function (d, k) { return [xc(k), y(d.c)]; });
            var hp = data.map(function (d, k) { return [xc(k), y(d.h)]; });
            var lp = data.map(function (d, k) { return [xc(k), y(d.l)]; }).reverse();
            s += '<path class="cn" d="' + smooth(hp) + ' ' + smooth(lp).replace(/^M/, 'L') + ' Z" fill="rgba(129,140,248,.16)"/>';
            s += '<path class="cn" d="' + smooth(cp) + ' L' + f1(xc(n - 1)) + ' ' + f1(base) + ' L' + f1(xc(0)) + ' ' + f1(base) + ' Z" fill="url(#gArea)"/>';
            s += '<path class="cdl-line" pathLength="1" d="' + smooth(cp) + '" fill="none" stroke="url(#gLine)" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>';
            if (n <= 14) data.forEach(function (d, k) { s += '<circle class="cn" style="--d:' + (k * 30 + 300) + 'ms" cx="' + f1(xc(k)) + '" cy="' + f1(y(d.c)) + '" r="3" fill="#0c1445" stroke="#7dd3fc" stroke-width="1.6"/>'; });
            s += '<circle class="cdl-ping" cx="' + f1(xc(n - 1)) + '" cy="' + f1(y(data[n - 1].c)) + '" r="4" fill="#7dd3fc"/>' +
                 '<circle cx="' + f1(xc(n - 1)) + '" cy="' + f1(y(data[n - 1].c)) + '" r="4.5" fill="#fff" stroke="#38bdf8" stroke-width="2"/>';
        } else {
            data.forEach(function (d, k) {
                var up = d.c >= d.o, cx = xc(k), col = up ? '#34d399' : '#fb7185', grad = up ? 'gUp' : 'gDn';
                if (cs.type === 'candle') {
                    var top = y(Math.max(d.o, d.c)), bh = Math.max(2, Math.abs(y(d.o) - y(d.c)));
                    s += '<g class="cn ' + (up ? 'cu' : 'cd') + '" style="--d:' + (k * 22) + 'ms">' +
                        '<line x1="' + f1(cx) + '" x2="' + f1(cx) + '" y1="' + f1(y(d.h)) + '" y2="' + f1(y(d.l)) + '" stroke="' + col + '" stroke-width="1.6" stroke-linecap="round"/>' +
                        '<rect x="' + f1(cx - cw / 2) + '" y="' + f1(top) + '" width="' + f1(cw) + '" height="' + f1(bh) + '" rx="2.5" fill="url(#' + grad + ')"/></g>';
                } else {
                    var bt = y(d.c);
                    s += '<g class="cn ' + (up ? 'cu' : 'cd') + '" style="--d:' + (k * 22) + 'ms">' +
                        '<rect x="' + f1(cx - cw / 2) + '" y="' + f1(bt) + '" width="' + f1(cw) + '" height="' + f1(Math.max(2, base - bt)) + '" rx="4" fill="url(#' + grad + ')"/></g>';
                }
            });
            var w = n > 14 ? 5 : 3, mp = [];
            data.forEach(function (d, k) {
                if (k >= w - 1) { var sum = 0, j; for (j = k - w + 1; j <= k; j++) sum += data[j].c; mp.push([xc(k), y(sum / w)]); }
            });
            if (mp.length > 1) s += '<path class="cdl-line" pathLength="1" d="' + smooth(mp) + '" fill="none" stroke="#fbbf24" stroke-width="2" stroke-linecap="round"/>';
        }

        data.forEach(function (d, k) {
            if ((n - 1 - k) % every === 0) s += '<text class="ct" x="' + f1(xc(k)) + '" y="' + (H - 6) + '" text-anchor="middle">' + shortDate(d.date) + '</text>';
        });

        var ld = data[n - 1], ly = y(ld.c), lc = ld.c >= ld.o ? '#34d399' : '#fb7185';
        s += '<line x1="' + ml + '" x2="' + (W - mr) + '" y1="' + f1(ly) + '" y2="' + f1(ly) + '" stroke="' + lc + '" stroke-width="1" stroke-dasharray="4 4" opacity=".75"/>' +
             '<rect x="' + (W - mr + 2) + '" y="' + f1(ly - 9) + '" width="' + (mr - 4) + '" height="18" rx="5" fill="' + lc + '"/>' +
             '<text x="' + f1(W - mr + 2 + (mr - 4) / 2) + '" y="' + f1(ly + 3.5) + '" text-anchor="middle" font-size="10.5" font-weight="700" fill="#06122e" font-family="inherit">' + ld.c + '</text>';

        s += '<rect id="cdlHi" x="0" y="' + mt + '" width="' + f1(step) + '" height="' + (H - mt - mb) + '" rx="6" fill="rgba(255,255,255,.07)" style="display:none"/>' +
             '<line id="cdlY" x1="' + ml + '" x2="' + (W - mr) + '" y1="0" y2="0" stroke="rgba(255,255,255,.4)" stroke-dasharray="3 3" style="display:none"/>' +
             '<circle id="cdlDot" r="4.5" fill="#fff" stroke="#38bdf8" stroke-width="2" style="display:none"/>';

        wrap.classList.toggle('anim', !!animate);
        svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
        svg.innerHTML = s;
        geo = { W: W, ml: ml, step: step, n: n, data: data, y: y, xc: xc };

        var first = data[0].o, last = data[n - 1].c, diff = last - first, pct = first ? diff / first * 100 : 0;
        $('cdlLast').textContent = fmtNum(last);
        var chg = $('cdlChg');
        chg.className = 'cdl-chg ' + (diff >= 0 ? 'up' : 'down');
        chg.textContent = (diff >= 0 ? '\u25B2 +' : '\u25BC ') + fmtNum(diff) + ' (' + (diff >= 0 ? '+' : '') + fmtNum(pct, 1) + '%) dalam ' + n + ' hari';
        $('cdlMetricName').textContent = m.desc;
        $('cdlSub').textContent = {
            candle: 'Candlestick harian: buka = awal hari, tutup = akhir hari, sumbu tipis = tertinggi dan terendah.',
            area:   'Grafik area: garis = nilai akhir hari, bayangan = rentang tertinggi sampai terendah.',
            bar:    'Grafik batang: tinggi batang = nilai akhir hari, warna menunjukkan naik atau turun.'
        }[cs.type];

        var mx = Math.max.apply(null, data.map(function (d) { return d.h; })), mn = Math.min.apply(null, data.map(function (d) { return d.l; }));
        var avg = data.reduce(function (a, d) { return a + d.c; }, 0) / n, tot = data.reduce(function (a, d) { return a + d.v; }, 0);
        var stats = [
            ['Tertinggi', fmtNum(mx), '#10b981', '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>'],
            ['Terendah', fmtNum(mn), '#f43f5e', '<path d="M3 7l6 6 4-4 8 8"/><path d="M15 17h6v-6"/>'],
            ['Rata-rata', fmtNum(avg, 1), '#3b82f6', '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>'],
            ['Total aktivitas', fmtNum(tot), '#8b5cf6', '<path d="M5 12l5 5 9-10"/>']
        ];
        $('cdlStats').innerHTML = stats.map(function (t) {
            return '<div class="cdl-stat" style="--c:' + t[2] + '"><div class="si"><svg ' + SVG_ATTR + '>' + t[3] + '</svg></div><div><b>' + t[1] + '</b><span>' + t[0] + '</span></div></div>';
        }).join('');

        $('cdlLegend').innerHTML = (cs.type === 'area'
            ? '<span><i class="ln" style="background:linear-gradient(90deg,#38bdf8,#c084fc)"></i>Nilai akhir hari</span><span><i style="background:rgba(129,140,248,.5)"></i>Rentang harian</span>'
            : '<span><i style="background:#34d399"></i>Naik</span><span><i style="background:#fb7185"></i>Turun</span><span><i class="ln" style="background:#fbbf24"></i>Rata-rata bergerak ' + (n > 14 ? 5 : 3) + ' hari</span>') +
            '<span><i style="background:rgba(232,236,255,.35)"></i>Batang bawah: volume aktivitas</span>';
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
                '<div><span>Buka</span>' + d.o + '</div><div><span>Tertinggi</span>' + d.h + '</div>' +
                '<div><span>Terendah</span>' + d.l + '</div><div><span>Tutup</span>' + d.c + '</div>' +
                '<div><span>Aktivitas</span>' + d.v + '</div>';
            tip.style.display = 'block';
            var tw = tip.offsetWidth, left = cx + 16;
            if (left + tw > r.width) left = cx - tw - 16;
            tip.style.left = Math.max(0, left) + 'px';
        });
        wrap.addEventListener('pointerleave', hideTip);
        var redraw = function () { if (!geo || Math.abs(wrap.clientWidth - geo.W) > 1) drawChart(false); };
        if ('ResizeObserver' in window) { new ResizeObserver(redraw).observe(wrap); }
        else { window.addEventListener('resize', redraw); }
    })();

    /* ---------- TABEL PENUGASAN ---------- */
    var C = { Dijadwalkan: '#3b82f6', Berjalan: '#f59e0b', Selesai: '#10b981' };
    var isoOff = function (o) {
        var d = new Date(); d.setHours(0, 0, 0, 0); d.setDate(d.getDate() + o);
        var p = function (n) { return (n < 10 ? '0' : '') + n; };
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    };
    /* off = selisih hari dari hari ini (0 = hari ini). Ganti dengan data dari controller. */
    var tableData = [
        { no: 'SPT-2026-118', cat: 'Antar Kepala Bagian',        off: 0,  jam: '08:00', status: 'Berjalan',    who: 'Drs. Hendra Wijaya', veh: 'Toyota Innova · N 1021 AB', dest: 'Kantor Wilayah',        note: 'Mengantar Kepala Bagian menghadiri rapat koordinasi. Perkiraan kembali pukul 12:00.' },
        { no: 'SPT-2026-119', cat: 'Jemput Tamu Instansi',       off: 0,  jam: '13:30', status: 'Dijadwalkan', who: 'Rina Kusuma',        veh: 'Toyota Innova · N 1021 AB', dest: 'Stasiun Lumajang',      note: 'Menjemput dua tamu instansi dan mengantar ke Lobi Utama.' },
        { no: 'SPT-2026-120', cat: 'Pengantaran Dokumen',        off: 1,  jam: '09:00', status: 'Dijadwalkan', who: 'Bagian Persuratan',  veh: 'Toyota Avanza · N 1034 AB', dest: 'Kantor Wilayah',        note: 'Mengantar berkas surat dinas dan membawa tanda terima.' },
        { no: 'SPT-2026-121', cat: 'Dinas Luar Tim Verifikasi',  off: 2,  jam: '07:30', status: 'Dijadwalkan', who: 'Tim Verifikasi',     veh: 'Mitsubishi Pajero · N 1002 AB', dest: 'Kec. Sukodono',     note: 'Mengantar tim verifikasi lapangan, perjalanan pergi-pulang satu hari.' },
        { no: 'SPT-2026-115', cat: 'Antar Rombongan Pelatihan',  off: -1, jam: '08:30', status: 'Selesai',     who: 'Siti Rahma',         veh: 'Isuzu Elf · N 7710 AB',     dest: 'Aula Diklat',           note: 'Mengantar 12 peserta pelatihan ke lokasi dan menjemput kembali sore hari.' },
        { no: 'SPT-2026-112', cat: 'Ambil Barang Inventaris',    off: -2, jam: '10:30', status: 'Selesai',     who: 'Admin Inventaris',   veh: 'Toyota Avanza · N 1034 AB', dest: 'Gudang Pusat',          note: 'Mengambil dan membawa ATK serta perlengkapan kantor.' },
        { no: 'SPT-2026-109', cat: 'Antar Pejabat ke Audiensi',  off: -4, jam: '09:00', status: 'Selesai',     who: 'Kasubbag Umum',      veh: 'Toyota Innova · N 1021 AB', dest: 'Kantor Wilayah',        note: 'Mengantar pejabat menghadiri audiensi dan kembali ke kantor.' }
    ];
    tableData.forEach(function (r) { r.date = isoOff(r.off); });

    var state = { filter: 'Semua', page: 1, per: 4, all: false, selected: null, menuNo: null };
    var fmtDate = function (iso) { var p = iso.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); };
    var filtered = function () { return tableData.filter(function (r) { return state.filter === 'Semua' || r.status === state.filter; }); };
    var STATUSES = ['Dijadwalkan', 'Berjalan', 'Selesai'];

    function renderCounts() {
        STATUSES.forEach(function (s) {
            $('cnt-' + s).textContent = tableData.filter(function (r) { return r.status === s; }).length;
        });
        document.querySelectorAll('.stat-chip').forEach(function (c) { c.classList.toggle('on', c.getAttribute('data-filter') === state.filter); });

        /* teks banner mengikuti kondisi tugas */
        var bd = $('bannerDesc');
        if (bd) {
            var run = tableData.filter(function (r) { return r.status === 'Berjalan'; }).length;
            var plan = tableData.filter(function (r) { return r.status === 'Dijadwalkan'; }).length;
            bd.textContent = run
                ? 'Anda sedang menjalankan ' + run + ' tugas dan masih ada ' + plan + ' tugas dijadwalkan. Utamakan keselamatan, dan isi logbook setelah tiba di tujuan.'
                : plan
                    ? 'Ada ' + plan + ' tugas dijadwalkan untuk Anda. Pastikan kendaraan sudah dicek sebelum berangkat.'
                    : 'Belum ada tugas aktif saat ini. Gunakan waktu luang untuk cek kendaraan dan melengkapi logbook.';
        }
    }
    function renderFilters() {
        var row = $('filterRow'); row.innerHTML = '';
        ['Semua'].concat(STATUSES).forEach(function (s) {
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
        if (!rows.length) { tbody.innerHTML = '<tr><td colspan="5" class="tbl-empty">Tidak ada penugasan.</td></tr>'; }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            if (row.no === state.selected) tr.className = 'selected';
            tr.innerHTML = '<td>' + esc(row.no) + '</td><td>' + esc(row.cat) + '</td><td>' + fmtDate(row.date) + ' · ' + esc(row.jam) + '</td>' +
                '<td><span class="st"><i style="background:' + C[row.status] + '"></i>' + row.status + '</span></td>' +
                '<td><button type="button" class="row-dots" aria-label="Menu">&#8942;</button></td>';
            tr.addEventListener('click', function (e) {
                if (e.target.closest('.row-dots')) { e.stopPropagation(); showRowMenu(e.target.closest('.row-dots'), row.no); return; }
                state.selected = row.no; renderTable();
            });
            tbody.appendChild(tr);
        });
        pag.innerHTML = '';
        if (!state.all) {
            for (var i = 1; i <= pages; i++) {
                (function (i) {
                    var b = document.createElement('button');
                    b.type = 'button'; b.className = 'page-btn' + (i === state.page ? ' active' : ''); b.textContent = i;
                    b.onclick = function () { state.page = i; renderTable(); };
                    pag.appendChild(b);
                })(i);
            }
        }
        $('btnAll').textContent = state.all ? 'Ringkas' : 'Lihat Semua';
    }

    function showRowMenu(btn, no) {
        state.menuNo = no;
        var r = btn.getBoundingClientRect(), m = $('rowMenu');
        m.classList.add('open');
        m.style.top = Math.min(r.bottom + 4, window.innerHeight - 110) + 'px';
        m.style.left = Math.max(8, r.right - 170) + 'px';
    }
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#rowMenu') && !e.target.closest('.row-dots')) $('rowMenu').classList.remove('open');
        if (!e.target.closest('#notifMenu') && !e.target.closest('#notifBtn')) $('notifMenu').classList.remove('open');
    });
    $('rmDetail').onclick = function () {
        $('rowMenu').classList.remove('open');
        var r = tableData.filter(function (x) { return x.no === state.menuNo; })[0]; if (!r) return;
        openModal(
            '<div class="m-top"><div class="av" style="background:' + C[r.status] + '">' + r.status.charAt(0) + '</div><div><h3>' + esc(r.no) + '</h3><p>' + esc(r.cat) + '</p></div></div>' +
            '<p class="m-note">' + esc(r.note) + '</p>' +
            '<div class="m-row"><span>Penumpang / Pemohon</span><b>' + esc(r.who) + '</b></div>' +
            '<div class="m-row"><span>Tujuan</span><b>' + esc(r.dest) + '</b></div>' +
            '<div class="m-row"><span>Kendaraan</span><b>' + esc(r.veh) + '</b></div>' +
            '<div class="m-row"><span>Jadwal</span><b>' + fmtDate(r.date) + ' · ' + esc(r.jam) + ' WIB</b></div>' +
            '<div class="m-row"><span>Status</span><b>' + r.status + '</b></div>' +
            '<div class="m-actions"><button type="button" class="m-btn" data-close>Tutup</button></div>'
        );
    };
    $('rmCopy').onclick = function () {
        $('rowMenu').classList.remove('open');
        var txt = state.menuNo;
        function ok() { toast('Nomor ' + txt + ' disalin'); }
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(txt).then(ok, ok); }
        else { var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(t); ok(); }
    };
    $('btnAll').onclick = function () { state.all = !state.all; renderTable(); };
    document.querySelectorAll('.stat-chip').forEach(function (c) { c.addEventListener('click', function () { setFilter(c.getAttribute('data-filter')); $('pengajuan').scrollIntoView({ behavior: 'smooth', block: 'start' }); }); });
    window.gotoTable = function (s) { state.filter = s; state.page = 1; renderTable(); $('pengajuan').scrollIntoView({ behavior: 'smooth', block: 'start' }); };

    /* ---------- KALENDER 7 HARI + JADWAL TUGAS ---------- */
    var todayIdx = {{ $todayIdx }};
    var dots = ['#2563eb', '#8b5cf6', '#ec4899', '#10b981'];
    /* format: [jam, kegiatan, 'lokasi • jenis'] */
    var schedule = [
        /* Senin  */ [['06:30','Pemanasan & Cek Kendaraan','Garasi • Pemeriksaan'], ['08:00','Antar Kepala Bagian ke Rapat','Kantor Bupati • Antar Pejabat'], ['11:00','Jemput Tamu Instansi','Stasiun Lumajang • Jemput Tamu'], ['14:00','Isi BBM Kendaraan','SPBU Terdekat • BBM'], ['16:30','Isi Logbook Harian','Pos Pengemudi • Logbook']],
        /* Selasa */ [['06:45','Cek Oli & Tekanan Ban','Garasi • Pemeriksaan'], ['09:00','Antar Dokumen ke Kantor Wilayah','Kantor Wilayah • Pengantaran'], ['13:00','Antar Tim Verifikasi Lapangan','Kec. Sukodono • Dinas Luar'], ['16:00','Cuci & Bersihkan Kendaraan','Garasi • Perawatan']],
        /* Rabu   */ [['07:00','Briefing Pengemudi','Pos Pengemudi • Briefing'], ['08:30','Antar Rombongan Pelatihan','Aula Diklat • Antar Rombongan'], ['12:00','Servis Berkala Kendaraan','Bengkel Rekanan • Servis'], ['15:30','Jemput Rombongan Pelatihan','Aula Diklat • Jemput']],
        /* Kamis  */ [['06:30','Cek Kendaraan','Garasi • Pemeriksaan'], ['08:00','Antar Pejabat ke Audiensi','Kantor Wilayah • Antar Pejabat'], ['11:30','Antar Kurir Surat Dinas','Kantor Pos • Pengantaran'], ['14:00','Isi Logbook & Rekap KM','Pos Pengemudi • Logbook']],
        /* Jumat  */ [['06:30','Cek Kendaraan','Garasi • Pemeriksaan'], ['08:30','Antar Tamu Instansi','Lobi Utama • Protokol'], ['10:30','Ambil Barang Inventaris','Gudang • Inventaris'], ['14:00','Rekap BBM & KM Mingguan','Pos Pengemudi • Laporan']],
        /* Sabtu  */ [['07:30','Cek Kendaraan Piket','Garasi • Pemeriksaan'], ['09:00','Siaga Antar Jemput Kegiatan','Halaman Kantor • Siaga'], ['11:00','Antar Peserta Kerja Bakti','Lokasi Kerja Bakti • Antar'], ['13:00','Cuci Kendaraan & Isi Logbook','Garasi • Perawatan']],
        /* Minggu */ [['08:00','Cek Kendaraan Siaga','Garasi • Pemeriksaan'], ['10:00','Siaga Panggilan Darurat','Pos Pengemudi • Siaga'], ['16:00','Rekap Piket Akhir Pekan','Pos Pengemudi • Laporan']]
    ];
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

    function renderSchedule(instant) {
        document.querySelectorAll('.cal-item').forEach(function (b) { b.classList.toggle('active', +b.getAttribute('data-idx') === selDay); });
        var tl = $('timeline'), title = $('schTitle'), sub = $('schSub');
        $('btnToday').style.display = selDay === todayIdx ? 'none' : '';
        tl.innerHTML = '';

        var btn = document.querySelector('.cal-item[data-idx="' + selDay + '"]'), p = btn.getAttribute('data-date').split('-');
        var d = new Date(+p[0], +p[1] - 1, +p[2]);
        title.textContent = selDay === todayIdx ? 'Jadwal Tugas Hari Ini' : 'Jadwal ' + d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' });
        centerDay(btn, instant);

        var items = schedule[selDay];
        if (!items.length) { sub.textContent = ''; tl.innerHTML = '<div class="tl-empty">Tidak ada jadwal.</div>'; return; }

        var nowMin = new Date().getHours() * 60 + new Date().getMinutes(), cur = -1;
        items.forEach(function (it, i) { var t = it[0].split(':'); if (+t[0] * 60 + +t[1] <= nowMin) cur = i; });
        var curStart = 0;
        if (cur >= 0) { var ct = items[cur][0].split(':'); curStart = +ct[0] * 60 + +ct[1]; }
        var live = selDay === todayIdx && cur >= 0 && (nowMin - curStart) < 90;

        var doneCount = 0;
        items.forEach(function (it, i) {
            var st = 'next';
            if (selDay < todayIdx) st = 'done';
            else if (selDay === todayIdx) {
                if (i < cur) st = 'done';
                else if (i === cur) st = live ? 'now' : 'done';
            }
            if (st === 'done') doneCount++;

            var parts = it[2].split(' • '), place = parts[0] || '', unit = parts[1] || '';
            var el = document.createElement('div');
            el.className = 'tl-item ' + st;
            el.style.setProperty('--dot', dots[i % dots.length]);
            el.style.setProperty('--i', i);
            el.innerHTML =
                '<div class="tl-time"><b>' + it[0] + '</b><small>WIB</small></div>' +
                '<div class="tl-rail"><span class="tl-dot">' + (st === 'done' ? checkSvg : '') + '</span></div>' +
                '<div class="tl-body"><h5>' + esc(it[1]) + '</h5><div class="tl-meta">' +
                    (st === 'now' ? '<span class="tl-live">Berlangsung</span>' : '') +
                    '<span class="tl-place">' + pinSvg + esc(place) + '</span>' +
                    (unit ? '<span class="tl-tag">' + esc(unit) + '</span>' : '') +
                '</div></div>';
            tl.appendChild(el);
        });

        var txt = items.length + ' kegiatan';
        if (selDay <= todayIdx) txt += doneCount === items.length ? ' · semua selesai' : ' · ' + doneCount + ' selesai';
        sub.textContent = txt;
    }
    document.querySelectorAll('.cal-item').forEach(function (b) { b.addEventListener('click', function () { selDay = +b.getAttribute('data-idx'); renderSchedule(); }); });
    $('btnToday').onclick = function () { selDay = todayIdx; renderSchedule(); };

    /* ---------- NOTIFIKASI ---------- */
    var notifs = [
        ...@json($dispositionNotifs),
        { k: 'task',    t: 'Tugas baru ditetapkan', d: 'SPT-2026-120 · Pengantaran dokumen ke Kantor Wilayah besok pukul 09:00.', s: '5 menit lalu', r: false },
        { k: 'service', t: 'Jadwal servis kendaraan', d: 'Toyota Avanza N 1034 AB jatuh tempo servis berkala pada 28 Nov 2026.', s: '2 jam lalu', r: false },
        { k: 'alert',   t: 'Masa berlaku SIM', d: 'SIM B1 Anda akan berakhir dalam 45 hari. Segera lakukan perpanjangan.', s: 'Kemarin', r: true }
    ];
    var nIcons = {
        mail:    ['#2563eb', '<path d="M3 8l9 6 9-6M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z"/>'],
        task:    ['#2563eb', '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7"/>'],
        service: ['#f97316', '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.4 2.4-2.6-.6-.6-2.6z"/>'],
        alert:   ['#eab308', '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>']
    };
    function renderNotifs() {
        var l = $('notifList'); l.innerHTML = '';
        if (!notifs.length) l.innerHTML = '<div class="np-empty">Tidak ada notifikasi.</div>';
        notifs.forEach(function (n) {
            var ic = nIcons[n.k], b = document.createElement('button');
            b.type = 'button'; b.className = 'np-item' + (n.r ? '' : ' unread');
            b.innerHTML = '<span class="np-ic" style="background:' + ic[0] + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' + ic[1] + '</svg></span>' +
                '<span class="np-tx"><b>' + esc(n.t) + '</b><span>' + esc(n.d) + '</span><small>' + esc(n.s) + '</small></span><i class="np-dot"></i>';
            b.onclick = function () { n.r = true; if (n.u) { window.location.href = n.u; return; } renderNotifs(); };
            l.appendChild(b);
        });
        var u = notifs.filter(function (n) { return !n.r; }).length;
        $('notifBadge').style.display = u ? 'block' : 'none';
        $('panelOpenDot').style.display = u ? 'block' : 'none';
        $('npCount').style.display = u ? 'inline-block' : 'none';
        $('npCount').textContent = u + ' baru';
        $('markAll').style.visibility = u ? 'visible' : 'hidden';
        $('clearAll').parentNode.style.display = notifs.length ? 'block' : 'none';
    }
    function closeNotif() { $('notifMenu').classList.remove('open'); }
    function placeNotif() {
        var r = $('notifBtn').getBoundingClientRect(), m = $('notifMenu'), w = m.offsetWidth || 360;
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
    $('markAll').onclick = function () { notifs.forEach(function (n) { n.r = true; }); renderNotifs(); toast('Semua notifikasi ditandai dibaca'); };
    $('clearAll').onclick = function () { notifs = []; renderNotifs(); closeNotif(); toast('Notifikasi dihapus'); };
    window.addEventListener('resize', closeNotif);
    document.querySelector('.right-side').addEventListener('scroll', closeNotif);

    /* ---------- HUBUNGI BAGIAN (berpaginasi) ---------- */
    var contacts = @json($contacts);
    var waIcon = @json($waIcon);
    var userName = @json($u->name);
    var cState = { page: 1, per: 4 };
    function renderContacts() {
        var pages = Math.max(1, Math.ceil(contacts.length / cState.per));
        if (cState.page > pages) cState.page = pages;
        var start = (cState.page - 1) * cState.per, rows = contacts.slice(start, start + cState.per);
        $('contactList').innerHTML = rows.map(function (c) {
            var msg = encodeURIComponent('Halo ' + c[0] + ', saya ' + userName + ' (Pengemudi) dari SIM-BU.');
            return '<div class="row-item"><div class="av" style="background:' + c[3] + '">' + esc(c[4]) + '</div>' +
                '<div class="tx"><h5>' + esc(c[0]) + '</h5><p>' + esc(c[1]) + '</p></div>' +
                '<a href="https://wa.me/' + c[2] + '?text=' + msg + '" target="_blank" rel="noopener" class="wa-btn" title="Hubungi ' + esc(c[0]) + ' via WhatsApp">' + waIcon + '</a></div>';
        }).join('');
        $('cSub').textContent = contacts.length + ' kontak layanan pengemudi';
        $('cInfo').textContent = (start + 1) + '–' + (start + rows.length) + ' dari ' + contacts.length;
        $('cPrev').disabled = cState.page <= 1;
        $('cNext').disabled = cState.page >= pages;
    }
    $('cPrev').onclick = function () { cState.page--; renderContacts(); };
    $('cNext').onclick = function () { cState.page++; renderContacts(); };

    /* ---------- ARMADA DINAS ---------- */
    var carIc = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 13l2-5a2 2 0 0 1 1.9-1.4h10.2A2 2 0 0 1 19 8l2 5v4H3z"/><circle cx="7.5" cy="17" r="1.5"/><circle cx="16.5" cy="17" r="1.5"/></svg>';
    var armada = [
        { n: 'Toyota Innova',     p: 'N 1021 AB', c: '#2563eb', km: '48.210 km', f: 68, svc: '12 Des 2026', pajak: '14 Mar 2027', st: 'Dipakai Anda' },
        { n: 'Toyota Avanza',     p: 'N 1034 AB', c: '#10b981', km: '62.980 km', f: 45, svc: '28 Nov 2026', pajak: '02 Jun 2027', st: 'Tersedia' },
        { n: 'Mitsubishi Pajero', p: 'N 1002 AB', c: '#f59e0b', km: '35.440 km', f: 82, svc: '15 Jan 2027', pajak: '20 Agu 2027', st: 'Bertugas' },
        { n: 'Isuzu Elf',         p: 'N 7710 AB', c: '#8b5cf6', km: '91.300 km', f: 28, svc: '25 Nov 2026', pajak: '09 Feb 2027', st: 'Servis' }
    ];
    var fuelCol = function (f) { return f < 35 ? '#ef4444' : f < 60 ? '#f59e0b' : '#10b981'; };
    var aw = $('armadaScroll');
    armada.forEach(function (m, idx) {
        var el = document.createElement('div');
        el.className = 'armada-card';
        el.innerHTML = '<div class="av" style="background:' + m.c + '">' + carIc + '</div><h5>' + esc(m.n) + '</h5><p>' + esc(m.p) + '</p>' +
            '<div class="fuel"><em><i style="width:' + m.f + '%;background:' + fuelCol(m.f) + '"></i></em>' + m.f + '%</div>' +
            '<button type="button" class="btn-detail" data-i="' + idx + '">Detail</button>';
        aw.appendChild(el);
    });
    aw.addEventListener('click', function (e) {
        var b = e.target.closest('.btn-detail'); if (!b) return;
        var m = armada[+b.getAttribute('data-i')];
        openModal(
            '<div class="m-top"><div class="av" style="background:' + m.c + '">' + carIc.replace('<svg ', '<svg width="26" height="26" ') + '</div><div><h3>' + esc(m.n) + '</h3><p>Kendaraan Dinas · ' + esc(m.p) + '</p></div></div>' +
            '<div class="m-row"><span>Status</span><b>' + esc(m.st) + '</b></div>' +
            '<div class="m-row"><span>Kilometer</span><b>' + esc(m.km) + '</b></div>' +
            '<div class="m-row"><span>Level BBM</span><b style="color:' + fuelCol(m.f) + '">' + m.f + '%</b></div>' +
            '<div class="m-row"><span>Servis berikutnya</span><b>' + esc(m.svc) + '</b></div>' +
            '<div class="m-row"><span>Pajak / STNK</span><b>' + esc(m.pajak) + '</b></div>' +
            '<div class="m-actions"><button type="button" class="m-btn" data-close>Tutup</button></div>'
        );
    });

    /* ---------- jeda animasi banner saat tidak terlihat ---------- */
    var art = $('bannerArt');
    if (art) {
        var vis = true, tabOn = true;
        var syncArt = function () { art.classList.toggle('paused', !(vis && tabOn)); };
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (en) { vis = en[0].isIntersecting; syncArt(); }, { threshold: 0.1 }).observe(art);
        }
        document.addEventListener('visibilitychange', function () { tabOn = !document.hidden; syncArt(); });
    }

    /* ---------- init ---------- */
    var savedPanel = null;
    try { savedPanel = localStorage.getItem(PANEL_KEY); } catch (e) {}
    if (savedPanel === '0') grid.classList.add('panel-closed');

    renderTable(); renderKpis(); renderDrops(); renderSchedule(true); renderNotifs(); renderContacts();
    drawChart(true); updCalNav();

    /* hormati alert flash */
    if (grid.previousElementSibling && grid.previousElementSibling.classList.contains('alert')) { grid.style.marginTop = '0'; }
})();
</script>
@endsection
