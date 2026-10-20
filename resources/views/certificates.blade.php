@extends('layouts.app')
@section('title', 'Certificates · Northwind')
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
.page{padding:20px 20px 28px;max-width:1020px;margin:0 auto}
.page-head{margin-bottom:14px}
.page-head h1{font-size:22px;font-weight:800;color:var(--text);letter-spacing:-.4px}
.page-head .sub{font-size:13px;color:var(--muted);margin-top:3px}
.cert-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px}
.cert-card{background:var(--surface);border-radius:14px;border:1px solid var(--border);box-shadow:var(--shadow);overflow:hidden;display:flex;flex-direction:column;transition:.15s}
.cert-card:hover{box-shadow:0 4px 20px rgba(15,23,42,.1);transform:translateY(-2px)}
.cert-card-top{padding:18px 20px 14px;position:relative}
.cert-card-top.basic-bg{background:linear-gradient(135deg,#4338CA 0%,var(--primary) 60%,#6366F1 100%)}
.cert-card-top.advanced-bg{background:linear-gradient(135deg,#5B21B6 0%,#6D28D9 60%,var(--violet) 100%)}
.cert-track-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:99px;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;background:rgba(255,255,255,.18);color:#fff}
.cert-code{font-family:monospace;font-size:13px;font-weight:700;color:rgba(255,255,255,.9);letter-spacing:.5px;margin-bottom:3px}
.cert-score{position:absolute;top:16px;right:16px;text-align:right;line-height:1}
.cert-score .sv{font-size:28px;font-weight:900;color:#fff}
.cert-score .pct{font-size:12px;font-weight:500;color:rgba(255,255,255,.65);display:block}
.cert-card-body{padding:12px 20px;flex:1;display:flex;flex-direction:column;gap:8px}
.cert-row{display:flex;justify-content:space-between;align-items:center;font-size:12px}
.cert-row .lbl{color:var(--muted)}
.cert-row .val{color:var(--text);font-weight:600}
.cert-card-foot{padding:10px 20px;border-top:1px solid var(--border);background:#FAFBFC}
.btn-dl{display:inline-flex;align-items:center;gap:6px;padding:8px 18px;background:var(--primary);color:#fff;border:none;border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer}
.btn-dl:hover{background:var(--primary-dark)}
.empty{padding:64px 48px;text-align:center}
.empty-icon{width:56px;height:56px;margin:0 auto 14px;background:#F1F5F9;border-radius:14px;display:flex;align-items:center;justify-content:center}
.empty-icon svg{color:#94A3B8}
.empty-title{font-size:15px;font-weight:700;color:var(--text);margin-bottom:4px}
.empty-sub{font-size:13px;color:var(--muted)}
.spinner{display:inline-block;width:26px;height:26px;border:3px solid var(--border);border-top-color:var(--primary);border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.loading-state{padding:56px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:12px;color:var(--muted);font-size:13px}
.pagi{display:flex;align-items:center;justify-content:space-between;padding:12px 0;font-size:12px;margin-top:14px}
.pagi-info{color:var(--muted)}
.pagi-ctrl{display:flex;gap:5px}
.pagi-btn{padding:5px 10px;background:var(--surface);border:1px solid var(--border);border-radius:6px;font-size:12px;cursor:pointer;font-weight:600;color:var(--text)}
.pagi-btn:hover:not(:disabled){border-color:var(--primary);color:var(--primary)}
.pagi-btn:disabled{opacity:.4;cursor:not-allowed}
.pagi-btn.active{background:var(--primary);color:#fff;border-color:var(--primary)}
@media(max-width:640px){
  .topbar{padding:0 12px}
  .tb-nav{display:none}
  .page{padding:12px 12px 20px}
  .cert-grid{grid-template-columns:1fr}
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
            <a href="/history">History</a>
            <a href="/certificates" class="active">Certificates</a>
        </nav>
    </div>
    <div class="tb-right">
        <div class="avatar" id="avatar">RU</div>
        <button class="btn-logout" onclick="RQ.logout()">Logout</button>
    </div>
</div>
<div class="page">
    <div class="page-head"><h1>My Certificates</h1><div class="sub">Download and share your earned certifications</div></div>
    <div id="cards"><div class="loading-state"><div class="spinner"></div><div>Loading certificates…</div></div></div>
    <div id="pagi" style="display:none" class="pagi"></div>
</div>
@endsection
@push('scripts')
<script>
let page = 1;
function fmtDate(s){
    if(!s) return '—';
    const [y,m,d]=s.split('-');
    return new Date(+y,+m-1,+d).toLocaleDateString(undefined,{year:'numeric',month:'short',day:'numeric'});
}
RQ.apiPost('me').then(r => {
    const ini = (r.data.name||'').split(' ').map(w=>w[0]||'').join('').toUpperCase().slice(0,2)||'RU';
    document.getElementById('avatar').textContent = ini;
});
load();
function load() {
    RQ.apiPost('quiz/certificates', {page, per_page:6}).then(r => {
        const el = document.getElementById('cards');
        const pagi = document.getElementById('pagi');
        const certs = r.data || [];
        if (!certs.length) {
            el.innerHTML = '<div class="empty"><div class="empty-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg></div><div class="empty-title">No certificates yet</div><div class="empty-sub">Pass a quiz track to earn your first certification.</div></div>';
            pagi.style.display='none'; return;
        }
        let html = '<div class="cert-grid">';
        certs.forEach(c => {
            const isAdv = c.track === 'advanced';
            const track = c.track.charAt(0).toUpperCase()+c.track.slice(1);
            const topBg = isAdv ? 'advanced-bg' : 'basic-bg';
            const trackIcon = isAdv
                ? '<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>'
                : '<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>';
            html += '<div class="cert-card">'+
                '<div class="cert-card-top '+topBg+'">'+
                '<div class="cert-track-badge">'+trackIcon+RQ.esc(track)+' Track</div>'+
                '<div class="cert-code">'+RQ.esc(c.cert_code)+'</div>'+
                '<div class="cert-score"><div class="sv">'+RQ.esc(c.score_pct)+'</div><span class="pct">%</span></div>'+
                '</div>'+
                '<div class="cert-card-body">'+
                '<div class="cert-row"><span class="lbl">Correct answers</span><span class="val">'+RQ.esc(c.correct_count)+' correct</span></div>'+
                '<div class="cert-row"><span class="lbl">Issued on</span><span class="val">'+RQ.esc(fmtDate(c.issued_date))+'</span></div>'+
                '</div>'+
                '<div class="cert-card-foot">'+
                '<a href="'+RQ.esc(c.download_url)+'" class="btn-dl">'+
                '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>'+
                'Download PDF</a>'+
                '</div></div>';
        });
        html += '</div>';
        el.innerHTML = html;
        renderPagi(r.pagination);
    }, b => {
        document.getElementById('cards').innerHTML = '<div class="empty"><div class="empty-title">Could not load certificates</div><div class="empty-sub">'+RQ.esc((b && b.message) || 'Please try again.')+'</div></div>';
        document.getElementById('pagi').style.display = 'none';
    });
}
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
