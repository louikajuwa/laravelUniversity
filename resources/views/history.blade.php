@extends('layouts.app')
@section('title', 'History · Northwind')
@section('content')
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#4F46E5;--primary-dark:#4338CA;--primary-light:#EEF2FF;--accent:#06B6D4;--emerald:#059669;--rose:#E11D48;--violet:#7C3AED;--surface:#fff;--bg:#F8FAFC;--text:#0F172A;--muted:#64748B;--border:#E2E8F0;--shadow:0 1px 3px rgba(15,23,42,.06),0 4px 12px rgba(15,23,42,.04)}
body{font-family:'Inter',sans-serif;background:var(--bg);min-height:100vh;color:var(--text)}
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:0 20px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 1px 4px rgba(15,23,42,.05)}
.tb-left{display:flex;align-items:center;gap:12px}
.tb-mark{width:30px;height:30px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.tb-mark svg{color:#fff}
.tb-name{font-size:14px;font-weight:800;color:var(--text);letter-spacing:-.3px}
.tb-divider{width:1px;height:22px;background:var(--border)}
.tb-nav{display:flex;gap:2px}
.tb-nav a{padding:5px 11px;border-radius:7px;font-size:13px;font-weight:500;color:var(--muted);text-decoration:none;transition:all .15s;position:relative}
.tb-nav a:hover{color:var(--text);background:#F1F5F9}
.tb-nav a.active{color:var(--primary);font-weight:600}
.tb-nav a.active::after{content:'';position:absolute;bottom:-1px;left:8px;right:8px;height:2px;background:var(--primary);border-radius:99px}
.tb-right{display:flex;align-items:center;gap:10px}
.avatar{width:30px;height:30px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;color:#fff}
.btn-logout{padding:5px 12px;background:var(--surface);border:1px solid var(--border);border-radius:7px;font-family:'Inter',sans-serif;font-size:12px;font-weight:600;color:var(--muted);cursor:pointer;transition:.12s}
.btn-logout:hover{border-color:var(--rose);color:var(--rose)}
.page{padding:20px 20px 28px;max-width:1080px;margin:0 auto}
.page-head{margin-bottom:14px}
.page-head h1{font-size:22px;font-weight:800;color:var(--text);letter-spacing:-.4px}
.page-head .sub{font-size:13px;color:var(--muted);margin-top:3px}
.card{background:var(--surface);border-radius:14px;border:1px solid var(--border);box-shadow:var(--shadow)}
.table-wrap{overflow-x:auto}
table.t{width:100%;border-collapse:collapse;font-size:13px}
table.t th{background:#F8FAFC;text-align:left;padding:9px 14px;font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.7px;border-bottom:1px solid var(--border);white-space:nowrap}
table.t td{padding:9px 14px;border-bottom:1px solid var(--border);vertical-align:middle}
table.t tr:last-child td{border-bottom:none}
table.t tr:hover td{background:#FAFBFF}
table.t td:first-child{border-left:3px solid transparent}
table.t tr:hover td:first-child{border-left-color:var(--primary)}
.badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;white-space:nowrap}
.badge-pass{background:#DCFCE7;color:#14532D}
.badge-fail{background:#FFE4E6;color:#9F1239}
.badge-basic{background:var(--primary-light);color:#3730A3}
.badge-advanced{background:#F5F3FF;color:#5B21B6}
.pagi{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-top:1px solid var(--border);background:#F8FAFC;font-size:12px;border-radius:0 0 14px 14px}
.pagi-info{color:var(--muted)}
.pagi-ctrl{display:flex;gap:4px}
.pagi-btn{padding:4px 9px;background:var(--surface);border:1px solid var(--border);border-radius:6px;font-size:12px;cursor:pointer;font-weight:600;color:var(--text)}
.pagi-btn:hover:not(:disabled){border-color:var(--primary);color:var(--primary)}
.pagi-btn:disabled{opacity:.4;cursor:not-allowed}
.pagi-btn.active{background:var(--primary);color:#fff;border-color:var(--primary)}
.empty{padding:56px 40px;text-align:center}
.empty-icon{width:52px;height:52px;margin:0 auto 14px;background:#F1F5F9;border-radius:12px;display:flex;align-items:center;justify-content:center}
.empty-icon svg{color:#94A3B8}
.empty-title{font-size:14px;font-weight:700;color:var(--text);margin-bottom:4px}
.empty-sub{font-size:13px;color:var(--muted)}
.spinner{display:inline-block;width:22px;height:22px;border:2px solid var(--border);border-top-color:var(--primary);border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.loading-cell{padding:40px;text-align:center}
.cert-link{color:var(--primary);font-family:monospace;font-size:11px;font-weight:700;text-decoration:none;padding:2px 7px;background:var(--primary-light);border-radius:5px}
.cert-link:hover{background:#C7D2FE}
@media(max-width:640px){
  .topbar{padding:0 12px}
  .tb-nav{display:none}
  .page{padding:12px 12px 20px}
}
</style>
<div class="topbar">
    <div class="tb-left">
        <div class="tb-mark">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
        </div>
        <div class="tb-name">Northwind</div>
        <div class="tb-divider"></div>
        <nav class="tb-nav">
            <a href="/quiz">Quiz</a>
            <a href="/history" class="active">History</a>
            <a href="/certificates">Certificates</a>
        </nav>
    </div>
    <div class="tb-right">
        <div class="avatar" id="avatar">RU</div>
        <button class="btn-logout" onclick="RQ.logout()">Logout</button>
    </div>
</div>
<div class="page">
    <div class="page-head"><h1>My Attempt History</h1><div class="sub">All completed assessments across both tracks</div></div>
    <div class="card">
        <div class="table-wrap">
            <table class="t">
                <thead><tr>
                    <th>Track</th><th>Score</th><th>Result</th><th>Correct</th><th>Wrong</th><th>Skipped</th><th>Time</th><th>Completed</th><th>Certificate</th>
                </tr></thead>
                <tbody id="tbody"><tr><td colspan="9"><div class="loading-cell"><div class="spinner"></div></div></td></tr></tbody>
            </table>
        </div>
        <div id="pagi" style="display:none" class="pagi"></div>
    </div>
</div>
@endsection
@push('scripts')
<script>
let page = 1;
function fmtTs(ts){
    if(!ts) return '—';
    return new Date(ts*1000).toLocaleString(undefined,{year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'});
}
RQ.apiPost('me').then(r => {
    const ini = (r.data.name||'').split(' ').map(w=>w[0]||'').join('').toUpperCase().slice(0,2)||'RU';
    document.getElementById('avatar').textContent = ini;
});
load();
function load() {
    RQ.apiPost('quiz/history', {page, per_page:15}).then(r => {
        const tb = document.getElementById('tbody');
        const pagi = document.getElementById('pagi');
        const rows = r.data || [];
        if (!rows.length) {
            tb.innerHTML = '<tr><td colspan="9"><div class="empty"><div class="empty-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><div class="empty-title">No attempts yet</div><div class="empty-sub">Complete an assessment to see your history here.</div></div></td></tr>';
            pagi.style.display = 'none'; return;
        }
        let html = '';
        rows.forEach(a => {
            const total = (a.correct_count||0)+(a.wrong_count||0)+(a.unanswered_count||0);
            const pct = total ? Math.round((a.correct_count||0)/total*100)+'%' : '—';
            const tm = fmtTime(a.time_used_seconds||0);
            const track = a.track.charAt(0).toUpperCase()+a.track.slice(1);
            html += '<tr>'+
                '<td><span class="badge badge-'+RQ.esc(a.track)+'">'+RQ.esc(track)+'</span></td>'+
                '<td><strong style="font-size:14px">'+pct+'</strong></td>'+
                '<td><span class="badge badge-'+(a.passed?'pass':'fail')+'">'+(a.passed?'PASS':'FAIL')+'</span></td>'+
                '<td style="color:#14532D;font-weight:700">'+(a.correct_count||0)+'</td>'+
                '<td style="color:#9F1239;font-weight:700">'+(a.wrong_count||0)+'</td>'+
                '<td style="color:var(--muted)">'+(a.unanswered_count||0)+'</td>'+
                '<td style="font-size:12px;font-weight:600;color:var(--muted)">'+tm+'</td>'+
                '<td style="color:var(--muted);font-size:12px">'+fmtTs(a.completed_at)+'</td>'+
                '<td>'+(a.cert_code?'<a href="/certificate/download/'+encodeURIComponent(a.cert_code)+'" class="cert-link">'+RQ.esc(a.cert_code)+'</a>':'<span style="color:var(--muted)">—</span>')+'</td>'+
                '</tr>';
        });
        tb.innerHTML = html;
        renderPagi(r.pagination);
    }, b => {
        document.getElementById('tbody').innerHTML = '<tr><td colspan="9"><div class="empty"><div class="empty-title">Could not load history</div><div class="empty-sub">'+RQ.esc((b && b.message) || 'Please try again.')+'</div></div></td></tr>';
        document.getElementById('pagi').style.display = 'none';
    });
}
function fmtTime(s){const m=Math.floor(s/60);return m+'m '+(s%60)+'s';}
function renderPagi(pg) {
    const el = document.getElementById('pagi');
    if (!pg || pg.last_page <= 1) { el.style.display='none'; return; }
    el.style.display='flex';
    const start = (pg.current_page-1)*pg.per_page+1;
    const end = Math.min(pg.current_page*pg.per_page, pg.total);
    let html='<div class="pagi-info">Showing '+start+'–'+end+' of '+pg.total+'</div><div class="pagi-ctrl">';
    html+='<button class="pagi-btn" onclick="go(1)" '+(pg.current_page===1?'disabled':'')+'>«</button>';
    html+='<button class="pagi-btn" onclick="go('+(pg.current_page-1)+')" '+(pg.current_page===1?'disabled':'')+'>‹</button>';
    for(let p=Math.max(1,pg.current_page-2);p<=Math.min(pg.last_page,pg.current_page+2);p++){
        html+='<button class="pagi-btn'+(p===pg.current_page?' active':'')+'" onclick="go('+p+')">'+p+'</button>';
    }
    html+='<button class="pagi-btn" onclick="go('+(pg.current_page+1)+')" '+(pg.current_page===pg.last_page?'disabled':'')+'>›</button>';
    html+='<button class="pagi-btn" onclick="go('+pg.last_page+')" '+(pg.current_page===pg.last_page?'disabled':'')+'>»</button>';
    el.innerHTML=html+'</div>';
}
function go(p){page=p;load();}
</script>
@endpush
