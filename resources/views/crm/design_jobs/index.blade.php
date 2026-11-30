@extends('crm.layout')
@section('title', 'Design Jobs')
@section('content')
@php
    $u = Auth::guard('crm')->user();
    $canCreate = $u->isDesigner() || $u->canManageDesignJobs();
    $statusColors = [
        'designing'   => ['#1e40af', '#eaf0ff'],
        'mockup'      => ['#6b21a8', '#f4ecfd'],
        'printing'    => ['#9a3412', '#fdeee2'],
        'lamination'  => ['#0e7490', '#e5f5f9'],
        'embossing'   => ['var(--primary-purple)', '#f1ecfe'],
        'debossing'   => ['#a21caf', '#fbedfb'],
        'foiling'     => ['#b45309', '#fdf3e0'],
        'die_cutting' => ['#be123c', '#fdecef'],
        'pasting'     => ['#4d7c0f', '#f2f8e5'],
        'packing'     => ['#0f766e', '#e6f6f3'],
        'shipped'     => ['#1d4ed8', '#e9effe'],
        'delivered'   => ['#0f6d38', '#e9f7ee'],
    ];
    // Production stage pills: [text colour, background, Font Awesome 5 icon]
    $stageColors = [
        'dummy'       => ['#6d28d9', '#f3eefe', 'fa-cube'],
        'printing'    => ['#c2410c', '#fff1e7', 'fa-print'],
        'lamination'  => ['#0e7490', '#e6f6fa', 'fa-layer-group'],
        'spot_uv'     => ['#a21caf', '#fceefc', 'fa-sun'],
        'foiling'     => ['#a16207', '#fdf6e3', 'fa-gem'],
        'embossing'   => ['#4338ca', '#eef0fe', 'fa-stamp'],
        'die_cutting' => ['#be123c', '#fdedf0', 'fa-cut'],
        'pasting'     => ['#4d7c0f', '#f1f8e6', 'fa-tape'],
        'close'       => ['#047857', '#e5f7ef', 'fa-check-circle'],
    ];
    $totalJobs = $statusCounts->sum();
    $activeJobs = $totalJobs - ($statusCounts['delivered'] ?? 0);
    $deliveredJobs = $statusCounts['delivered'] ?? 0;
    $initials = function ($name) {
        $name = trim((string) $name);
        if ($name === '') return '—';
        $parts = preg_split('/\s+/', $name);
        $a = mb_substr($parts[0], 0, 1);
        $b = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($a . $b);
    };
    $fileIcon = function ($name) {
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        foreach (['fa-file-image' => ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'bmp'], 'fa-file-pdf' => ['pdf'],
                  'fa-file-excel' => ['xls', 'xlsx', 'csv'], 'fa-file-word' => ['doc', 'docx'], 'fa-file-archive' => ['zip', 'rar', '7z']] as $icon => $exts) {
            if (in_array($ext, $exts, true)) return $icon;
        }
        return 'fa-file';
    };
@endphp

<style>
    .dj { --ink:#1a1d24; --muted:#8a909c; --soft:#f4f5f7; --line:#ecedf1; --card:#fff;
        --accent: var(--primary-purple, #f45a24); --accent-soft: var(--primary-soft, #fff1ec);
        max-width: none; width: 100%; margin: 0; color: var(--ink);
        font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Roboto,sans-serif; }
    .dj *, .dj *::before, .dj *::after { box-sizing:border-box; }

    /* Summary strip */
    .dj-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:.9rem; margin:.2rem 0 1.4rem; }
    .dj-stat { position:relative; display:flex; align-items:center; gap:1rem; background:var(--card); border:1px solid var(--line); border-radius:16px; padding:1.1rem 1.25rem;
        box-shadow:0 1px 3px rgba(20,23,33,.04), 0 20px 40px -34px rgba(20,23,33,.35); transition:transform .15s, box-shadow .15s; overflow:hidden; }
    .dj-stat:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(20,23,33,.08); }
    .dj-stat-icon { flex:0 0 46px; width:46px; height:46px; border-radius:13px; display:grid; place-items:center; font-size:1.05rem;
        background: var(--accent-soft); color: var(--accent); }
    .dj-stat .body { display:flex; flex-direction:column; gap:.35rem; min-width:0; }
    .dj-stat .n { font-size:1.75rem; font-weight:850; letter-spacing:-.02em; line-height:1; color:var(--ink); font-variant-numeric:tabular-nums; }
    .dj-stat .l { font-size:.68rem; text-transform:uppercase; letter-spacing:.09em; color:var(--muted); font-weight:700; }
    .dj-stat.accent .n { color:var(--accent); }
    .dj-stat.accent .dj-stat-icon { background:var(--accent); color:#fff; box-shadow: 0 8px 18px var(--primary-shadow, rgba(244,90,36,.35)); }
    .dj-stat.success .dj-stat-icon { background:#dcfce7; color:#059669; }

    .dj-banner { font-size:.86rem; padding:.8rem 1.05rem; border-radius:11px; margin-bottom:1rem; }
    .dj-ok { background:#eef9f0; border:1px solid #cbe8d1; color:#1c5b32; }
    .dj-err { background:#fdf0f0; border:1px solid #f0cccc; color:#8f2626; }

    /* Toolbar */
    .dj-toolbar { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:1.1rem;
        padding:.85rem 1rem; background:var(--card); border:1px solid var(--line); border-radius:16px; box-shadow:0 1px 3px rgba(20,23,33,.03); }
    .dj-chips { display:flex; gap:.4rem; flex-wrap:wrap; }
    .dj-chip { display:inline-flex; align-items:center; gap:.4rem; font-size:.76rem; font-weight:600; text-decoration:none;
        color:#5b616e; background:#fbfcfe; border:1px solid var(--line); padding:.45rem .85rem; border-radius:999px; transition:all .14s; }
    .dj-chip:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
    .dj-chip.active { background: var(--accent); border-color: var(--accent); color:#fff; box-shadow: 0 6px 14px var(--primary-shadow, rgba(244,90,36,.35)); }
    .dj-chip.active:hover { color:#fff; background: var(--primary-hover, var(--accent)); border-color: var(--primary-hover, var(--accent)); }
    .dj-chip .c { font-size:.68rem; font-weight:700; min-width:1.2rem; height:1.2rem; padding:0 .35rem; border-radius:999px;
        display:inline-grid; place-items:center; background:var(--soft); color:#6b7280; font-variant-numeric:tabular-nums; }
    .dj-chip.active .c { background:rgba(255,255,255,.24); color:#fff; }
    .dj-search { position:relative; flex:1 1 100%; width:100%; }
    .dj-filter-row { display:flex; align-items:center; gap:.65rem; width:100%; }
    .dj-filter { flex:0 0 220px; position:relative; }
    .dj-filter > i { position:absolute; z-index:1; left:.85rem; top:50%; transform:translateY(-50%); color:var(--accent); font-size:.8rem; pointer-events:none; }
    .dj-filter select { width:100%; height:44px; padding:.55rem 2rem .55rem 2.25rem; border:1px solid #e1e5eb; border-radius:11px; background:#fbfcfd; color:#374151; font-family:inherit; font-size:.82rem; font-weight:700; outline:none; cursor:pointer; transition:border-color .15s,box-shadow .15s,background .15s; }
    .dj-filter select:hover { border-color:#d1d7e0; background:#fff; }
    .dj-filter select:focus { border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-soft); }
    .dj-date-filter { flex:0 0 190px; position:relative; }
    .dj-date-filter > i { position:absolute; z-index:1; left:.85rem; top:50%; transform:translateY(-50%); color:var(--accent); font-size:.82rem; pointer-events:none; }
    .dj-date-filter select { width:100%; height:44px; padding:.55rem 2rem .55rem 2.25rem; border:1px solid #e1e5eb; border-radius:11px; background:#fbfcfd; color:#374151; font-family:inherit; font-size:.8rem; font-weight:700; outline:none; cursor:pointer; transition:border-color .15s,box-shadow .15s,background .15s; }
    .dj-date-filter select:hover { border-color:#d1d7e0; background:#fff; }
    .dj-date-filter select:focus { border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-soft); }
    /* Own dropdown arrow, set in from the right edge (the browser's arrow sits right against the border) */
    .dj-filter select, .dj-filter select:hover, .dj-filter select:focus,
    .dj-date-filter select, .dj-date-filter select:hover, .dj-date-filter select:focus {
        -webkit-appearance:none; -moz-appearance:none; appearance:none; padding-right:2.6rem;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1.5 1.5 6 6l4.5-4.5' fill='none' stroke='%23475569' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right 1rem center; background-size:11px 7px; }
    .dj-custom-date { flex:0 0 175px; }
    .dj-custom-date[hidden] { display:none; }
    .dj-custom-date input { width:100%; height:44px; padding:.55rem .7rem; border:1px solid #e1e5eb; border-radius:11px; background:#fbfcfd; color:#374151; font-family:inherit; font-size:.8rem; font-weight:650; outline:none; cursor:pointer; transition:border-color .15s,box-shadow .15s,background .15s; }
    .dj-custom-date input:hover { border-color:#d1d7e0; background:#fff; }
    .dj-custom-date input:focus { border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-soft); }
    .dj-search i { position:absolute; left:.9rem; top:50%; transform:translateY(-50%); color:#9aa3b2; font-size:.82rem; }
    .dj-search input { height:44px; border:1px solid #e1e5eb; border-radius:11px; padding:.6rem .8rem .6rem 2.35rem; font-size:.85rem;
        font-family:inherit; outline:none; width:100%; transition:all .13s; background:#fbfcfd; }
    .dj-search input:hover { border-color:#d1d7e0; background:#fff; }
    .dj-search input:focus { border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-soft); }

    /* Table card */
    .dj-card { background:var(--card); border:1px solid var(--line); border-radius:16px; overflow:hidden;
        box-shadow:0 1px 3px rgba(20,23,33,.04), 0 18px 40px -30px rgba(20,23,33,.25); }
    .dj-wrap { overflow-x:auto; }
    /* Fits a 1280px screen at 100% zoom; only narrower screens scroll sideways. */
    .dj-table { width:100%; border-collapse:collapse; min-width:860px; }
    .dj-table thead th { background:#fbfbfc; font-size:.64rem; text-transform:uppercase; letter-spacing:.08em; white-space:nowrap;
        font-weight:700; color:#959baa; text-align:left; padding:.7rem .75rem; border-bottom:1px solid var(--line); }
    .dj-table thead th.dj-sortable a { color:inherit; text-decoration:none; display:inline-flex; align-items:center; gap:.3rem; }
    .dj-table thead th.dj-sortable a:hover, .dj-table thead th.dj-sortable.is-sorted a { color:#111827; }
    .dj-sort-icons { display:inline-flex; flex-direction:column; line-height:.55; font-size:.7rem; color:#c3cbd6; }
    .dj-sort-icons i.on { color:var(--accent); }
    .dj-table tbody td { height:66px; padding:.6rem .75rem; border-bottom:1px solid #f1f2f5; font-size:.84rem; vertical-align:middle; }
    .dj-table th:first-child, .dj-table td:first-child { padding-left:1.25rem; }
    .dj-table th:last-child, .dj-table td:last-child { padding-right:1.1rem; }
    .dj-table .dj-tight { width:1%; white-space:nowrap; }
    .dj-table thead th.dj-th-center { text-align:center; }
    .dj-table tbody tr:last-child td { border-bottom:none; }
    .dj-table tbody tr { transition:background .12s; }
    .dj-table tbody tr:hover { background:#fafbfc; }
    .dj-sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
    .dj-none { color:#c4c9d2; }

    /* Job number with a box tile */
    .dj-jobcell { display:flex; align-items:center; gap:.7rem; }
    .dj-jobicon { flex:0 0 36px; width:36px; height:36px; border-radius:11px; display:grid; place-items:center; font-size:.85rem;
        background:var(--accent-soft); color:var(--accent); border:1px solid color-mix(in srgb, var(--accent) 14%, transparent); }
    .dj-table tbody tr:hover .dj-jobicon { background:var(--accent); color:#fff; }
    .dj-job a { display:block; color:var(--ink); text-decoration:none; font-size:.85rem; font-weight:750; letter-spacing:-.01em; }
    .dj-job a:hover { color:var(--accent); }
    .dj-job .ref { font-size:.68rem; font-weight:700; color:var(--accent); margin-top:.15rem; }
    .dj-job .sub { font-size:.7rem; color:var(--muted); margin-top:.15rem; }

    /* Title: one line for the name, one line for client + details (full text on hover). Takes the space the other columns leave. */
    .dj-title { width:100%; max-width:0; }
    .dj-title .name, .dj-title .meta { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dj-title .name { font-weight:650; color:#22262e; }
    .dj-title .meta { margin-top:.25rem; font-size:.74rem; color:var(--muted); }
    .dj-client { display:inline-block; margin-right:.4rem; padding:.08rem .42rem; border-radius:5px; background:#f1f3f6; color:#4b5563;
        font-size:.66rem; font-weight:700; vertical-align:1px; }

    /* Stage pill: sized to its own label; an invisible native select sits on top, so a click opens the normal list. */
    .dj-stage { --sc:#6b7280; --sb:#f3f4f6; position:relative; display:inline-flex; align-items:center; gap:.45rem; height:30px;
        padding:0 .75rem 0 .35rem; border-radius:999px; background:var(--sb); color:var(--sc); white-space:nowrap;
        border:1px solid color-mix(in srgb, var(--sc) 20%, transparent); font-size:.73rem; font-weight:700; line-height:1; }
    .dj-stage .si { flex:0 0 22px; width:22px; height:22px; border-radius:50%; display:grid; place-items:center; font-size:.62rem;
        background:#fff; color:var(--sc); box-shadow:0 1px 2px color-mix(in srgb, var(--sc) 25%, transparent); }
    .dj-stage.is-empty { --sc:#7b8290; --sb:#fff; border:1px dashed #d3d8df; }
    .dj-stage.is-empty .si { background:#f3f4f6; box-shadow:none; color:#9aa1ad; }
    .dj-stage-form { margin:0; display:inline-block; }
    .dj-stage.is-select { padding-right:.6rem; cursor:pointer; transition:border-color .14s, box-shadow .14s, filter .14s; }
    .dj-stage.is-select > .caret { font-size:.55rem; opacity:.65; margin-left:.05rem; }
    .dj-stage.is-select:hover { filter:brightness(.97); border-color:color-mix(in srgb, var(--sc) 50%, transparent); }
    .dj-stage.is-select:focus-within { box-shadow:0 0 0 3px color-mix(in srgb, var(--sc) 18%, transparent); }
    .al-massa-crm .dj .dj-stage-select, .al-massa-crm .dj .dj-stage-select:focus, .al-massa-crm .dj .dj-stage-select:focus-visible {
        position:absolute; inset:0; width:100%; height:100%; min-height:0; margin:0; padding:0; border:0 !important;
        box-shadow:none !important; opacity:0; cursor:pointer; font-size:.8rem; }
    .dj-stage-select option { color:#1f2937; background:#fff; }

    /* Designer */
    .dj-designer { display:flex; align-items:center; gap:.5rem; color:#2f343d; font-weight:550; }
    .dj-dname { max-width:120px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dj-ava { width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-size:.64rem; font-weight:750;
        background:var(--accent-soft); color:var(--accent); flex:0 0 26px; }
    .dj-designer.is-empty { color:#a9afba; font-weight:500; font-size:.8rem; }
    .dj-designer.is-empty .dj-ava { background:#fff; border:1px dashed #d3d8df; color:#b6bcc6; font-size:.6rem; }

    /* Due: calendar icon + date in normal ink; only the status line is coloured */
    .dj-due { display:grid; grid-template-columns:auto auto; column-gap:.45rem; row-gap:.2rem; align-items:center; justify-content:start; }
    .dj-due i { grid-row:span 2; width:30px; height:30px; border-radius:9px; display:grid; place-items:center; font-size:.78rem;
        color:var(--dc); background:var(--db); }
    .dj-due strong { font-size:.8rem; font-weight:650; color:#2f343d; line-height:1.1; }
    .dj-due span { font-size:.68rem; font-weight:700; color:var(--dc); line-height:1.1; }

    /* Files: a small "1 file" chip that opens the list */
    .dj-filechip { display:inline-flex; align-items:center; gap:.4rem; height:30px; padding:0 .7rem; border:1px solid #e3e8ef; border-radius:9px;
        background:#f7f9fc; color:#475569; font-family:inherit; font-size:.74rem; font-weight:650; cursor:pointer; transition:all .14s; }
    .dj-filechip i { color:#64748b; font-size:.72rem; transition:color .14s; }
    .dj-filechip:hover { border-color:#bfdbfe; color:#1d4ed8; background:#eff6ff; }
    .dj-filechip:hover i { color:#1d4ed8; }
    .dj-filelist { min-width:220px; max-width:320px; }
    .dj-filelist a span { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dj-filelist a i { color:#9aa1ad; width:14px; text-align:center; }

    /* Row actions: one neutral button group (View | Dummy | More); the label shows as a tooltip on hover. */
    .dj-actions { display:flex; align-items:stretch; width:max-content; margin-left:auto; background:#fff; border:1px solid #e2e5ea;
        border-radius:9px; box-shadow:0 1px 2px rgba(16,24,40,.05); }
    .dj-actions > * + * { border-left:1px solid #e2e5ea; }
    .dj-actions form { display:inline-flex; margin:0; }
    .dj-ibtn { position:relative; display:grid; place-items:center; width:34px; height:30px; padding:0; font-size:.8rem;
        color:#667085; background:transparent; border:0; border-radius:0; text-decoration:none; cursor:pointer; transition:background .14s, color .14s; }
    .dj-actions > a.dj-ibtn:first-child { border-radius:8px 0 0 8px; }
    .dj-actions > .dj-menu:last-child > .dj-ibtn { border-radius:0 8px 8px 0; }
    .dj-ibtn:hover { color:#101828; background:#f5f6f8; }
    .dj-ibtn:focus-visible { color:#101828; background:#f5f6f8; outline:2px solid var(--accent); outline-offset:-2px; }
    .dj-ibtn[data-tip]:hover::after, .dj-ibtn[data-tip]:focus-visible::after { content:attr(data-tip); position:absolute; bottom:calc(100% + 6px); left:50%;
        transform:translateX(-50%); padding:.28rem .5rem; border-radius:6px; background:#1f2430; color:#fff; font-size:.68rem; font-weight:600;
        white-space:nowrap; pointer-events:none; z-index:5; }

    .dj-empty { text-align:center; padding:3.5rem 1rem; color:var(--muted); font-size:.9rem; }
    .dj-pagination { padding:1rem; display:flex; justify-content:center; }

    /* ===== Phones and small tablets: compact stats, two-column filters, and each job as a card ===== */
    @media (max-width:760px){
        .dj-stats { grid-template-columns:repeat(3, minmax(0,1fr)); gap:.5rem; margin:0 0 .9rem; }
        .dj-stat { flex-direction:column; align-items:flex-start; gap:.55rem; padding:.75rem .8rem; border-radius:14px; }
        .dj-stat:hover { transform:none; }
        .dj-stat-icon { flex:0 0 32px; width:32px; height:32px; border-radius:10px; font-size:.82rem; }
        .dj-stat .body { gap:.25rem; }
        .dj-stat .n { font-size:1.3rem; }
        .dj-stat .l { font-size:.56rem; letter-spacing:.06em; }

        .dj-toolbar { padding:.6rem; border-radius:14px; margin-bottom:.9rem; }
        .dj-filter-row { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:.5rem; }
        .dj-filter, .dj-date-filter, .dj-custom-date { flex:none; width:auto; min-width:0; }
        .dj-custom-date, .dj-search { grid-column:1 / -1; }
        .dj-filter select, .dj-date-filter select, .dj-custom-date input, .dj-search input { height:42px; }
        .dj-filter > i, .dj-date-filter > i { left:.7rem; }
        .dj-filter select, .dj-date-filter select, .dj-filter select:hover, .dj-date-filter select:hover, .dj-filter select:focus, .dj-date-filter select:focus {
            padding:.5rem 2.1rem .5rem 1.95rem; background-position:right .8rem center; font-size:.78rem; text-overflow:ellipsis; }

        .dj-card { background:transparent; border:0; border-radius:0; box-shadow:none; overflow:visible; }
        .dj-wrap { overflow:visible; }
        .dj-table, .dj-table tbody { display:block; min-width:0; }
        .dj-table thead { display:none; }
        /* Card: job + stage / title / designer, due, files, actions wrapping onto as few lines as fit (empty cells are hidden) */
        .dj-table tbody tr { display:flex; flex-wrap:wrap; align-items:center; gap:.7rem .6rem; margin-bottom:.7rem; padding:.85rem .9rem; background:var(--card); border:1px solid var(--line); border-radius:14px;
            box-shadow:0 1px 3px rgba(20,23,33,.04), 0 12px 28px -26px rgba(20,23,33,.35); }
        .dj-table tbody tr:hover { background:var(--card); }
        .dj-table tbody td, .dj-table .dj-tight { display:block; height:auto; width:auto; max-width:none; padding:0; border:0; }
        .dj-table th:first-child, .dj-table td:first-child, .dj-table th:last-child, .dj-table td:last-child { padding-left:0; padding-right:0; }
        .dj-table tbody td[colspan] { flex:1 1 100%; }
        .dj-table tbody td.dj-blank { display:none; }
        .dj-job { order:1; flex:1 1 auto; min-width:0; }
        .dj-c-stage { order:2; }
        .dj-title { order:3; flex:1 1 100%; padding-bottom:.75rem !important; border-bottom:1px solid #f1f2f5 !important; }
        .dj-title .name { white-space:normal; }
        .dj-title .meta { white-space:normal; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; line-height:1.45; }
        .dj-c-designer { order:4; flex:1 1 auto; min-width:0; }
        .dj-c-due { order:5; }
        .dj-c-files { order:6; }
        .dj-c-actions { order:7; margin-left:auto; }
        .dj-dname { max-width:150px; }
        .dj-pagination { padding:.5rem 0; }
    }
    @media (max-width:380px){
        .dj-stat { padding:.65rem; }
        .dj-stat .n { font-size:1.15rem; }
        .dj-stat .l { font-size:.52rem; }
    }
    /* NOTE: this button renders in the layout top bar, OUTSIDE .dj — must use theme vars, not .dj-scoped --accent */
    .dj-new { display:inline-flex; align-items:center; gap:.4rem; background:var(--primary-purple, #f45a24); color:#fff !important; border:none; text-decoration:none;
        padding:.6rem 1.15rem; font-size:.84rem; font-weight:600; border-radius:10px; transition:all .15s;
        box-shadow:0 8px 18px -8px var(--primary-shadow, rgba(244,90,36,.5)); }
    .dj-new:hover { background:var(--primary-hover, #e04a17); filter:brightness(1.03); color:#fff !important; transform:translateY(-1px); }
</style>

@if($canCreate)
    @section('header_actions')
        <a href="{{ route('crm.design_jobs.create') }}" class="dj-new"><i class="fas fa-plus"></i> New Job</a>
    @endsection
@endif

<div class="dj">
    @if(session('success'))<div class="dj-banner dj-ok">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="dj-banner dj-err">{{ session('error') }}</div>@endif

    <div class="dj-stats">
        <div class="dj-stat"><div class="dj-stat-icon"><i class="fas fa-briefcase"></i></div><div class="body"><div class="n">{{ $totalJobs }}</div><div class="l">Total Jobs</div></div></div>
        <div class="dj-stat accent"><div class="dj-stat-icon"><i class="fas fa-cogs"></i></div><div class="body"><div class="n">{{ $activeJobs }}</div><div class="l">In Production</div></div></div>
        <div class="dj-stat success"><div class="dj-stat-icon"><i class="fas fa-truck"></i></div><div class="body"><div class="n">{{ $deliveredJobs }}</div><div class="l">Delivered</div></div></div>
    </div>

    <div class="dj-toolbar">
        <form class="dj-filter-row" method="GET" action="{{ route('crm.design_jobs.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="dj-filter">
                <i class="fas fa-filter" aria-hidden="true"></i>
                <select id="djStageFilter" name="stage" onchange="this.form.submit()">
                    <option value="all" {{ $stage === 'all' ? 'selected' : '' }}>All statuses</option>
                    <option value="unassigned" {{ $stage === 'unassigned' ? 'selected' : '' }}>Not set</option>
                    @foreach(\App\DesignJob::STAGES as $stageKey => $stageLabel)
                        <option value="{{ $stageKey }}" {{ $stage === $stageKey ? 'selected' : '' }}>{{ $stageLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="dj-date-filter">
                <i class="far fa-calendar-alt" aria-hidden="true"></i>
                <select id="djDueFilter" name="due" aria-label="Filter by due date">
                    <option value="all" {{ $dueFilter === 'all' ? 'selected' : '' }}>All</option>
                    <option value="custom" {{ $dueFilter === 'custom' ? 'selected' : '' }}>Custom Date</option>
                    <option value="due" {{ $dueFilter === 'due' ? 'selected' : '' }}>Due</option>
                    <option value="overdue" {{ $dueFilter === 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
            </div>
            <div class="dj-custom-date" id="djCustomDueWrap" {{ $dueFilter === 'custom' ? '' : 'hidden' }}>
                <input id="djCustomDueDate" type="date" name="custom_due_date" value="{{ $customDueDate }}" aria-label="Select custom due date">
            </div>
            <div class="dj-search">
                <i class="fas fa-search"></i>
                <input name="search" value="{{ request('search') }}" placeholder="Search job, TCB ref, ticket, client…" oninput="if(!this.value){this.form.submit()}">
            </div>
        </form>
    </div>

    <div class="dj-card">
        <div class="dj-wrap">
        <table class="dj-table">
            <thead><tr>
                @include('crm.design_jobs._sort_th', ['key' => 'job', 'label' => 'Job', 'ascLabel' => 'AMS jobs, lowest number first', 'descLabel' => 'AMS jobs, highest number first'])
                {{-- <th>Estimate</th> --}}
                <th>Title</th>
                <th class="dj-tight dj-th-center">Current Stage</th>
                @include('crm.design_jobs._sort_th', ['key' => 'designer', 'label' => 'Designer', 'ascLabel' => 'A to Z', 'descLabel' => 'Z to A', 'class' => 'dj-th-center'])
                {{-- <th>Delivery</th> --}}
                @include('crm.design_jobs._sort_th', ['key' => 'due', 'label' => 'Due', 'ascLabel' => 'earliest first', 'descLabel' => 'latest first', 'class' => 'dj-th-center'])
                <th class="dj-tight dj-th-center">Files</th>
                <th class="dj-tight"><span class="dj-sr">Actions</span></th>
            </tr></thead>
            <tbody>
            @forelse($jobs as $job)
                @php
                    [$sc, $sb] = $statusColors[$job->status] ?? ['#4b5563', '#eef0f2'];
                    $pct = $job->progressPercent();
                    $challan = $job->challan;
                @endphp
                <tr data-challan="{{ $challan ? json_encode($challan->only(['challan_date', 'delivery_date', 'vehicle_no', 'customer_name', 'contact_person', 'po_reference', 'delivery_address', 'remarks', 'prepared_by', 'driver_name', 'driver_contact', 'received_by', 'items'])) : '' }}"
                    data-challan-update-url="{{ $challan ? route('crm.challans.update', $challan->id) : '' }}">
                    <td class="dj-job dj-tight">
                        <div class="dj-jobcell">
                            <span class="dj-jobicon" aria-hidden="true"><i class="fas fa-box-open"></i></span>
                            <div>
                                <a href="{{ route('crm.design_jobs.job_card.edit', $job->id) }}">{{ $job->job_number }}</a>
                                @if($job->tcb_reference)<div class="ref" title="TCB Reference No">{{ $job->tcb_reference }}</div>@endif
                                <div class="sub">{{ $job->created_at->format('d M Y') }}</div>
                            </div>
                        </div>
                    </td>
                    {{-- <td class="dj-est">
                        @if($job->ticket)
                            <a href="{{ route('crm.estimate_tickets.show', $job->ticket->id) }}">{{ $job->ticket->ticket_number }}</a>
                            <div class="sub">{{ $job->ticket->client_name }}</div>
                        @elseif($job->estimate_number)
                            <span class="manual">{{ $job->estimate_number }}</span>
                        @else <span class="sub">—</span> @endif
                    </td> --}}
                    <td class="dj-title">
                        <div class="name" title="{{ $job->title }}">{{ $job->title }}</div>
                        @if($job->client_name || $job->details)
                            <div class="meta" @if($job->details) title="{{ \Illuminate\Support\Str::limit($job->details, 400) }}" @endif>@if($job->client_name)<span class="dj-client" title="Client">{{ $job->client_name }}</span>@endif{{ \Illuminate\Support\Str::limit($job->details, 200) }}</div>
                        @endif
                    </td>
                    @php
                        $stageKey = $job->production_stage;
                        $stageLabel = $stageKey ? (\App\DesignJob::STAGES[$stageKey] ?? $stageKey) : null;
                        $stageStyle = $stageKey && isset($stageColors[$stageKey]) ? '--sc:' . $stageColors[$stageKey][0] . ';--sb:' . $stageColors[$stageKey][1] : '';
                        $stageIcon = $stageKey ? ($stageColors[$stageKey][2] ?? 'fa-circle') : 'fa-plus';
                    @endphp
                    <td class="dj-tight dj-c-stage">
                        {{-- Only an admin, accounts or the job's designer can change the stage (same rule as DesignJobController::updateStage). --}}
                        @if(!$u->canManageDesignJobs() && (int) $job->designer_id !== (int) $u->id)
                            <span class="dj-stage {{ $stageKey ? '' : 'is-empty' }}" style="{{ $stageStyle }}"><span class="si" aria-hidden="true"><i class="fas {{ $stageKey ? $stageIcon : 'fa-minus' }}"></i></span>{{ $stageLabel ?? 'Not set' }}</span>
                        @else
                        <form method="POST" action="{{ route('crm.design_jobs.stage', $job->id) }}" class="dj-stage-form">
                            @csrf
                            <label class="dj-stage is-select {{ $stageKey ? '' : 'is-empty' }}" style="{{ $stageStyle }}" title="Change stage">
                                <span class="si" aria-hidden="true"><i class="fas {{ $stageIcon }}"></i></span>
                                <span>{{ $stageLabel ?? 'Set stage' }}</span>
                                <i class="fas fa-chevron-down caret" aria-hidden="true"></i>
                                <select name="production_stage" class="dj-stage-select" aria-label="Production stage of {{ $job->job_number }}"
                                        data-prev="{{ $stageKey }}"
                                        data-challan-url="{{ route('crm.design_jobs.challan.store', $job->id) }}"
                                        data-job-no="{{ $job->job_number }}"
                                        data-customer="{{ optional($job->ticket)->client_name }}"
                                        data-title="{{ $job->title }}"
                                        data-designer="{{ $job->designer->name ?? '' }}">
                                    <option value="">Set stage</option>
                                    @foreach(\App\DesignJob::STAGES as $optKey => $optLabel)
                                        <option value="{{ $optKey }}" {{ $stageKey === $optKey ? 'selected' : '' }}>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </form>
                        @endif
                    </td>
                    <td class="dj-tight dj-c-designer">
                        @if($job->designer)
                            <div class="dj-designer" title="{{ $job->designer->name }}">
                                <span class="dj-ava">{{ $initials($job->designer->name) }}</span>
                                <span class="dj-dname">{{ $job->designer->name }}</span>
                            </div>
                        @else
                            <div class="dj-designer is-empty"><span class="dj-ava"><i class="fas fa-user-plus" aria-hidden="true"></i></span><span>Unassigned</span></div>
                        @endif
                    </td>
                    {{-- <td class="dj-deliv">
                        @if($job->estimated_delivery_date){{ $job->estimated_delivery_date->format('d M Y') }}@else<span class="none">—</span>@endif
                    </td> --}}
                    <td class="dj-tight dj-c-due {{ $job->due_date ? '' : 'dj-blank' }}">
                        @php($__dm = $job->dueMeta())
                        @if($job->due_date)
                            <div class="dj-due" style="--dc:{{ $__dm['color'] }};--db:{{ $__dm['bg'] }}">
                                <i class="far fa-calendar-alt" aria-hidden="true"></i>
                                <strong>{{ $job->due_date->format('d M Y') }}</strong>
                                <span>{{ $__dm['label'] }}</span>
                            </div>
                        @else<span class="dj-none">—</span>@endif
                    </td>
                    @php($files = $job->jobCard ? $job->jobCard->attachments : collect())
                    <td class="dj-tight dj-c-files {{ $files->isNotEmpty() ? '' : 'dj-blank' }}">
                        @if($files->isNotEmpty())
                            <div class="dj-menu">
                                <button type="button" class="dj-filechip dj-menu-btn" data-align-left aria-haspopup="true" title="{{ $files->pluck('original_name')->implode(', ') }}">
                                    <i class="fas fa-paperclip" aria-hidden="true"></i> {{ $files->count() }} {{ \Illuminate\Support\Str::plural('file', $files->count()) }}
                                </button>
                                <div class="dj-menu-list dj-filelist" hidden>
                                    @foreach($files as $file)
                                        <a href="{{ route('crm.design_jobs.attachments.download', [$job->id, $file->id]) }}" title="{{ $file->original_name }}" data-no-ajax-nav>
                                            <i class="far {{ $fileIcon($file->original_name) }}" aria-hidden="true"></i><span>{{ $file->original_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else<span class="dj-none">—</span>@endif
                    </td>
                    <td class="dj-tight dj-c-actions"><div class="dj-actions">
                        <a class="dj-ibtn" href="{{ route('crm.design_jobs.job_card.preview', $job->id) }}" data-tip="View job card" aria-label="View job card {{ $job->job_number }}"><i class="far fa-eye"></i></a>
                        <a class="dj-ibtn" href="{{ route('crm.design_jobs.dummy', $job->id) }}" data-tip="Dummy" aria-label="Dummy for {{ $job->job_number }}"><i class="fas fa-cube"></i></a>
                        <div class="dj-menu">
                            <button type="button" class="dj-ibtn dj-menu-btn" data-tip="More actions" aria-label="More actions for {{ $job->job_number }}" aria-haspopup="true"><i class="fas fa-ellipsis-h"></i></button>
                            <div class="dj-menu-list" hidden>
                                <a href="{{ route('crm.design_jobs.job_card.edit', $job->id) }}"><i class="fas fa-edit"></i> Edit</a>
                                <a href="{{ route('crm.design_jobs.job_card.print', $job->id) }}" target="_blank" rel="noopener"><i class="fas fa-print"></i> Print</a>
                                <a href="{{ route('crm.design_jobs.job_card.pdf', $job->id) }}" data-no-ajax-nav><i class="fas fa-file-pdf"></i> PDF</a>
                                @if($challan)
                                    <button type="button" class="dj-menu-edit-challan"><i class="fas fa-edit"></i> Edit Challan</button>
                                    <a href="{{ route('crm.challans.print', $challan->id) }}" target="_blank" rel="noopener" data-no-ajax-nav><i class="fas fa-print"></i> Print Challan</a>
                                @endif
                                @if($u->canManageDesignJobs() || ($u->isDesigner() && (int) $job->designer_id === (int) $u->id))
                                    <form method="POST" action="{{ route('crm.design_jobs.destroy', $job->id) }}" onsubmit="return confirm('Delete this job and its job card? This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="dj-menu-delete" type="submit" aria-label="Delete job {{ $job->job_number }}"><i class="fas fa-trash-alt"></i> Delete</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="dj-empty">No design jobs yet.@if($canCreate) Click "New Job" to create one and fill its job card.@endif</div></td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        @if($jobs->hasPages())<div class="dj-pagination">{{ $jobs->links() }}</div>@endif
    </div>
</div>

{{-- ===== Delivery Challan modal (opens when a job stage is set to "Completed") ===== --}}
<div id="djChallanModal" class="djc-overlay" hidden>
    <div class="djc-modal">
        <div class="djc-head">
            <span><i class="fas fa-truck"></i> <span id="djcTitle">Delivery Challan</span></span>
            <button type="button" class="djc-x" data-djc-close aria-label="Close">&times;</button>
        </div>
        <form id="djChallanForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" value="PUT" id="djcMethod" disabled>
            <div class="djc-body">
                <div class="djc-grid">
                    <div><label>Job No.</label><input name="_job_no_display" id="djcJobNo" readonly></div>
                    <div><label>Date</label><input type="date" name="challan_date" id="djcDate"></div>
                    <div><label>Delivery Date</label><input type="date" name="delivery_date"></div>
                    <div><label>Vehicle No.</label><input name="vehicle_no"></div>
                    <div><label>Customer Name</label><input name="customer_name" id="djcCustomer"></div>
                    <div><label>Contact Person</label><input name="contact_person"></div>
                    <div><label>P.O. / Reference</label><input name="po_reference"></div>
                    <div class="djc-span2"><label>Delivery Address</label><input name="delivery_address"></div>
                </div>

                <div class="djc-items-head">
                    <strong>Items</strong>
                    <button type="button" class="djc-addrow"><i class="fas fa-plus"></i> Add row</button>
                </div>
                <div class="djc-table-wrap">
                    <table class="djc-items">
                        <thead><tr>
                            <th style="width:30px">#</th>
                            <th>Job / Item Description</th>
                            <th style="width:90px">Boxes / Carton</th>
                            <th style="width:80px">Total Cartons</th>
                            <th style="width:120px">Carton Size (LxWxH)</th>
                            <th style="width:90px">Actual Wt. (kg)</th>
                            <th style="width:90px">Volumetric Wt.</th>
                            <th style="width:34px"></th>
                        </tr></thead>
                        <tbody id="djcItemsBody"></tbody>
                    </table>
                </div>

                <div class="djc-grid" style="margin-top:.8rem">
                    <div class="djc-span2"><label>Remarks / Special Instructions</label><input name="remarks"></div>
                    <div><label>Prepared By</label><input name="prepared_by" id="djcPrepared"></div>
                    <div><label>Driver Name</label><input name="driver_name"></div>
                    <div><label>Driver Contact</label><input name="driver_contact"></div>
                    <div><label>Received By (Customer)</label><input name="received_by"></div>
                </div>
            </div>
            <div class="djc-actions">
                <button type="button" class="djc-btn djc-btn-light" data-djc-close>Cancel</button>
                <button type="submit" class="djc-btn djc-btn-primary"><i class="fas fa-check-circle"></i> <span id="djcSubmitLabel">Save Challan</span></button>
            </div>
        </form>
    </div>
</div>

<style>
.dj-menu{position:relative;display:inline-block}
.dj-menu-list{position:fixed;left:0;top:0;z-index:1000;min-width:150px;max-height:calc(100vh - 16px);overflow-y:auto;background:#fff;border:1px solid var(--line,#e5e7eb);border-radius:10px;box-shadow:0 10px 30px rgba(15,23,42,.14);padding:.3rem;display:flex;flex-direction:column;gap:.15rem}
.dj-menu-list[hidden]{display:none}
.dj-menu-list a,.dj-menu-list button{display:flex;align-items:center;gap:.5rem;padding:.5rem .6rem;border-radius:7px;font-size:.78rem;font-weight:700;color:#334155;text-decoration:none;background:none;border:0;width:100%;text-align:left;cursor:pointer}
.dj-menu-list a:hover{background:var(--primary-soft,#eef2fb);color:var(--primary-purple,#2b3a67)}
.dj-menu-list button:not(.dj-menu-delete):hover{background:var(--primary-soft,#eef2fb);color:var(--primary-purple,#2b3a67)}
.dj-menu-delete{color:#b91c1c}.dj-menu-delete:hover{background:#fee2e2}
.dj-menu-list form{margin:0}
.djc-overlay{position:fixed;inset:0;z-index:2000;background:rgba(15,23,42,.5);display:flex;align-items:flex-start;justify-content:center;padding:2.5rem 1rem;overflow:auto}
.djc-overlay[hidden]{display:none}
.djc-modal{width:100%;max-width:980px;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 24px 60px rgba(15,23,42,.3)}
.djc-head{display:flex;align-items:center;justify-content:space-between;padding:.9rem 1.2rem;background:color-mix(in srgb, var(--primary-purple,#2b3a67) 78%, #fff);color:#fff;font-weight:800;font-size:1rem}
.djc-x{background:none;border:0;color:#fff;font-size:1.5rem;line-height:1;cursor:pointer}
.djc-body{padding:1.1rem 1.2rem;max-height:65vh;overflow:auto}
.djc-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:.7rem}
.djc-grid .djc-span2{grid-column:span 2}
.djc-grid label{display:block;margin-bottom:.25rem;color:#42506a;font-size:.72rem;font-weight:750}
.djc-grid input{width:100%;min-height:38px;padding:.4rem .6rem;border:1px solid #cfd9e5;border-radius:8px;font-size:.82rem;outline:0}
.djc-grid input:focus{border-color:var(--primary-purple,#2b3a67);box-shadow:0 0 0 3px var(--primary-shadow,rgba(43,58,103,.15))}
.djc-items-head{display:flex;align-items:center;justify-content:space-between;margin:1rem 0 .4rem}
.djc-addrow{border:1px solid var(--primary-shadow,#c9d2e3);background:var(--primary-soft,#eef2fb);color:var(--primary-purple,#2b3a67);border-radius:8px;padding:.35rem .7rem;font-weight:800;font-size:.75rem;cursor:pointer}
.djc-table-wrap{overflow-x:auto;border:1px solid #e3e7ee;border-radius:8px}
.djc-items{width:100%;border-collapse:collapse;min-width:760px}
.djc-items th{background:color-mix(in srgb, var(--primary-purple,#2b3a67) 78%, #fff);color:#fff;font-size:.66rem;text-transform:uppercase;font-weight:700;padding:.5rem .4rem;text-align:left}
.djc-items td{border-bottom:1px solid #eef1f5;padding:.3rem .35rem}
.djc-items input{width:100%;min-height:32px;padding:.3rem .4rem;border:1px solid #dbe3ec;border-radius:6px;font-size:.78rem;outline:0}
.djc-items input:focus{border-color:var(--primary-purple,#2b3a67)}
.djc-delrow{border:0;background:#fee2e2;color:#b91c1c;border-radius:6px;min-height:30px;width:30px;cursor:pointer;font-size:.8rem}
.djc-actions{display:flex;justify-content:flex-end;gap:.6rem;padding:.9rem 1.2rem;border-top:1px solid #eef1f5;background:#fafbfd}
.djc-btn{display:inline-flex;align-items:center;gap:.4rem;min-height:42px;padding:.55rem 1.2rem;border:0;border-radius:9px;font-weight:800;cursor:pointer}
.djc-btn-light{background:#eef2f7;color:#475569}
.djc-btn-primary{background:color-mix(in srgb, var(--primary-purple,#2b3a67) 82%, #fff);color:#fff}
@media(max-width:720px){.djc-grid{grid-template-columns:1fr 1fr}.djc-grid .djc-span2{grid-column:span 2}}
</style>

<script>
// Bind once to document so it survives the CRM's AJAX page swaps.
(function(){
    if(window.__djcBound) return;
    window.__djcBound = true;
    var rowIndex = 0;
    var pendingSelect = null;

    function bindDueFilter(){
        var filter=document.getElementById('djDueFilter');
        var wrap=document.getElementById('djCustomDueWrap');
        var date=document.getElementById('djCustomDueDate');
        if(!filter||!wrap||!date||filter.dataset.bound==='1')return;
        filter.dataset.bound='1';
        filter.addEventListener('change',function(){
            if(filter.value==='custom'){
                wrap.removeAttribute('hidden');
                date.focus();
            }else{
                date.value='';
                filter.form.submit();
            }
        });
        date.addEventListener('change',function(){if(date.value)filter.form.submit();});
    }
    bindDueFilter();
    document.addEventListener('crm:page-loaded',bindDueFilter);

    function esc(s){ return String(s==null?'':s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;'); }
    function rowHtml(i, item){
        item = item || {};
        return '<tr>'+
            '<td style="text-align:center;color:#64748b">'+(i+1)+'</td>'+
            '<td><input name="items['+i+'][description]" value="'+esc(item.description)+'"></td>'+
            '<td><input name="items['+i+'][boxes_per_carton]" value="'+esc(item.boxes_per_carton)+'"></td>'+
            '<td><input name="items['+i+'][total_cartons]" value="'+esc(item.total_cartons)+'"></td>'+
            '<td><input name="items['+i+'][carton_size]" value="'+esc(item.carton_size)+'"></td>'+
            '<td><input name="items['+i+'][actual_wt]" value="'+esc(item.actual_wt)+'"></td>'+
            '<td><input name="items['+i+'][volumetric_wt]" value="'+esc(item.volumetric_wt)+'"></td>'+
            '<td><button type="button" class="djc-delrow">&times;</button></td>'+
            '</tr>';
    }
    function addRow(item){
        var body = document.getElementById('djcItemsBody');
        if(!body) return;
        body.insertAdjacentHTML('beforeend', rowHtml(rowIndex, item));
        rowIndex++;
    }
    function openChallan(sel){
        var form = document.getElementById('djChallanForm');
        if(!form || !sel) return;
        var row = sel.closest('tr');
        var challan = null;
        try { challan = JSON.parse(row.getAttribute('data-challan') || 'null'); } catch(e) {}
        form.reset();
        form.action = challan ? row.getAttribute('data-challan-update-url') : sel.getAttribute('data-challan-url');
        document.getElementById('djcMethod').disabled = !challan;
        document.getElementById('djcTitle').textContent = challan ? 'Edit Delivery Challan' : 'Delivery Challan';
        document.getElementById('djcSubmitLabel').textContent = challan ? 'Update Challan' : 'Save Challan';
        var set = function(id,v){ var el=document.getElementById(id); if(el) el.value=v; };
        set('djcJobNo', sel.getAttribute('data-job-no')||'');
        set('djcCustomer', sel.getAttribute('data-customer')||'');
        set('djcPrepared', sel.getAttribute('data-designer')||'');
        var d = new Date();
        set('djcDate', d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'));
        if(challan){
            ['challan_date','delivery_date','vehicle_no','customer_name','contact_person','po_reference',
             'delivery_address','remarks','prepared_by','driver_name','driver_contact','received_by'].forEach(function(name){
                var field = form.elements.namedItem(name);
                if(field) field.value = challan[name] == null ? '' : String(challan[name]).slice(0, name.endsWith('_date') ? 10 : undefined);
            });
        }
        rowIndex = 0;
        var body = document.getElementById('djcItemsBody');
        if(body) body.innerHTML = '';
        if(challan && Array.isArray(challan.items) && challan.items.length){
            challan.items.forEach(addRow);
        }else{
            addRow(challan ? {} : {description:sel.getAttribute('data-title')||''});
        }
        var modal = document.getElementById('djChallanModal');
        if(modal) modal.removeAttribute('hidden');
    }
    function closeChallan(){
        var modal = document.getElementById('djChallanModal');
        if(modal) modal.setAttribute('hidden','');
        if(pendingSelect){ pendingSelect.value = pendingSelect.getAttribute('data-prev')||''; pendingSelect = null; }
    }
    function closeActionMenus(){
        document.querySelectorAll('.dj-menu-list').forEach(function(list){ list.setAttribute('hidden',''); });
    }
    function openActionMenu(button, list){
        var rect = button.getBoundingClientRect();
        list.style.visibility = 'hidden';
        list.removeAttribute('hidden');
        var width = list.offsetWidth, height = list.offsetHeight;
        var start = button.hasAttribute('data-align-left') ? rect.left : rect.right - width;
        var left = Math.max(8, Math.min(start, window.innerWidth - width - 8));
        var above = window.innerHeight - rect.bottom < height + 8 && rect.top > height + 8;
        var top = above ? rect.top - height - 4 : rect.bottom + 4;
        list.style.left = left + 'px';
        list.style.top = Math.max(8, Math.min(top, window.innerHeight - height - 8)) + 'px';
        list.style.visibility = '';
    }

    // Stage dropdown change: "Completed" opens the challan modal; anything else saves.
    document.addEventListener('change', function(e){
        var sel = e.target.closest ? e.target.closest('.dj-stage-select') : null;
        if(!sel) return;
        if(sel.value === 'close'){ pendingSelect = sel; openChallan(sel); }
        else if(sel.form){ sel.form.submit(); }
    });

    document.addEventListener('click', function(e){
        var t = e.target;
        // Actions menu toggle
        var mbtn = t.closest('.dj-menu-btn');
        if(mbtn){
            var list = mbtn.nextElementSibling;
            var isOpen = list && !list.hasAttribute('hidden');
            closeActionMenus();
            if(list && !isOpen) openActionMenu(mbtn, list);
            return;
        }
        if(!t.closest('.dj-menu') || t.closest('.dj-filelist a')){
            closeActionMenus();
        }
        var editChallan = t.closest('.dj-menu-edit-challan');
        if(editChallan){
            pendingSelect = null;
            editChallan.closest('.dj-menu-list').setAttribute('hidden','');
            openChallan(editChallan.closest('tr').querySelector('.dj-stage-select'));
            return;
        }
        // Challan modal controls
        if(t.closest('[data-djc-close]')){ closeChallan(); return; }
        if(t.closest('.djc-addrow')){ addRow(); return; }
        var del = t.closest('.djc-delrow');
        if(del){
            var row = del.closest('tr'); var body = row.parentNode;
            row.remove();
            if(body && !body.children.length) addRow();
            return;
        }
    });
    document.addEventListener('scroll', closeActionMenus, true);
    window.addEventListener('resize', closeActionMenus);
})();
</script>
@endsection
