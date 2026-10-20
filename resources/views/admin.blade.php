@extends('layouts.app')
@section('title', 'Admin · Northwind')
@section('content')
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --primary:#4F46E5;--primary-dark:#4338CA;--primary-light:#EEF2FF;
  --accent:#06B6D4;--emerald:#059669;--rose:#E11D48;--amber:#D97706;--violet:#7C3AED;
  --surface:#fff;--bg:#F8FAFC;--text:#0F172A;--muted:#64748B;--border:#E2E8F0;
  --shadow:0 1px 3px rgba(15,23,42,.06),0 4px 12px rgba(15,23,42,.04);
  --shadow-md:0 4px 16px rgba(15,23,42,.08);
}
body{font-family:'Inter',sans-serif;background:var(--bg);min-height:100vh;color:var(--text)}

/* ── Topbar ── */
.topbar{background:var(--surface);border-bottom:1px solid var(--border);padding:0 20px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 1px 4px rgba(15,23,42,.05)}
.tb-left{display:flex;align-items:center;gap:12px}
.tb-mark{width:32px;height:32px;background:var(--primary);border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.tb-mark svg{color:#fff}
.tb-brand{display:flex;flex-direction:column;line-height:1.1}
.tb-name{font-size:14px;font-weight:800;color:var(--text);letter-spacing:-.3px}
.tb-pill{display:inline-flex;align-items:center;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--primary);background:var(--primary-light);border-radius:99px;padding:1px 7px;margin-top:2px;width:fit-content}
.tb-right{display:flex;align-items:center;gap:10px}
.tb-user{font-size:13px;color:var(--muted);font-weight:500}
.tb-avatar{width:30px;height:30px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;color:#fff}
.btn-logout{padding:5px 12px;background:var(--surface);border:1px solid var(--border);border-radius:7px;font-family:'Inter',sans-serif;font-size:12px;font-weight:600;color:var(--muted);cursor:pointer;transition:.12s}
.btn-logout:hover{border-color:var(--rose);color:var(--rose)}

/* ── Layout ── */
.layout{display:flex;min-height:calc(100vh - 58px)}

/* ── Sidebar ── */
.sidebar{width:220px;background:var(--surface);border-right:1px solid var(--border);padding:16px 10px;flex-shrink:0;display:flex;flex-direction:column}
.sidebar-section{font-size:9.5px;font-weight:700;color:#94A3B8;text-transform:uppercase;letter-spacing:1.2px;padding:0 10px;margin:14px 0 5px}
.sidebar-section:first-child{margin-top:0}
.nav-item{display:flex;align-items:center;gap:9px;width:100%;padding:8px 10px;border-radius:8px;font-size:13px;font-weight:500;color:var(--muted);border:none;background:none;cursor:pointer;text-align:left;transition:all .12s;font-family:'Inter',sans-serif;margin-bottom:1px;border-left:3px solid transparent}
.nav-item svg{flex-shrink:0;transition:.12s}
.nav-item:hover{background:#F1F5F9;color:var(--text);border-left-color:transparent}
.nav-item.active{background:var(--primary-light);color:var(--primary);font-weight:600;border-left-color:var(--primary)}
.nav-item.active svg{color:var(--primary)}

/* ── Main area ── */
.main{flex:1;padding:18px 20px;overflow-x:hidden;min-width:0}

/* ── Cards ── */
.card{background:var(--surface);border-radius:12px;border:1px solid var(--border);box-shadow:var(--shadow)}

/* ── Stat cards ── */
.stats-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-bottom:18px}
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:560px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
.stat-card{background:var(--surface);border-radius:12px;border:1px solid var(--border);padding:18px 12px 14px;box-shadow:var(--shadow);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:6px;border-top:3px solid transparent}
.stat-card.sc-indigo{border-top-color:var(--primary)}
.stat-card.sc-violet{border-top-color:var(--violet)}
.stat-card.sc-emerald{border-top-color:var(--emerald)}
.stat-card.sc-cyan{border-top-color:var(--accent)}
.stat-card.sc-amber{border-top-color:var(--amber)}
.stat-icon{width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin:0 auto}
.stat-card.sc-indigo .stat-icon{background:#EEF2FF;color:var(--primary)}
.stat-card.sc-violet .stat-icon{background:#F5F3FF;color:var(--violet)}
.stat-card.sc-emerald .stat-icon{background:#ECFDF5;color:var(--emerald)}
.stat-card.sc-cyan .stat-icon{background:#ECFEFF;color:var(--accent)}
.stat-card.sc-amber .stat-icon{background:#FFFBEB;color:var(--amber)}
.stat-body{width:100%;text-align:center}
.stat-card .sv{font-size:26px;font-weight:800;color:var(--text);line-height:1;display:block;text-align:center}
.stat-card .sl{font-size:11px;color:var(--muted);font-weight:500;display:block;text-align:center}

/* ── Toolbar ── */
.toolbar{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:10px;align-items:center}
.tb-input{padding:7px 11px;border:1.5px solid var(--border);border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;color:var(--text);outline:none;background:var(--surface);transition:.15s}
.tb-input:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(79,70,229,.08)}
.tb-select{padding:7px 11px;border:1.5px solid var(--border);border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;color:var(--text);background:var(--surface);outline:none;cursor:pointer}
.tb-select:focus{border-color:var(--primary)}

/* ── Buttons ── */
.btn{padding:7px 15px;border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;border:none;cursor:pointer;transition:all .12s;display:inline-flex;align-items:center;gap:6px;text-decoration:none}
.btn-primary{background:var(--primary);color:#fff;box-shadow:0 1px 4px rgba(79,70,229,.25)}
.btn-primary:hover{background:var(--primary-dark)}
.btn-navy{background:var(--text);color:#fff}
.btn-navy:hover{opacity:.85}
.btn-ghost{background:var(--surface);border:1.5px solid var(--border);color:var(--text)}
.btn-ghost:hover{background:#F8FAFC;border-color:#CBD5E1}
.btn-danger{background:#FFF1F2;border:1.5px solid #FECDD3;color:var(--rose)}
.btn-danger:hover{background:#FFE4E6}
.btn-sm{padding:4px 10px;font-size:12px;border-radius:6px}

/* ── Table ── */
.table-wrap{overflow-x:auto}
table.t{width:100%;border-collapse:collapse;font-size:13px}
table.t th{background:#F8FAFC;text-align:left;padding:9px 14px;font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.7px;border-bottom:1px solid var(--border);white-space:nowrap}
table.t td{padding:9px 14px;border-bottom:1px solid var(--border);vertical-align:middle}
table.t tr:last-child td{border-bottom:none}
table.t tr:hover td{background:#FAFBFF}
table.t td:first-child{border-left:3px solid transparent}
table.t tr:hover td:first-child{border-left-color:var(--primary)}

/* ── Badges ── */
.badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;white-space:nowrap}
.badge-pass{background:#DCFCE7;color:#14532D}
.badge-fail{background:#FFE4E6;color:#9F1239}
.badge-basic{background:#EEF2FF;color:#3730A3}
.badge-advanced{background:#F5F3FF;color:#5B21B6}
.badge-admin{background:#EEF2FF;color:var(--primary)}
.badge-candidate{background:#F1F5F9;color:var(--muted)}

/* ── Pagination ── */
.pagi{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-top:1px solid var(--border);background:#F8FAFC;font-size:12px;border-radius:0 0 12px 12px}
.pagi-info{color:var(--muted)}
.pagi-ctrl{display:flex;gap:4px}
.pagi-btn{padding:4px 9px;background:var(--surface);border:1px solid var(--border);border-radius:6px;font-size:12px;cursor:pointer;font-weight:600;color:var(--text)}
.pagi-btn:hover:not(:disabled){border-color:var(--primary);color:var(--primary)}
.pagi-btn:disabled{opacity:.4;cursor:not-allowed}
.pagi-btn.active{background:var(--primary);color:#fff;border-color:var(--primary)}

/* ── Summary bar ── */
.summary-bar{display:flex;gap:16px;font-size:12px;color:var(--muted);margin-bottom:10px;padding:7px 14px;background:var(--surface);border-radius:8px;border:1px solid var(--border)}
.summary-bar .sb-item{display:flex;align-items:center;gap:6px}
.summary-bar .sb-dot{width:7px;height:7px;border-radius:50%;flex-shrink:0}
.summary-bar span{font-weight:700;color:var(--text)}

/* ── Progress bar ── */
.prog-wrap{margin-bottom:14px}
.prog-label{display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px}
.prog-bar{height:6px;background:#F1F5F9;border-radius:99px;overflow:hidden}
.prog-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,var(--primary),var(--accent));transition:width .5s cubic-bezier(.4,0,.2,1)}

/* ── Empty ── */
.empty-row td{padding:48px!important;text-align:center;color:var(--muted)!important;font-size:13px}

/* ── Modal ── */
.modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.4);backdrop-filter:blur(3px);z-index:200;display:none;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:var(--surface);border-radius:16px;box-shadow:0 20px 60px rgba(15,23,42,.2);width:100%;max-width:540px;max-height:90vh;overflow-y:auto}
.modal-head{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid var(--border);position:sticky;top:0;background:var(--surface);z-index:1;border-radius:16px 16px 0 0}
.modal-head h3{font-size:15px;font-weight:700;color:var(--text)}
.modal-close{width:28px;height:28px;border:none;background:#F1F5F9;border-radius:7px;font-size:16px;cursor:pointer;color:var(--muted);display:flex;align-items:center;justify-content:center;line-height:1}
.modal-close:hover{background:var(--border);color:var(--text)}
.modal-body{padding:20px}

/* ── Form ── */
.form-group{margin-bottom:13px}
.form-group label{display:block;font-size:11px;font-weight:700;color:var(--text);margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px}
.form-hint{font-size:11px;color:var(--muted);margin-top:4px}
.form-control{width:100%;padding:8px 11px;border:1.5px solid var(--border);border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;color:var(--text);outline:none;transition:border-color .15s,box-shadow .15s}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(79,70,229,.08)}
textarea.form-control{resize:vertical;min-height:68px}
.form-err{font-size:12px;color:var(--rose);margin-bottom:10px;display:none;padding:8px 11px;background:#FFF1F2;border-radius:7px;border:1px solid #FECDD3}
.form-grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}

/* ── Spinner ── */
.spinner{display:inline-block;width:18px;height:18px;border:2px solid var(--border);border-top-color:var(--primary);border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.loading-state{padding:36px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px;color:var(--muted);font-size:13px}

/* ── Dashboard activity ── */
.activity-list{list-style:none;font-size:13px}
.activity-list li{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border)}
.activity-list li:last-child{border-bottom:none}
.activity-list .al-action{display:flex;align-items:center;gap:8px}
.activity-list .al-dot{width:5px;height:5px;border-radius:50%;background:var(--primary);flex-shrink:0}
.activity-list .al-time{font-size:11px;color:var(--muted);white-space:nowrap;margin-left:8px;background:#F8FAFC;padding:2px 6px;border-radius:4px}

/* ── Timeline ── */
.timeline{display:flex;align-items:flex-end;gap:4px;height:80px;margin-top:10px}
.tl-bar{flex:1;background:linear-gradient(0deg,rgba(79,70,229,.5),rgba(6,182,212,.7));border-radius:3px 3px 0 0;min-height:3px;cursor:default;transition:.15s}
.tl-bar:hover{background:linear-gradient(0deg,var(--primary),var(--accent))}

/* ── Grid layouts ── */
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:700px){.grid2{grid-template-columns:1fr}}

/* ── Section heading ── */
.section-head{font-size:17px;font-weight:700;color:var(--text);letter-spacing:-.3px;margin-bottom:12px}

/* ── Responsive ── */
@media(max-width:800px){
  .sidebar{width:48px;padding:12px 4px}
  .sidebar-section,.nav-item .nav-label{display:none}
  .nav-item{justify-content:center;padding:10px;border-left-width:0;border-radius:10px}
  .main{padding:12px}
}
</style>

<div class="topbar">
    <div class="tb-left">
        <div class="tb-mark">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
        </div>
        <div class="tb-brand">
            <div class="tb-name">Northwind</div>
            <div class="tb-pill">Admin</div>
        </div>
    </div>
    <div class="tb-right">
        <span class="tb-user" id="tb-user"></span>
        <div class="tb-avatar" id="tb-avatar">A</div>
        <button class="btn-logout" onclick="RQ.logout()">Logout</button>
    </div>
</div>

<div class="layout">
    <div class="sidebar">
        <div class="sidebar-section">Overview</div>
        <button class="nav-item active" data-tab="dashboard">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            <span class="nav-label">Dashboard</span>
        </button>
        <div class="sidebar-section">Content</div>
        <button class="nav-item" data-tab="questions">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <span class="nav-label">Questions</span>
        </button>
        <div class="sidebar-section">Users</div>
        <button class="nav-item" data-tab="candidates">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span class="nav-label">Candidates</span>
        </button>
        <button class="nav-item" data-tab="users">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span class="nav-label">Users</span>
        </button>
        <div class="sidebar-section">System</div>
        <button class="nav-item" id="nav-settings" data-action="settings">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            <span class="nav-label">Settings</span>
        </button>
        <button class="nav-item" data-tab="audit">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span class="nav-label">Audit Log</span>
        </button>
    </div>
    <div class="main" id="main"></div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modal">
    <div class="modal">
        <div class="modal-head">
            <h3 id="modal-title"></h3>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <div class="modal-body" id="modal-body"></div>
    </div>
</div>

@endsection
@push('scripts')
<script>
RQ.apiPost('me').then(r => {
    const name = r.data.name || '';
    document.getElementById('tb-user').textContent = name;
    const ini = name.split(' ').map(w=>w[0]||'').join('').toUpperCase().slice(0,2)||'A';
    document.getElementById('tb-avatar').textContent = ini;
}, () => {});

const main = document.getElementById('main');
function openModal(title, html) {
    document.getElementById('modal-title').textContent = title;
    document.getElementById('modal-body').innerHTML = html;
    document.getElementById('modal').classList.add('open');
}
function closeModal() { document.getElementById('modal').classList.remove('open'); }
document.getElementById('modal').addEventListener('click', e => { if(e.target===document.getElementById('modal')) closeModal(); });
function confirmModal(title, msg, onConfirm, btnLabel) {
    btnLabel = btnLabel || 'Confirm';
    openModal(title,
        '<p style="font-size:14px;color:var(--muted);line-height:1.6;margin-bottom:18px">'+RQ.esc(msg)+'</p>'+
        '<div style="display:flex;gap:8px;justify-content:flex-end">'+
        '<button class="btn btn-ghost" onclick="closeModal()">Cancel</button>'+
        '<button class="btn btn-danger" id="confirm-ok-btn">'+RQ.esc(btnLabel)+'</button>'+
        '</div>'
    );
    document.getElementById('confirm-ok-btn').onclick = function(){ closeModal(); onConfirm(); };
}

function humanAction(s){
    return (s||'').replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase());
}
function fmtTs(ts){
    if(!ts) return '—';
    return new Date(ts*1000).toLocaleString(undefined,{year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'});
}
function fmtDate(s){
    if(!s) return '—';
    const [y,m,d]=s.split('-');
    return new Date(+y,+m-1,+d).toLocaleDateString(undefined,{year:'numeric',month:'short',day:'numeric'});
}

function field(label, name, val, type, hint) {
    type = type||'text';
    return '<div class="form-group"><label>'+label+'</label>'+
        (type==='textarea'?'<textarea name="'+name+'" class="form-control">'+RQ.esc(val||'')+'</textarea>':
        '<input name="'+name+'" type="'+type+'" value="'+RQ.esc(val||'')+'" class="form-control">')+
        (hint?'<div class="form-hint">'+hint+'</div>':'')+
        '</div>';
}
function select(label, name, opts, val) {
    let s = '<div class="form-group"><label>'+label+'</label><select name="'+name+'" class="form-control">';
    opts.forEach(([v,l])=>s+='<option value="'+v+'"'+(v===val?' selected':'')+'>'+l+'</option>');
    return s+'</select></div>';
}
function pagi(pg, fn) {
    if (!pg || pg.last_page <= 1) return '';
    const s=(pg.current_page-1)*pg.per_page+1, e=Math.min(pg.current_page*pg.per_page,pg.total);
    let h='<div class="pagi"><div class="pagi-info">'+s+'–'+e+' of '+pg.total+'</div><div class="pagi-ctrl">';
    h+='<button class="pagi-btn" onclick="'+fn+'(1)" '+(pg.current_page===1?'disabled':'')+'>«</button>';
    h+='<button class="pagi-btn" onclick="'+fn+'('+(pg.current_page-1)+')" '+(pg.current_page===1?'disabled':'')+'>‹</button>';
    for(let p=Math.max(1,pg.current_page-2);p<=Math.min(pg.last_page,pg.current_page+2);p++){
        h+='<button class="pagi-btn'+(p===pg.current_page?' active':'')+'" onclick="'+fn+'('+p+')">'+p+'</button>';
    }
    h+='<button class="pagi-btn" onclick="'+fn+'('+(pg.current_page+1)+')" '+(pg.current_page===pg.last_page?'disabled':'')+'>›</button>';
    h+='<button class="pagi-btn" onclick="'+fn+'('+pg.last_page+')" '+(pg.current_page===pg.last_page?'disabled':'')+'>»</button>';
    return h+'</div></div>';
}
function cap(s){return s?s.charAt(0).toUpperCase()+s.slice(1):''}
function errMsg(b){ return (b&&b.message)||'Request failed'; }
function errRow(cols,b){ return '<tr class="empty-row"><td colspan="'+cols+'">⚠ '+RQ.esc(errMsg(b))+'</td></tr>'; }
function showErr(id,b){ let m=errMsg(b); if(b&&b.errors) m=Object.values(b.errors).flat().join(' '); const el=document.getElementById(id); if(el){ el.textContent=m; el.style.display='block'; } else RQ.toast(m,'error'); }
function guard(e){ const btn=e.target.querySelector('[type=submit]'); if(btn){ if(btn.disabled) return null; btn.disabled=true; } return btn||{}; }
let QROWS=[], UROWS=[], CROWS=[];

/* ===== TABS ===== */
const TABS = {};
document.querySelectorAll('.nav-item[data-tab]').forEach(btn => {
    btn.addEventListener('click', () => { setTab(btn.getAttribute('data-tab')); });
});
document.getElementById('nav-settings').addEventListener('click', () => { openSettings(); });

function setTab(name) {
    document.querySelectorAll('.nav-item[data-tab]').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab')===name));
    document.getElementById('nav-settings').classList.remove('active');
    TABS[name]();
}

/* ===== DASHBOARD ===== */
TABS.dashboard = function() {
    main.innerHTML = '<div class="loading-state"><div class="spinner"></div><div>Loading…</div></div>';
    RQ.apiPost('admin/stats').then(r => {
        const d = r.data, t = d.totals;
        const sc = (label,val,cls,icon) => '<div class="stat-card '+cls+'"><div class="stat-icon">'+icon+'</div><div class="stat-body"><span class="sv">'+val+'</span><span class="sl">'+label+'</span></div></div>';
        const iUsers='<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        const iCand='<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
        const iQ='<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
        const iAtt='<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>';
        const iCert='<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>';
        let h = '<div class="stats-grid">'+sc('Total Users',t.users,'sc-indigo',iUsers)+sc('Candidates',t.candidates,'sc-violet',iCand)+sc('Questions',t.questions,'sc-emerald',iQ)+sc('Attempts',t.attempts,'sc-cyan',iAtt)+sc('Certificates',t.certificates,'sc-amber',iCert)+'</div>';
        h += '<div class="grid2">';
        h += '<div class="card" style="padding:18px"><h3 style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:14px">Pass Rate by Track</h3>';
        (d.per_track||[]).forEach(p => {
            h += '<div class="prog-wrap"><div class="prog-label"><span style="font-size:13px;font-weight:600">'+RQ.esc(cap(p.track))+'</span>'+
                '<span style="font-size:12px;color:var(--muted)">'+p.pass_rate+'% ('+p.passed+'/'+p.attempts+')</span></div>'+
                '<div class="prog-bar"><div class="prog-fill" style="width:'+p.pass_rate+'%"></div></div></div>';
        });
        h += '</div>';
        h += '<div class="card" style="padding:18px"><h3 style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:10px">Recent Activity</h3><ul class="activity-list">';
        if(!(d.recent_activity||[]).length) h += '<li style="color:var(--muted);justify-content:center;border:none;font-size:12px">No activity yet.</li>';
        (d.recent_activity||[]).forEach(a => {
            h += '<li><span class="al-action"><span class="al-dot"></span>'+RQ.esc(humanAction(a.action))+(a.by?' · <strong>'+RQ.esc(a.by)+'</strong>':'')+'</span><span class="al-time">'+fmtTs(a.at)+'</span></li>';
        });
        h += '</ul></div>';
        h += '</div>';
        if((d.timeline||[]).length){
            const max = Math.max(1,...d.timeline.map(x=>x.count));
            h += '<div class="card" style="padding:18px;margin-top:12px"><h3 style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:2px">Attempts — Last 14 Days</h3><div class="timeline">';
            d.timeline.forEach(x => {
                const pct = Math.round(x.count/max*100);
                h += '<div class="tl-bar" style="height:'+Math.max(pct,3)+'%" title="'+RQ.esc(x.date)+': '+x.count+' attempt'+(x.count!==1?'s':'')+'"></div>';
            });
            h += '</div></div>';
        }
        main.innerHTML = h;
    }, b => {
        main.innerHTML = '<div class="loading-state">⚠ '+RQ.esc(errMsg(b))+'</div>';
        RQ.toast(errMsg(b),'error');
    });
};

/* ===== QUESTIONS ===== */
let qState = {page:1,track:'',search:''};
TABS.questions = function() {
    main.innerHTML =
        '<div class="toolbar">'+
        '<select class="tb-select" id="qTrack"><option value="">All tracks</option><option value="basic">Basic</option><option value="advanced">Advanced</option></select>'+
        '<input class="tb-input" id="qSearch" placeholder="Search questions…" style="flex:1">'+
        '<button class="btn btn-ghost" onclick="qSearch()">Search</button>'+
        '<button class="btn btn-primary" onclick="qForm()">+ New Question</button>'+
        '<button class="btn btn-navy" onclick="bulkForm()">Bulk Import</button>'+
        '</div>'+
        '<div class="card"><div class="table-wrap"><table class="t">'+
        '<thead><tr><th>#</th><th>Track</th><th>Category</th><th>Question</th><th>Answer</th><th>Active</th><th></th></tr></thead>'+
        '<tbody id="qRows"></tbody></table>'+
        '<div id="qPagi"></div></div>';
    document.getElementById('qTrack').value = qState.track;
    document.getElementById('qSearch').value = qState.search;
    document.getElementById('qSearch').addEventListener('keydown', e => { if(e.key==='Enter') qSearch(); });
    loadQ();
};
function qSearch(){ qState.track=document.getElementById('qTrack').value; qState.search=document.getElementById('qSearch').value; qState.page=1; loadQ(); }
function loadQ() {
    document.getElementById('qRows').innerHTML = '<tr><td colspan="7"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
    RQ.apiPost('admin/questions/list',{page:qState.page,per_page:12,track:qState.track,search:qState.search}).then(r => {
        const tb = document.getElementById('qRows');
        if (!r.data.length) { tb.innerHTML='<tr class="empty-row"><td colspan="7">No questions found.</td></tr>'; document.getElementById('qPagi').innerHTML=''; return; }
        QROWS = r.data;
        let h = '';
        r.data.forEach((q,i) => {
            const isAdv = q.track==='advanced';
            h += '<tr>'+
                '<td style="color:var(--muted);font-size:12px">'+q.id+'</td>'+
                '<td><span class="badge '+(isAdv?'badge-advanced':'badge-basic')+'">'+cap(q.track)+'</span></td>'+
                '<td style="color:var(--muted)">'+RQ.esc(q.category||'—')+'</td>'+
                '<td style="max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="'+RQ.esc(q.question_text)+'">'+RQ.esc(q.question_text)+'</td>'+
                '<td style="font-weight:700">'+String.fromCharCode(65+(q.correct_option||0))+'</td>'+
                '<td>'+(q.is_active?'<span style="color:var(--emerald);font-size:12px;font-weight:600">● Yes</span>':'<span style="color:var(--muted);font-size:12px">● No</span>')+'</td>'+
                '<td style="white-space:nowrap">'+
                '<button class="btn btn-ghost btn-sm" onclick="qForm(QROWS['+i+'])">Edit</button> '+
                '<button class="btn btn-danger btn-sm" onclick="qDel('+q.id+')">Delete</button>'+
                '</td></tr>';
        });
        tb.innerHTML = h;
        document.getElementById('qPagi').innerHTML = pagi(r.pagination,'qPage');
    }, b => {
        document.getElementById('qRows').innerHTML = errRow(7,b);
        RQ.toast(errMsg(b),'error');
    });
}
function qPage(p){qState.page=p;loadQ();}
function qDel(id){ confirmModal('Deactivate Question','Are you sure you want to deactivate this question? It will no longer appear in assessments.', ()=>RQ.apiPost('admin/questions/delete',{id}).then(()=>{RQ.toast('Question deactivated');loadQ();},(b)=>RQ.toast(b.message,'error')), 'Deactivate'); }
function qForm(q) {
    q = q || {};
    const isEdit = !!q.id;
    const opts = [['0','A'],['1','B'],['2','C'],['3','D']];
    let h = '<form id="qForm" onsubmit="qSubmit(event)">';
    if (!isEdit) h += select('Track','track',[['basic','Basic'],['advanced','Advanced']],q.track);
    h += field('Category','category',q.category);
    h += '<div class="form-group"><label>Question</label><textarea name="question_text" class="form-control" rows="3">'+RQ.esc(q.question_text||'')+'</textarea></div>';
    h += '<div class="form-grid2">'+field('Option A','option_a',q.option_a)+field('Option B','option_b',q.option_b)+'</div>';
    h += '<div class="form-grid2">'+field('Option C','option_c',q.option_c)+field('Option D','option_d',q.option_d)+'</div>';
    h += select('Correct Answer','correct_option',opts,String(q.correct_option||0));
    h += '<div class="form-group"><label>Image (optional)</label><input type="file" id="qImg" accept="image/*" style="display:block;font-size:13px"><input type="hidden" name="image_path" value="'+RQ.esc(q.image_path||'')+'"></div>';
    if (q.image_path) h += '<img src="/'+RQ.esc(q.image_path)+'" style="max-height:80px;border-radius:6px;margin-bottom:10px">';
    h += '<input type="hidden" name="_id" value="'+(q.id||'')+'">';
    h += '<div class="form-err" id="qErr"></div>';
    h += '<button type="submit" class="btn btn-primary" style="width:100%;padding:10px">'+( isEdit?'Save Changes':'Create Question')+'</button></form>';
    openModal(isEdit?'Edit Question':'New Question', h);
    document.getElementById('qImg').addEventListener('change', function() {
        if (!this.files[0]) return;
        const fd = new FormData(); fd.append('image', this.files[0]);
        RQ.apiUpload('admin/questions/upload-image', fd).then(r => {
            document.querySelector('#qForm [name=image_path]').value = r.data.image_path;
            RQ.toast('Image uploaded');
        }, b => RQ.toast(b.message||'Upload failed','error'));
    });
}
function qSubmit(e) {
    e.preventDefault(); const f = e.target;
    const data = { category:f.category.value, question_text:f.question_text.value,
        option_a:f.option_a.value, option_b:f.option_b.value, option_c:f.option_c.value, option_d:f.option_d.value,
        correct_option:parseInt(f.correct_option.value,10), image_path:f.image_path.value };
    const id = f._id.value;
    if (id) data.id = parseInt(id,10); else data.track = f.track.value;
    const btn = guard(e); if (!btn) return;
    RQ.apiPost('admin/questions/'+(id?'update':'create'),data).then(()=>{closeModal();RQ.toast('Saved');loadQ();},(b)=>showErr('qErr',b)).finally(()=>{ btn.disabled=false; });
}
function bulkForm() {
    const sample = '[{"question_text":"Sample?","option_a":"A","option_b":"B","option_c":"C","option_d":"D","correct_option":0,"category":"General"}]';
    openModal('Bulk Import Questions',
        '<form id="bForm" onsubmit="bSubmit(event)">'+
        select('Track','track',[['basic','Basic'],['advanced','Advanced']],'basic')+
        '<div class="form-group"><label>Questions — JSON Array</label><textarea name="json" class="form-control" rows="9" style="font-family:monospace;font-size:11px">'+RQ.esc(sample)+'</textarea></div>'+
        '<div class="form-err" id="bErr"></div>'+
        '<button type="submit" class="btn btn-primary" style="width:100%;padding:10px">Import</button></form>'
    );
}
function bSubmit(e) {
    e.preventDefault(); const f = e.target;
    let arr; try { arr = JSON.parse(f.json.value); } catch(_){ const el=document.getElementById('bErr'); el.textContent='Invalid JSON'; el.style.display='block'; return; }
    const btn = guard(e); if (!btn) return;
    RQ.apiPost('admin/questions/bulk',{track:f.track.value,questions:arr}).then(r=>{
        closeModal();
        const failed = r.data && Array.isArray(r.data.failed) ? r.data.failed.length : 0;
        if (failed) RQ.toast((r.message||'Import finished')+' ('+failed+' failed)','error'); else RQ.toast(r.message);
        loadQ();
    },(b)=>showErr('bErr',b)).finally(()=>{ btn.disabled=false; });
}

/* ===== CANDIDATES ===== */
let cState = {page:1,search:'',status:'',track:''};
TABS.candidates = function() {
    main.innerHTML =
        '<div class="toolbar">'+
        '<input class="tb-input" id="cSearch" placeholder="Name, email, cert code…" style="flex:1">'+
        '<select class="tb-select" id="cStatus"><option value="">All results</option><option value="passed">Passed</option><option value="failed">Failed</option></select>'+
        '<select class="tb-select" id="cTrack"><option value="">All tracks</option><option value="basic">Basic</option><option value="advanced">Advanced</option></select>'+
        '<button class="btn btn-ghost" onclick="cSearch()">Filter</button>'+
        '<button class="btn btn-navy" onclick="exportC()">Export CSV</button>'+
        '</div>'+
        '<div id="cSummary" class="summary-bar" style="display:none"></div>'+
        '<div class="card"><div class="table-wrap"><table class="t">'+
        '<thead><tr><th>Name</th><th>Email</th><th>Company</th><th>Track</th><th>Score</th><th>Result</th><th>Cert Code</th><th>Date</th><th></th></tr></thead>'+
        '<tbody id="cRows"></tbody></table>'+
        '<div id="cPagi"></div></div>';
    document.getElementById('cSearch').addEventListener('keydown', e => { if(e.key==='Enter') cSearch(); });
    loadC();
};
function cSearch(){ cState.search=document.getElementById('cSearch').value; cState.status=document.getElementById('cStatus').value; cState.track=document.getElementById('cTrack').value; cState.page=1; loadC(); }
function loadC() {
    document.getElementById('cRows').innerHTML='<tr><td colspan="9"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
    RQ.apiPost('admin/candidates/list',{page:cState.page,per_page:12,search:cState.search,status:cState.status,track:cState.track}).then(r=>{
        const sum = document.getElementById('cSummary');
        if (r.summary) {
            sum.style.display='flex';
            sum.innerHTML='<div class="sb-item"><span class="sb-dot" style="background:var(--emerald)"></span>Passed: <span>'+r.summary.passed+'</span></div><div class="sb-item"><span class="sb-dot" style="background:var(--rose)"></span>Failed: <span>'+r.summary.failed+'</span></div>';
        }
        const tb = document.getElementById('cRows');
        if (!r.data.length) { tb.innerHTML='<tr class="empty-row"><td colspan="9">No candidates found.</td></tr>'; document.getElementById('cPagi').innerHTML=''; return; }
        CROWS = r.data;
        let h = '';
        r.data.forEach((c,i) => {
            const total = (c.correct_count||0)+(c.wrong_count||0)+(c.unanswered_count||0);
            const pct = total ? Math.round((c.correct_count||0)/total*100)+'%' : RQ.esc(c.score||'—');
            h += '<tr>'+
                '<td style="font-weight:600">'+RQ.esc(c.name||'—')+'</td>'+
                '<td style="font-size:12px;color:var(--muted)">'+RQ.esc(c.email||'')+'</td>'+
                '<td style="color:var(--muted);font-size:12px">'+RQ.esc(c.company||'—')+'</td>'+
                '<td><span class="badge badge-'+RQ.esc(c.track||'basic')+'">'+RQ.esc(cap(c.track||''))+'</span></td>'+
                '<td><strong>'+pct+'</strong></td>'+
                '<td><span class="badge badge-'+(c.passed?'pass':'fail')+'">'+(c.passed?'PASS':'FAIL')+'</span></td>'+
                '<td style="font-family:monospace;font-size:11px;color:var(--primary)">'+RQ.esc(c.cert_code||'—')+'</td>'+
                '<td style="font-size:12px;color:var(--muted)">'+fmtTs(c.completed_at)+'</td>'+
                '<td style="white-space:nowrap;display:flex;gap:5px;align-items:center">'+
                (c.passed && c.cert_code ? '<a href="/certificate/view/'+encodeURIComponent(c.cert_code)+'" target="_blank" class="btn btn-primary btn-sm">View Cert</a>' : '')+
                '<button class="btn btn-danger btn-sm" onclick="cReset('+Number(c.user_id)+',CROWS['+i+'].track)">Reset</button>'+
                '</td>'+
                '</tr>';
        });
        tb.innerHTML = h;
        document.getElementById('cPagi').innerHTML = pagi(r.pagination,'cPage');
    }, b => {
        document.getElementById('cRows').innerHTML = errRow(9,b);
        RQ.toast(errMsg(b),'error');
    });
}
function cPage(p){cState.page=p;loadC();}
function cReset(uid,track){
    confirmModal('Reset '+cap(track)+' Attempts','Reset all '+cap(track)+' attempts for this candidate? This will permanently delete their attempts and certificate.', ()=>RQ.apiPost('admin/candidates/reset',{user_id:uid,track}).then(r=>{RQ.toast(r.message);loadC();},(b)=>RQ.toast(b.message,'error')), 'Reset');
}
function exportC(){
    const f=document.createElement('form'); f.method='POST'; f.action='/api/admin/candidates/export';
    const t=document.createElement('input'); t.type='hidden'; t.name='_token'; t.value=document.querySelector('meta[name=csrf-token]').content; f.appendChild(t);
    ['search','status','track'].forEach(k=>{ const i=document.createElement('input'); i.type='hidden'; i.name=k; i.value=cState[k]; f.appendChild(i); });
    document.body.appendChild(f); f.submit(); f.remove();
}

/* ===== USERS ===== */
let uState = {page:1,search:'',role:''};
TABS.users = function() {
    main.innerHTML =
        '<div class="toolbar">'+
        '<input class="tb-input" id="uSearch" placeholder="Search users…" style="flex:1">'+
        '<select class="tb-select" id="uRole"><option value="">All roles</option><option value="admin">Admin</option><option value="candidate">Candidate</option></select>'+
        '<button class="btn btn-ghost" onclick="uSearch()">Filter</button>'+
        '<button class="btn btn-primary" onclick="uForm()">+ New User</button>'+
        '</div>'+
        '<div class="card"><div class="table-wrap"><table class="t">'+
        '<thead><tr><th>Name</th><th>Email</th><th>Company</th><th>Role</th><th>Active</th><th></th></tr></thead>'+
        '<tbody id="uRows"></tbody></table>'+
        '<div id="uPagi"></div></div>';
    document.getElementById('uSearch').addEventListener('keydown', e => { if(e.key==='Enter') uSearch(); });
    loadU();
};
function uSearch(){ uState.search=document.getElementById('uSearch').value; uState.role=document.getElementById('uRole').value; uState.page=1; loadU(); }
function loadU() {
    document.getElementById('uRows').innerHTML='<tr><td colspan="6"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
    RQ.apiPost('admin/users/list',{page:uState.page,per_page:12,search:uState.search,role:uState.role}).then(r=>{
        const tb = document.getElementById('uRows');
        if (!r.data.length) { tb.innerHTML='<tr class="empty-row"><td colspan="6">No users found.</td></tr>'; document.getElementById('uPagi').innerHTML=''; return; }
        UROWS = r.data;
        let h='';
        r.data.forEach((u,i) => {
            h += '<tr>'+
                '<td style="font-weight:600">'+RQ.esc(u.name||'')+'</td>'+
                '<td style="font-size:12px;color:var(--muted)">'+RQ.esc(u.email||'')+'</td>'+
                '<td style="color:var(--muted);font-size:12px">'+RQ.esc(u.company||'—')+'</td>'+
                '<td><span class="badge badge-'+RQ.esc(u.role)+'">'+RQ.esc(cap(u.role))+'</span></td>'+
                '<td>'+(u.is_active?'<span style="color:var(--emerald);font-size:12px;font-weight:600">● Active</span>':'<span style="color:var(--muted);font-size:12px">● Inactive</span>')+'</td>'+
                '<td style="white-space:nowrap">'+
                '<button class="btn btn-ghost btn-sm" onclick="uForm(UROWS['+i+'])">Edit</button> '+
                '<button class="btn btn-ghost btn-sm" onclick="pwForm('+u.id+')">Password</button> '+
                '<button class="btn btn-ghost btn-sm" onclick="uToggle('+u.id+')">'+(u.is_active?'Disable':'Enable')+'</button>'+
                '</td></tr>';
        });
        tb.innerHTML = h;
        document.getElementById('uPagi').innerHTML = pagi(r.pagination,'uPage');
    }, b => {
        document.getElementById('uRows').innerHTML = errRow(6,b);
        RQ.toast(errMsg(b),'error');
    });
}
function uPage(p){uState.page=p;loadU();}
function uToggle(id){ RQ.apiPost('admin/users/toggle-active',{id}).then(r=>{RQ.toast(r.message);loadU();},(b)=>RQ.toast(b.message,'error')); }
function uForm(u) {
    u = u || {};
    const isEdit = !!u.id;
    let h = '<form id="uForm" onsubmit="uSubmit(event)">'+
        '<div class="form-grid2">'+field('Full Name','name',u.name)+field('Email','email',u.email,'email')+'</div>'+
        field('Company (optional)','company',u.company)+
        select('Role','role',[['candidate','Candidate'],['admin','Admin']],u.role||'candidate')+
        (isEdit?'':field('Password','password','','password'))+
        '<input type="hidden" name="_id" value="'+(u.id||'')+'">'+
        '<div class="form-err" id="uErr"></div>'+
        '<button type="submit" class="btn btn-primary" style="width:100%;padding:10px">'+(isEdit?'Save Changes':'Create User')+'</button></form>';
    openModal(isEdit?'Edit User':'New User', h);
}
function uSubmit(e) {
    e.preventDefault(); const f=e.target;
    const data={name:f.name.value,email:f.email.value,company:f.company.value,role:f.role.value};
    const id=f._id.value;
    if(id) data.id=parseInt(id,10); else data.password=f.password.value;
    const btn = guard(e); if (!btn) return;
    RQ.apiPost('admin/users/'+(id?'update':'create'),data).then(()=>{closeModal();RQ.toast('Saved');loadU();},(b)=>showErr('uErr',b)).finally(()=>{ btn.disabled=false; });
}
function pwForm(id){
    openModal('Reset Password','<form id="pwForm" onsubmit="pwSubmit(event,'+id+')">'+field('New Password','password','','password')+'<div class="form-err" id="pwErr"></div><button type="submit" class="btn btn-primary" style="width:100%;padding:10px">Reset Password</button></form>');
}
function pwSubmit(e,id){
    e.preventDefault(); const f=e.target;
    const btn = guard(e); if (!btn) return;
    RQ.apiPost('admin/users/reset-password',{id,password:f.password.value}).then(()=>{closeModal();RQ.toast('Password reset');},(b)=>showErr('pwErr',b)).finally(()=>{ btn.disabled=false; });
}

/* ===== SETTINGS (modal) ===== */
function openSettings() {
    RQ.apiPost('admin/settings/get').then(r=>{
        const s=r.data;
        const h='<form id="sForm" onsubmit="sSubmit(event)">'+
            '<div class="form-grid2">'+
            field('Pass Mark','pass_mark',s.pass_mark,'number','Minimum correct answers to pass')+
            field('Questions / Attempt','questions_per_attempt',s.questions_per_attempt,'number','Questions drawn per attempt')+
            '</div>'+
            '<div class="form-grid2">'+
            field('Time Limit (min)','time_limit_minutes',s.time_limit_minutes,'number','Duration per attempt')+
            field('Lockout (min)','lockout_minutes',s.lockout_minutes,'number','Cooldown between attempts')+
            '</div>'+
            '<div class="form-err" id="sErr"></div>'+
            '<button type="submit" class="btn btn-primary" style="width:100%;padding:10px;margin-top:4px">Save Settings</button></form>';
        openModal('Quiz Settings', h);
    }, b => RQ.toast(errMsg(b),'error'));
}
function sSubmit(e){
    e.preventDefault(); const f=e.target;
    const btn = guard(e); if (!btn) return;
    RQ.apiPost('admin/settings/update',{pass_mark:+f.pass_mark.value,questions_per_attempt:+f.questions_per_attempt.value,time_limit_minutes:+f.time_limit_minutes.value,lockout_minutes:+f.lockout_minutes.value})
        .then(()=>{closeModal();RQ.toast('Settings saved');},(b)=>showErr('sErr',b)).finally(()=>{ btn.disabled=false; });
}

/* ===== AUDIT ===== */
let aState = {page:1};
TABS.audit = function() {
    main.innerHTML='<div class="card"><div class="table-wrap"><table class="t">'+
        '<thead><tr><th>When</th><th>Action</th><th>Entity</th><th>By</th><th>IP</th></tr></thead>'+
        '<tbody id="aRows"></tbody></table><div id="aPagi"></div></div>';
    loadA();
};
function loadA(){
    document.getElementById('aRows').innerHTML='<tr><td colspan="5"><div class="loading-state"><div class="spinner"></div></div></td></tr>';
    RQ.apiPost('admin/audit/list',{page:aState.page,per_page:15}).then(r=>{
        const tb=document.getElementById('aRows');
        if(!r.data.length){ tb.innerHTML='<tr class="empty-row"><td colspan="5">No audit log entries.</td></tr>'; document.getElementById('aPagi').innerHTML=''; return; }
        let h='';
        r.data.forEach(l=>{
            h+='<tr>'+
                '<td style="color:var(--muted);font-size:12px;white-space:nowrap">'+fmtTs(l.created_at)+'</td>'+
                '<td style="font-weight:600">'+RQ.esc(humanAction(l.action||''))+'</td>'+
                '<td style="font-size:12px;color:var(--muted)">'+RQ.esc((l.entity_type||'')+(l.entity_id?' #'+l.entity_id:''))+'</td>'+
                '<td style="font-size:12px">'+RQ.esc(l.performed_by||'—')+'</td>'+
                '<td style="font-family:monospace;font-size:11px;color:var(--muted)">'+RQ.esc(l.ip_address||'')+'</td>'+
                '</tr>';
        });
        tb.innerHTML=h;
        document.getElementById('aPagi').innerHTML=pagi(r.pagination,'aPage');
    }, b=>{
        document.getElementById('aRows').innerHTML=errRow(5,b);
        RQ.toast(errMsg(b),'error');
    });
}
function aPage(p){aState.page=p;loadA();}

/* Init */
setTab('dashboard');
</script>
@endpush
