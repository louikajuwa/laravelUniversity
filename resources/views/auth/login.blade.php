@extends('layouts.app')
@section('title', 'Login · Northwind University')
@section('content')
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--navy:#1a2341;--blue:#2563eb;--cyan:#29abe2;--body-bg:#f0f4fb;--white:#fff;--text:#1e293b;--muted:#64748b;--border:#e2e8f0}
body{font-family:'Inter',sans-serif;background:var(--body-bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.wrap{width:100%;max-width:420px}
.logo-block{text-align:center;margin-bottom:28px}
.logo-pill{background:linear-gradient(120deg,#1a2341 0%,#2563eb 55%,#29abe2 100%);border-radius:14px;padding:16px 28px;display:inline-block}
.logo-pill .rq{font-size:26px;font-weight:800;color:#fff;letter-spacing:-1px}
.logo-pill .sub{font-size:9px;color:rgba(255,255,255,.7);letter-spacing:2px;text-transform:uppercase;margin-top:2px}
.logo-block h1{font-size:21px;font-weight:700;color:var(--navy);margin-top:12px}
.logo-block p{font-size:13px;color:var(--muted);margin-top:3px}
.card{background:var(--white);border-radius:16px;border:1px solid var(--border);box-shadow:0 2px 12px rgba(26,35,65,.10);padding:30px 28px}
.form-row{margin-bottom:15px}
.form-row label{display:block;font-size:11px;font-weight:600;color:var(--navy);margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
.form-row input{width:100%;padding:10px 13px;border:1.5px solid var(--border);border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;outline:none;transition:border-color .15s;color:var(--text)}
.form-row input:focus{border-color:var(--blue)}
.btn-go{width:100%;padding:12px;background:linear-gradient(90deg,var(--blue),var(--cyan));color:#fff;border:none;border-radius:8px;font-family:'Inter',sans-serif;font-size:15px;font-weight:600;cursor:pointer;transition:opacity .15s;margin-top:4px}
.btn-go:hover{opacity:.9}.btn-go:disabled{opacity:.5;cursor:not-allowed}
.err-box{background:#fef2f2;border:1px solid #fecaca;color:#7f1d1d;border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px;display:none}
.foot{text-align:center;margin-top:20px;font-size:13px;color:var(--muted)}
.foot a{color:var(--blue);font-weight:600;text-decoration:none}
.spinner{display:inline-block;width:13px;height:13px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:5px}
@keyframes spin{to{transform:rotate(360deg)}}
</style>
<div class="wrap">
    <div class="logo-block">
        <div class="logo-pill"><div class="rq">RQ</div><div class="sub">University</div></div>
        <h1>Northwind University</h1>
        <p>Assessment &amp; Certification Portal</p>
    </div>
    <div class="card">
        <div class="err-box" id="err"></div>
        <div class="form-row"><label>Email Address</label><input type="email" id="email" placeholder="you@example.com" autocomplete="email"></div>
        <div class="form-row"><label>Password</label><input type="password" id="pw" placeholder="••••••••" autocomplete="current-password"></div>
        <button class="btn-go" id="btn" onclick="doLogin()">Sign In</button>
    </div>
    <div class="foot">No account? <a href="/register">Register here</a> &nbsp;·&nbsp; <a href="/verify">Verify a certificate</a></div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('pw').addEventListener('keydown', e => { if (e.key==='Enter') doLogin(); });
document.getElementById('email').addEventListener('keydown', e => { if (e.key==='Enter') doLogin(); });
async function doLogin() {
    const btn = document.getElementById('btn');
    const err = document.getElementById('err');
    const email = document.getElementById('email').value.trim();
    const pw = document.getElementById('pw').value;
    if (!email || !pw) { err.textContent='Please enter your email and password.'; err.style.display='block'; return; }
    btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>Signing in…'; err.style.display='none';
    try {
        const r = await RQ.apiPost('login', {email, password: pw});
        window.location = (r.data && r.data.role === 'admin') ? '/admin' : '/quiz';
    } catch (e) {
        err.textContent = (e && e.message) || 'Invalid email or password.';
        err.style.display = 'block';
        btn.disabled = false; btn.textContent = 'Sign In';
    }
}
</script>
@endpush
