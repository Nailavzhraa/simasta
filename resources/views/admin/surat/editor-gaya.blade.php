{{-- Gaya dan skrip bersama editor surat Admin (LoA & Surat Selesai Magang). --}}
@once
<style>
    .le-modal { position:fixed; inset:0; z-index:9999; display:none; align-items:center; justify-content:center; padding:16px; background:rgba(15,23,42,.62); font-family:Arial,sans-serif; }
    .le-modal.open { display:flex; }
    .le-card { width:min(1240px,100%); height:min(94vh,920px); background:#fff; border-radius:16px; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 25px 70px rgba(15,23,42,.35); }
    .le-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:15px 20px; background:linear-gradient(90deg,#174a7c,#1f6fb2); color:#fff; }
    .le-head h3 { margin:0; font-size:17px; } .le-head p { margin:3px 0 0; font-size:12px; opacity:.85; }
    .le-close { width:34px; height:34px; border-radius:9px; border:1px solid rgba(255,255,255,.4); background:rgba(255,255,255,.12); color:#fff; font-size:20px; cursor:pointer; }
    .le-body { flex:1; min-height:0; display:grid; grid-template-columns:400px 1fr; }
    .le-form { overflow-y:auto; padding:16px 18px 20px; border-right:1px solid #e2e8f0; background:#f8fafc; }
    .le-group { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:13px 13px 4px; margin-bottom:12px; }
    .le-group h4 { margin:0 0 10px; font-size:11px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#174a7c; display:flex; align-items:center; gap:7px; }
    .le-group h4 i { color:#f39a2b; }
    .le-row { display:grid; grid-template-columns:1fr 1fr; gap:9px; }
    .le-field { margin-bottom:10px; min-width:0; }
    .le-field label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:5px; }
    .le-field label b { color:#dc2626; }
    .le-field input, .le-field textarea { width:100%; height:36px; padding:7px 10px; border:1px solid #d6e0eb; border-radius:8px; font:12.5px Arial,sans-serif; color:#1e293b; background:#fff; }
    .le-field textarea { height:64px; resize:vertical; }
    .le-field input:focus, .le-field textarea:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
    .le-field input[readonly] { background:#f1f5f9; color:#475569; cursor:not-allowed; }
    .le-nomor { display:flex; align-items:center; gap:5px; font:12.5px Arial,sans-serif; color:#64748b; }
    .le-nomor input { height:36px; padding:7px 8px; border:1px solid #d6e0eb; border-radius:8px; font:12.5px Arial,sans-serif; color:#1e293b; min-width:0; }
    .le-nomor .tetap { background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; padding:9px 7px; color:#475569; white-space:nowrap; }
    .le-hint { font-size:11px; color:#64748b; margin-top:5px; }
    .le-hint code { background:#eef2f7; padding:1px 5px; border-radius:4px; color:#174a7c; }
    .le-permintaan { background:#fff8eb; border:1px solid #fde3b0; color:#7c4a03; border-radius:10px; padding:10px 12px; font-size:12px; line-height:1.5; margin-bottom:12px; white-space:pre-line; }
    .le-permintaan strong { display:block; margin-bottom:2px; }
    .le-lock { margin-left:auto; font-size:10px; color:#64748b; background:#eef2f7; border-radius:999px; padding:3px 8px; text-transform:none; letter-spacing:.03em; }
    .le-lock i { color:#64748b !important; }
    .le-note { margin:2px 0 10px; font-size:11.5px; color:#166534; display:flex; gap:6px; line-height:1.4; }
    .le-note-warn { color:#b45309; }
    .le-field.is-invalid input, .le-field.is-invalid textarea { border-color:#dc2626; background:#fffafa; }
    .le-err { color:#b91c1c; font-size:11px; font-weight:600; margin-top:4px; }
    .le-preview { overflow:auto; padding:22px; background:#e9eef5; display:flex; flex-direction:column; gap:10px; align-items:center; }
    .le-preview-label { align-self:stretch; font-size:11px; font-weight:800; letter-spacing:.08em; color:#64748b; text-transform:uppercase; display:flex; align-items:center; gap:7px; }
    .le-preview-label span { width:8px; height:8px; border-radius:50%; background:#16a34a; box-shadow:0 0 0 3px rgba(22,163,74,.2); }
    .le-preview .bps-surat-frame { flex:none; width:min(100%, 640px); }
    .le-foot { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 20px; border-top:1px solid #e2e8f0; background:#fff; }
    .le-status { font-size:12px; color:#475569; display:flex; align-items:center; gap:8px; }
    .le-status.err { color:#b91c1c; }
    .le-actions { display:flex; gap:9px; }
    .le-btn { height:40px; padding:0 18px; border-radius:9px; border:1px solid transparent; font:700 13px Arial,sans-serif; cursor:pointer; display:inline-flex; align-items:center; gap:7px; }
    .le-btn-light { background:#f1f5f9; border-color:#e2e8f0; color:#334155; }
    .le-btn-primary { background:#174a7c; color:#fff; } .le-btn-primary:hover { background:#1f5f9d; }
    .le-btn[disabled] { opacity:.6; cursor:wait; }
    @media (max-width: 980px) { .le-body { grid-template-columns:1fr; } .le-form { border-right:0; border-bottom:1px solid #e2e8f0; max-height:46vh; } }
</style>
<script src="{{ asset('vendor/sertifikat/html2canvas.min.js') }}"></script>
<script src="{{ asset('vendor/sertifikat/jspdf.umd.min.js') }}"></script>
<script src="{{ asset('js/surat-bps.js') }}?v=2"></script>
@endonce
