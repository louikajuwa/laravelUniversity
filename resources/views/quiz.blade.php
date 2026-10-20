@extends('layouts.app')
@section('title', 'Quiz · Northwind')
@section('content')
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#4F46E5;--primary-dark:#4338CA;--primary-light:#EEF2FF;--accent:#06B6D4;--emerald:#059669;--rose:#E11D48;--amber:#D97706;--violet:#7C3AED;--surface:#fff;--bg:#F8FAFC;--text:#0F172A;--muted:#64748B;--border:#E2E8F0;--shadow:0 1px 3px rgba(15,23,42,.06),0 4px 12px rgba(15,23,42,.04)}
body{font-family:'Inter',sans-serif;background:var(--bg);min-height:100vh;color:var(--text)}

/* Topbar */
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
.tb-user{font-size:13px;color:var(--muted);font-weight:500}
.avatar{width:30px;height:30px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;color:#fff}
.btn-logout{padding:5px 12px;background:var(--surface);border:1px solid var(--border);border-radius:7px;font-family:'Inter',sans-serif;font-size:12px;font-weight:600;color:var(--muted);cursor:pointer;transition:.12s}
.btn-logout:hover{border-color:var(--rose);color:var(--rose)}

/* Screens */
.scr{display:none}
.scr.active{display:block}

/* Loading */
#scr-loading{padding:80px 20px;text-align:center}
.big-spinner{width:44px;height:44px;border:3px solid var(--border);border-top-color:var(--primary);border-radius:50%;animation:spin .8s linear infinite;margin:0 auto 14px}
@keyframes spin{to{transform:rotate(360deg)}}
.load-text{font-size:13px;color:var(--muted)}

/* Error */
#scr-error{padding:60px 20px;text-align:center}
.err-title{font-size:18px;font-weight:700;color:var(--text);margin-bottom:8px}
.err-sub{font-size:13px;color:var(--muted);margin-bottom:18px}

/* Landing */
#scr-landing{padding:20px 20px 28px;max-width:960px;margin:0 auto}
.land-head{margin-bottom:14px}
.land-head h1{font-size:22px;font-weight:800;color:var(--text);letter-spacing:-.4px}
.land-head p{font-size:13px;color:var(--muted);margin-top:4px}
.track-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:12px}
.track-card{background:var(--surface);border-radius:14px;border:1px solid var(--border);box-shadow:var(--shadow);display:flex;flex-direction:column;overflow:hidden;transition:.15s}
.track-card:hover{box-shadow:0 4px 20px rgba(15,23,42,.1);transform:translateY(-1px)}
.tc-header{padding:18px 20px 14px;position:relative}
.tc-header.tc-basic{background:linear-gradient(135deg,var(--primary) 0%,#6366F1 100%)}
.tc-header.tc-advanced{background:linear-gradient(135deg,#5B21B6 0%,var(--violet) 100%)}
.tc-track-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:rgba(255,255,255,.65);margin-bottom:6px}
.tc-name{font-size:18px;font-weight:800;color:#fff}
.tc-badge{position:absolute;top:16px;right:16px;font-size:10px;font-weight:700;padding:3px 9px;border-radius:99px;background:rgba(255,255,255,.2);color:#fff;letter-spacing:.3px}
.tc-body{padding:14px 18px;flex:1}
.tc-meta{font-size:12px;color:var(--muted)}
.tc-meta .meta-row{display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid var(--border)}
.tc-meta .meta-row:last-child{border-bottom:none}
.tc-meta .meta-lbl{color:var(--muted)}
.tc-meta .meta-val{color:var(--text);font-weight:600}
.tc-countdown{font-size:12px;color:var(--amber);font-weight:600;background:#FFFBEB;padding:7px 10px;border-radius:7px;text-align:center;border:1px solid #FDE68A;margin-top:10px}
.tc-footer{padding:10px 18px;border-top:1px solid var(--border);background:#FAFBFC}
.tc-btn{padding:9px 18px;border-radius:9px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;border:none;cursor:pointer;width:100%;transition:all .15s;text-align:center}
.tc-btn-primary{background:var(--primary);color:#fff;box-shadow:0 2px 6px rgba(79,70,229,.25)}
.tc-btn-primary:hover{background:var(--primary-dark)}
.tc-btn-disabled{background:#F1F5F9;color:#94A3B8;cursor:not-allowed}
.tc-btn-retake{background:var(--text);color:#fff}
.tc-btn-retake:hover{opacity:.85}

/* Terms */
#scr-terms{padding:36px 20px;max-width:640px;margin:0 auto}
.terms-card{background:var(--surface);border-radius:14px;border:1px solid var(--border);box-shadow:var(--shadow);padding:28px}
.terms-card h2{font-size:18px;font-weight:700;color:var(--text);margin-bottom:3px}
.terms-card .sub{font-size:13px;color:var(--muted);margin-bottom:20px}
.terms-body{font-size:13px;color:var(--text);line-height:1.75;background:#F8FAFC;border-radius:9px;padding:16px;margin-bottom:18px;max-height:280px;overflow-y:auto;border:1px solid var(--border)}
.terms-body p{margin-bottom:9px}
.terms-body strong{color:var(--text)}
.terms-check{display:flex;align-items:center;gap:10px;font-size:13px;margin-bottom:18px;cursor:pointer}
.terms-check input{width:16px;height:16px;accent-color:var(--primary)}

/* Ready countdown */
#scr-ready{padding:80px 20px;text-align:center}
.ready-title{font-size:13px;font-weight:600;color:var(--muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:1px}
.ready-track{font-size:22px;font-weight:800;color:var(--text);margin-bottom:20px}
.ready-count{font-size:72px;font-weight:900;color:var(--primary);line-height:1;margin-bottom:10px}
.ready-sub{font-size:13px;color:var(--muted)}

/* Quiz */
#scr-quiz{padding:0}
.quiz-header{background:var(--surface);border-bottom:1px solid var(--border);padding:9px 20px;display:flex;align-items:center;justify-content:space-between}
.qh-left{display:flex;align-items:center;gap:10px}
.qh-track{font-size:12px;font-weight:700;color:var(--text);text-transform:uppercase;letter-spacing:.5px}
.qh-progress{font-size:12px;color:var(--muted)}
.qh-timer{font-family:monospace;font-size:20px;font-weight:700;color:var(--text);background:#F8FAFC;padding:5px 12px;border-radius:8px;border:1px solid var(--border)}
.qh-timer.urgent{color:var(--rose);background:#FFF1F2;border-color:#FECDD3}
.quiz-body{display:grid;grid-template-columns:1fr 210px;gap:14px;padding:16px 20px;max-width:1060px;margin:0 auto}
@media(max-width:700px){.quiz-body{grid-template-columns:1fr}}
.q-main{background:var(--surface);border-radius:12px;border:1px solid var(--border);box-shadow:var(--shadow);padding:22px}
.q-img{max-width:100%;max-height:220px;border-radius:8px;border:1px solid var(--border);margin-bottom:18px;display:block}
.q-text{font-size:15px;font-weight:600;color:var(--text);line-height:1.55;margin-bottom:18px}
.q-options{display:flex;flex-direction:column;gap:8px}
.q-option{display:flex;align-items:center;gap:11px;border:1.5px solid var(--border);border-radius:9px;padding:10px 14px;cursor:pointer;transition:all .12s}
.q-option:hover{border-color:var(--primary);background:var(--primary-light)}
.q-option.selected{border-color:var(--primary);background:var(--primary-light)}
.q-option input[type=radio]{width:15px;height:15px;accent-color:var(--primary);flex-shrink:0}
.q-option-text{font-size:13px;color:var(--text)}
.q-nav{display:flex;justify-content:space-between;align-items:center;margin-top:18px}
.q-nav-left{display:flex;gap:7px}
.q-nav-right{display:flex;gap:7px}
.btn{padding:8px 16px;border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;border:none;cursor:pointer;transition:all .12s}
.btn-ghost{background:var(--surface);border:1px solid var(--border);color:var(--text)}
.btn-ghost:hover{background:#F8FAFC}
.btn-ghost:disabled{opacity:.4;cursor:not-allowed}
.btn-primary{background:var(--primary);color:#fff}
.btn-primary:hover{background:var(--primary-dark)}
.btn-success{background:var(--emerald);color:#fff}
.btn-success:hover{opacity:.9}
.btn-danger{background:#FFF1F2;border:1px solid #FECDD3;color:var(--rose)}
.q-sidebar{display:flex;flex-direction:column;gap:10px}
.q-grid-card{background:var(--surface);border-radius:12px;border:1px solid var(--border);box-shadow:var(--shadow);padding:14px}
.q-grid-title{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:9px}
.q-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:5px}
.q-dot{height:28px;border-radius:6px;border:1px solid var(--border);font-size:11px;font-weight:700;cursor:pointer;background:var(--surface);color:var(--text)}
.q-dot:hover{border-color:var(--primary)}
.q-dot.current{background:var(--primary);color:#fff;border-color:var(--primary)}
.q-dot.answered{background:#DCFCE7;border-color:#86EFAC;color:#14532D}
.q-dot.skipped{background:#FEF9C3;border-color:#FDE047;color:#713F12}

/* Result */
#scr-result{padding:32px 20px;max-width:640px;margin:0 auto}
.result-card{background:var(--surface);border-radius:16px;border:1px solid var(--border);box-shadow:var(--shadow);overflow:hidden}
.result-top{padding:28px;text-align:center;border-bottom:1px solid var(--border)}
.result-icon{width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 14px}
.result-verdict{font-size:24px;font-weight:900;letter-spacing:-1px;margin-bottom:3px}
.result-track{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px}
.result-score{font-size:56px;font-weight:900;color:var(--text);line-height:1;margin:14px 0 3px}
.result-score-sub{font-size:13px;color:var(--muted)}
.result-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:1px;background:var(--border)}
.result-stat{padding:14px;text-align:center;background:var(--surface)}
.result-stat .sv{font-size:22px;font-weight:800}
.result-stat .sl{font-size:11px;color:var(--muted);margin-top:2px}
.result-actions{padding:20px;display:flex;flex-direction:column;gap:9px;align-items:center}
.btn-cert{display:inline-flex;align-items:center;gap:7px;padding:10px 24px;background:var(--primary);color:#fff;border:none;border-radius:9px;font-family:'Inter',sans-serif;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer}
.btn-cert:hover{background:var(--primary-dark)}
.result-lock-msg{font-size:13px;color:var(--amber);text-align:center;background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:9px 14px;width:100%}
.result-back{color:var(--primary);font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;background:none;border:none;font-family:'Inter',sans-serif}
.result-back:hover{opacity:.7}

/* Confirm modal */
.confirm-overlay{position:fixed;inset:0;background:rgba(15,23,42,.4);z-index:500;display:none;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(3px)}
.confirm-overlay.open{display:flex}
.confirm-box{background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(15,23,42,.2);width:100%;max-width:400px;padding:24px}
.confirm-box h3{font-size:16px;font-weight:700;color:var(--text);margin-bottom:8px}
.confirm-box p{font-size:13px;color:var(--muted);line-height:1.6;margin-bottom:20px}
.confirm-actions{display:flex;gap:8px;justify-content:flex-end}

/* Responsive */
@media(max-width:640px){
  .topbar{padding:0 12px}
  .tb-nav{display:none}
  #scr-landing{padding:12px 12px 20px}
  .track-grid{grid-template-columns:1fr}
  .quiz-body{padding:10px 12px}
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
            <a href="/quiz" class="active">Quiz</a>
            <a href="/history">History</a>
            <a href="/certificates">Certificates</a>
        </nav>
    </div>
    <div class="tb-right">
        <span class="tb-user" id="tb-user"></span>
        <div class="avatar" id="avatar">RU</div>
        <button class="btn-logout" onclick="RQ.logout()">Logout</button>
    </div>
</div>

<!-- Confirm modal -->
<div class="confirm-overlay" id="confirm-overlay">
    <div class="confirm-box">
        <h3 id="confirm-title"></h3>
        <p id="confirm-msg"></p>
        <div class="confirm-actions">
            <button class="btn btn-ghost" onclick="document.getElementById('confirm-overlay').classList.remove('open')">Cancel</button>
            <button class="btn btn-danger" id="confirm-ok-btn">Confirm</button>
        </div>
    </div>
</div>

<!-- Loading -->
<div class="scr active" id="scr-loading">
    <div class="big-spinner"></div>
    <div class="load-text">Loading your session…</div>
</div>

<!-- Error -->
<div class="scr" id="scr-error">
    <div class="err-title">Connection error</div>
    <div class="err-sub">Could not load your session. Please refresh.</div>
    <button class="btn btn-primary" onclick="location.reload()">Refresh</button>
</div>

<!-- Landing -->
<div class="scr" id="scr-landing">
    <div class="land-head"><h1>Assessment Tracks</h1><p>Pass Basic to unlock Advanced. A <span id="lockout-adj">1-hour</span> lockout applies after each attempt.</p></div>
    <div class="track-grid" id="track-grid"></div>
</div>

<!-- Terms -->
<div class="scr" id="scr-terms">
    <div class="terms-card">
        <h2>Terms &amp; Conditions</h2>
        <div class="sub" id="terms-track-sub">Please read carefully before starting</div>
        <div class="terms-body">
            <p><strong>Fair attempt:</strong> Complete this assessment independently without external assistance.</p>
            <p><strong>Time limit:</strong> The assessment is timed. Once started, the timer cannot be paused. Unanswered questions on expiry are counted as skipped.</p>
            <p><strong>Lockout:</strong> After each attempt (pass or fail), your account is locked from retaking the same track for <span id="lockout-dur">1 hour</span>.</p>
            <p><strong>Certificate:</strong> A digital certificate is issued upon passing. It can be verified publicly via the certificate code.</p>
            <p><strong>Integrity:</strong> Evidence of dishonest conduct may result in disqualification and account suspension.</p>
            <p>By proceeding, you confirm that you have read and agree to these terms.</p>
        </div>
        <label class="terms-check"><input type="checkbox" id="terms-agree"> I have read and agree to the terms above</label>
        <button class="btn btn-primary" id="terms-start-btn" style="width:100%;padding:10px" disabled>Start Assessment →</button>
        <div style="margin-top:10px;text-align:center"><button class="result-back" onclick="show('scr-landing')">← Back to tracks</button></div>
    </div>
</div>

<!-- Ready countdown -->
<div class="scr" id="scr-ready">
    <div class="ready-title">Starting in</div>
    <div class="ready-track" id="ready-track-name"></div>
    <div class="ready-count" id="ready-count">3</div>
    <div class="ready-sub">Get ready…</div>
</div>

<!-- Quiz -->
<div class="scr" id="scr-quiz">
    <div class="quiz-header">
        <div class="qh-left">
            <div class="qh-track" id="qh-track">—</div>
            <div class="qh-progress" id="qh-progress">Q 1 of 30</div>
        </div>
        <div class="qh-timer" id="qh-timer">--:--</div>
    </div>
    <div class="quiz-body">
        <div class="q-main">
            <img id="q-img" class="q-img" style="display:none" src="" alt="">
            <div class="q-text" id="q-text"></div>
            <div class="q-options" id="q-options"></div>
            <div class="q-nav">
                <div class="q-nav-left">
                    <button class="btn btn-ghost" id="btn-prev" disabled>← Prev</button>
                </div>
                <div class="q-nav-right">
                    <button class="btn btn-ghost" id="btn-skip">Skip</button>
                    <button class="btn btn-primary" id="btn-next">Next →</button>
                    <button class="btn btn-success" id="btn-submit" style="display:none">Submit Quiz</button>
                </div>
            </div>
        </div>
        <div class="q-sidebar">
            <div class="q-grid-card">
                <div class="q-grid-title">Questions</div>
                <div class="q-grid" id="q-grid"></div>
            </div>
            <button class="btn btn-success" id="btn-submit2">Submit Quiz</button>
        </div>
    </div>
</div>

<!-- Result -->
<div class="scr" id="scr-result">
    <div class="result-card" id="result-card"></div>
</div>

@endsection
@push('scripts')
<script>
let S = { questions: [], answers: {}, idx: 0, attemptId: null, track: null, passMark: 0,
          startTs: 0, timeLimit: 0, timerInt: null, pendingTrack: null, pending: new Set(), submitting: false };
let starting = false;
let landingGen = 0; // invalidates countdown timers from a previous landing render

function show(id) {
    document.querySelectorAll('.scr').forEach(el => el.classList.remove('active'));
    document.getElementById(id).classList.add('active');
}

function confirmModal(title, msg, onConfirm, btnLabel) {
    btnLabel = btnLabel || 'Confirm';
    document.getElementById('confirm-title').textContent = title;
    document.getElementById('confirm-msg').textContent = msg;
    document.getElementById('confirm-ok-btn').textContent = btnLabel;
    document.getElementById('confirm-overlay').classList.add('open');
    document.getElementById('confirm-ok-btn').onclick = function() {
        document.getElementById('confirm-overlay').classList.remove('open');
        onConfirm();
    };
}

RQ.apiPost('me').then(r => {
    const d = r.data;
    document.getElementById('tb-user').textContent = d.name || '';
    const ini = (d.name||'').split(' ').map(w=>w[0]||'').join('').toUpperCase().slice(0,2)||'RU';
    document.getElementById('avatar').textContent = ini;
});

loadSession();

function loadSession() {
    show('scr-loading');
    RQ.apiPost('quiz/session').then(r => renderLanding(r.data), () => show('scr-error'));
}

function lockoutAdj(m) {
    return (m >= 60 && m % 60 === 0) ? (m / 60) + '-hour' : m + '-minute';
}
function lockoutDur(m) {
    if (m >= 60 && m % 60 === 0) { const h = m / 60; return h + ' hour' + (h === 1 ? '' : 's'); }
    return m + ' minute' + (m === 1 ? '' : 's');
}
function renderLanding(d) {
    const lm = parseInt(d.settings && d.settings.lockout_minutes, 10);
    if (lm > 0) {
        const a = document.getElementById('lockout-adj'), b = document.getElementById('lockout-dur');
        if (a) a.textContent = lockoutAdj(lm);
        if (b) b.textContent = lockoutDur(lm);
    }
    const grid = document.getElementById('track-grid');
    grid.innerHTML = '';
    d.tracks.forEach(t => {
        let badgeText, btnClass, btnText, btnDisabled = true, countdown = '';
        if (t.passed) {
            badgeText = '✓ Passed';
            btnClass = 'tc-btn tc-btn-disabled'; btnText = 'Passed';
        } else if (t.in_progress) {
            badgeText = '● In progress';
            btnClass = 'tc-btn tc-btn-primary'; btnText = 'Resume ' + cap(t.track); btnDisabled = false;
        } else if (t.requires_basic) {
            badgeText = 'Requires Basic';
            btnClass = 'tc-btn tc-btn-disabled'; btnText = 'Pass Basic first';
        } else if (t.locked) {
            badgeText = 'Locked';
            btnClass = 'tc-btn tc-btn-disabled'; btnText = 'Locked';
            countdown = '<div class="tc-countdown" data-countdown="'+t.remaining_seconds+'">Calculating…</div>';
        } else {
            badgeText = '● Available';
            btnClass = 'tc-btn tc-btn-primary'; btnText = 'Start ' + cap(t.track); btnDisabled = false;
        }
        const card = document.createElement('div');
        card.className = 'track-card';
        const headerClass = t.track === 'advanced' ? 'tc-advanced' : 'tc-basic';
        card.innerHTML =
            '<div class="tc-header '+headerClass+'">'+
            '<div class="tc-track-label">'+cap(t.track)+' Track</div>'+
            '<div class="tc-name">'+(t.track === 'advanced' ? 'Advanced Assessment' : 'Basic Assessment')+'</div>'+
            '<div class="tc-badge">'+badgeText+'</div>'+
            '</div>'+
            '<div class="tc-body">'+
            '<div class="tc-meta">'+
            '<div class="meta-row"><span class="meta-lbl">Questions</span><span class="meta-val">'+d.settings.questions_per_attempt+' of '+t.bank_size+' in bank</span></div>'+
            '<div class="meta-row"><span class="meta-lbl">Pass mark</span><span class="meta-val">'+d.settings.pass_mark+' correct</span></div>'+
            '<div class="meta-row"><span class="meta-lbl">Time limit</span><span class="meta-val">'+d.settings.time_limit_minutes+' minutes</span></div>'+
            (t.last_score !== null ? '<div class="meta-row"><span class="meta-lbl">Last score</span><span class="meta-val">'+t.last_score+' correct</span></div>' : '')+
            '</div>'+
            (countdown ? countdown : '')+
            '</div>'+
            '<div class="tc-footer"><button class="'+btnClass+'"'+(btnDisabled?' disabled':'')+'>'+btnText+'</button></div>';
        if (!btnDisabled) {
            card.querySelector('button').addEventListener('click', e => {
                if (!t.in_progress) { openTerms(t.track); return; }
                e.currentTarget.disabled = true;
                startQuiz(t.track);
            });
        }
        grid.appendChild(card);
    });
    startCountdowns();
    show('scr-landing');
}

function cap(s){ return s.charAt(0).toUpperCase()+s.slice(1); }

function startCountdowns() {
    const gen = ++landingGen;
    document.querySelectorAll('[data-countdown]').forEach(el => {
        let s = parseInt(el.getAttribute('data-countdown'), 10);
        const tick = () => {
            if (gen !== landingGen) return;
            if (s <= 0) {
                el.textContent = 'Lockout expired — reloading…';
                setTimeout(() => { if (gen === landingGen) loadSession(); }, 1500);
                return;
            }
            const h = Math.floor(s/3600), m = Math.floor((s%3600)/60), sec = s%60;
            el.textContent = 'Locked · '+(h?h+'h ':'')+m+'m '+String(sec).padStart(2,'0')+'s remaining';
            s--; setTimeout(tick, 1000);
        };
        tick();
    });
}

function openTerms(track) {
    S.pendingTrack = track;
    document.getElementById('terms-track-sub').textContent = cap(track) + ' Track — please read before starting';
    const cb = document.getElementById('terms-agree');
    cb.checked = false;
    document.getElementById('terms-start-btn').disabled = true;
    cb.onchange = () => { document.getElementById('terms-start-btn').disabled = !cb.checked; };
    document.getElementById('terms-start-btn').onclick = () => startWithCountdown(track);
    show('scr-terms');
}

function startWithCountdown(track) {
    if (starting) return;
    starting = true;
    document.getElementById('terms-start-btn').disabled = true;
    document.getElementById('ready-track-name').textContent = cap(track) + ' Assessment';
    show('scr-ready');
    let n = 3;
    const countEl = document.getElementById('ready-count');
    countEl.textContent = n;
    const iv = setInterval(() => {
        n--;
        if (n <= 0) { clearInterval(iv); startQuiz(track); return; }
        countEl.textContent = n;
    }, 1000);
}

function startQuiz(track) {
    starting = true;
    RQ.apiPost('quiz/start', {track}).then(r => {
        const d = r.data;
        const timeLimit = d.time_limit_minutes * 60;
        // The server owns the clock: a resumed attempt continues where it was.
        const remaining = d.remaining_seconds ?? timeLimit;
        const answers = {};
        d.questions.forEach(q => { if (q.selected_option !== null && q.selected_option !== undefined) answers[q.id] = q.selected_option; });
        S = { questions: d.questions, answers, idx: 0, attemptId: d.attempt_id,
              track: d.track, passMark: d.pass_mark, startTs: Date.now() - (timeLimit - remaining) * 1000,
              timeLimit, timerInt: null, pendingTrack: null, pending: new Set(), submitting: false };
        document.getElementById('qh-track').textContent = cap(d.track) + ' Track';
        if (d.resumed) RQ.toast('Resumed your attempt in progress.', 'success');
        runTimer();
        renderGrid();
        renderQuestion();
        show('scr-quiz');
    }, b => { RQ.toast(b.message || 'Could not start.', 'error'); loadSession(); })
    .finally(() => { starting = false; });
}

function runTimer() {
    clearInterval(S.timerInt);
    S.timerInt = setInterval(() => {
        const left = S.timeLimit - Math.floor((Date.now()-S.startTs)/1000);
        if (left <= 0) { document.getElementById('qh-timer').textContent = '00:00'; submitQuiz(true); return; }
        const tEl = document.getElementById('qh-timer');
        tEl.textContent = String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');
        tEl.classList.toggle('urgent', left < 60);
    }, 500);
}

function renderGrid() {
    const g = document.getElementById('q-grid');
    g.innerHTML = '';
    S.questions.forEach((q, i) => {
        const answered = S.answers[q.id] !== undefined && S.answers[q.id] !== null;
        const skipped = S.answers[q.id] === null;
        const btn = document.createElement('button');
        btn.className = 'q-dot'+(i===S.idx?' current':skipped?' skipped':answered?' answered':'');
        btn.textContent = i+1;
        btn.addEventListener('click', () => { S.idx=i; renderQuestion(); });
        g.appendChild(btn);
    });
}

function renderQuestion() {
    const q = S.questions[S.idx];
    document.getElementById('qh-progress').textContent = 'Question '+(S.idx+1)+' of '+S.questions.length;
    const imgEl = document.getElementById('q-img');
    if (q.image_path) { imgEl.src = '/'+q.image_path; imgEl.style.display='block'; }
    else { imgEl.style.display='none'; }
    document.getElementById('q-text').textContent = q.question_text;
    const opts = document.getElementById('q-options');
    opts.innerHTML = '';
    const sel = S.answers[q.id];
    q.options.forEach((opt, i) => {
        const label = document.createElement('label');
        label.className = 'q-option'+(sel===i?' selected':'');
        const radio = document.createElement('input');
        radio.type='radio'; radio.name='opt'; radio.checked = sel===i;
        // The radio sits inside the label, so a click anywhere on the label fires this once.
        radio.addEventListener('change', () => { saveAnswer(q.id, i); renderQuestion(); });
        const span = document.createElement('span');
        span.className = 'q-option-text';
        span.textContent = String.fromCharCode(65+i)+'. '+opt;
        label.appendChild(radio); label.appendChild(span);
        opts.appendChild(label);
    });
    const last = S.idx === S.questions.length-1;
    document.getElementById('btn-prev').disabled = S.idx===0;
    document.getElementById('btn-next').style.display = last?'none':'inline-flex';
    document.getElementById('btn-submit').style.display = last?'inline-flex':'none';
    renderGrid();
}

function saveAnswer(questionId, option) {
    if (S.submitting) return;
    S.answers[questionId] = option;
    const elapsed = Math.floor((Date.now()-S.startTs)/1000);
    // Tracked so submit waits for in-flight saves instead of racing them.
    const p = RQ.apiPost('quiz/answer', {attempt_id: S.attemptId, question_id: questionId, selected_option: option, elapsed})
        .catch(b => RQ.toast('Answer not saved: '+(b.message||'please try again.'), 'error'))
        .finally(() => S.pending.delete(p));
    S.pending.add(p);
    renderGrid();
}

document.getElementById('btn-next').addEventListener('click', () => { if(S.idx<S.questions.length-1){S.idx++;renderQuestion();} });
document.getElementById('btn-prev').addEventListener('click', () => { if(S.idx>0){S.idx--;renderQuestion();} });
document.getElementById('btn-skip').addEventListener('click', () => {
    const q = S.questions[S.idx];
    if (S.answers[q.id] === undefined) {
        saveAnswer(q.id, null);
    }
    if (S.idx < S.questions.length-1) { S.idx++; renderQuestion(); }
});
document.getElementById('btn-submit').addEventListener('click', () => submitQuiz(false));
document.getElementById('btn-submit2').addEventListener('click', () => submitQuiz(false));

function setSubmitting(on) {
    S.submitting = on;
    ['btn-submit','btn-submit2'].forEach(id => { document.getElementById(id).disabled = on; });
}

function submitQuiz(auto, force) {
    if (S.submitting) return;
    if (!auto && !force) {
        const unanswered = S.questions.filter(q => S.answers[q.id]===undefined || S.answers[q.id]===null).length;
        if (unanswered) { confirmModal('Unanswered Questions', unanswered+' question(s) are unanswered. Are you sure you want to submit?', ()=>submitQuiz(false,true), 'Submit Anyway'); return; }
    }
    document.getElementById('confirm-overlay').classList.remove('open');
    setSubmitting(true);
    clearInterval(S.timerInt);
    const timeUsed = Math.floor((Date.now()-S.startTs)/1000);
    Promise.allSettled([...S.pending])
        .then(() => RQ.apiPost('quiz/submit', {attempt_id:S.attemptId, time_used_seconds:timeUsed}))
        .then(r => { setSubmitting(false); renderResult(r.data); }, b => {
            setSubmitting(false);
            RQ.toast(b.message||'Submit failed.','error');
            if (b.status === 404 || b.status === 409) { loadSession(); return; }
            runTimer(); // keep the clock running so the user can retry (auto-submits again at 0)
        });
}

function renderResult(d) {
    const passed = d.passed;
    const total = d.total || (d.correct_count+d.wrong_count+d.unanswered_count);
    const pct = total ? Math.round(d.correct_count/total*100) : 0;
    let html =
        '<div class="result-top">'+
        '<div class="result-icon" style="background:'+(passed?'#DCFCE7':'#FFE4E6')+'">'+
        '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="'+(passed?'#14532D':'#9F1239')+'" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">'+(passed?'<polyline points="20 6 9 17 4 12"/>':'<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>')+'</svg>'+
        '</div>'+
        '<div class="result-verdict" style="color:'+(passed?'#059669':'#E11D48')+'">'+(passed?'PASSED':'FAILED')+'</div>'+
        '<div class="result-track">'+cap(d.track)+' Track</div>'+
        '<div class="result-score">'+pct+'<span style="font-size:22px;color:var(--muted);font-weight:500">%</span></div>'+
        '<div class="result-score-sub">'+d.correct_count+' correct of '+total+' · pass mark '+d.pass_mark+'</div>'+
        '</div>'+
        '<div class="result-stats">'+
        rstat(d.correct_count,'Correct','#14532D','#DCFCE7')+
        rstat(d.wrong_count,'Wrong','#9F1239','#FFE4E6')+
        rstat(d.unanswered_count,'Skipped','var(--muted)','#F8FAFC')+
        '</div>'+
        '<div class="result-actions">';
    if (passed && d.cert_code) {
        html += '<a href="/certificate/download/'+RQ.esc(d.cert_code)+'" class="btn-cert">'+
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>'+
            'Download Certificate</a>';
    } else {
        let lockWhen = d.lock_until ? RQ.esc(d.lock_until) : '';
        if (d.lock_until_ms) {
            lockWhen = RQ.esc(new Date(d.lock_until_ms).toLocaleString(undefined,{month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'}));
        }
        const lockMsg = lockWhen ? 'Track locked until '+lockWhen : 'Locked for retake — please wait.';
        html += '<div class="result-lock-msg">🔒 '+lockMsg+'</div>';
    }
    html += '<button class="result-back" onclick="loadSession()">← Back to tracks</button></div>';
    document.getElementById('result-card').innerHTML = html;
    show('scr-result');
}
function rstat(val, label, color, bg) {
    return '<div class="result-stat" style="background:'+bg+'">'+
        '<div class="sv" style="color:'+color+'">'+val+'</div>'+
        '<div class="sl">'+label+'</div></div>';
}
</script>
@endpush
