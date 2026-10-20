@extends('layouts.app')
@section('title', 'Register · Northwind University')
@section('content')
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--navy:#1a2341;--blue:#2563eb;--cyan:#29abe2;--body-bg:#f0f4fb;--white:#fff;--text:#1e293b;--muted:#64748b;--border:#e2e8f0}
body{font-family:'Inter',sans-serif;background:var(--body-bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.wrap{width:100%;max-width:460px}
.logo-block{text-align:center;margin-bottom:24px}
.logo-pill{background:linear-gradient(120deg,#1a2341 0%,#2563eb 55%,#29abe2 100%);border-radius:14px;padding:14px 24px;display:inline-block}
.logo-pill .rq{font-size:24px;font-weight:800;color:#fff;letter-spacing:-1px}
.logo-pill .sub{font-size:9px;color:rgba(255,255,255,.7);letter-spacing:2px;text-transform:uppercase;margin-top:2px}
.logo-block h1{font-size:20px;font-weight:700;color:var(--navy);margin-top:10px}
.logo-block p{font-size:13px;color:var(--muted);margin-top:3px}
.card{background:var(--white);border-radius:16px;border:1px solid var(--border);box-shadow:0 2px 12px rgba(26,35,65,.10);padding:28px}
.form-row{margin-bottom:14px}
.form-row label{display:block;font-size:11px;font-weight:600;color:var(--navy);margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px}
.form-row input{width:100%;padding:9px 13px;border:1.5px solid var(--border);border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;outline:none;transition:border-color .15s;color:var(--text)}
.form-row input:focus{border-color:var(--blue)}
.hint{font-size:11px;color:var(--muted);margin-top:4px}
.btn-go{width:100%;padding:12px;background:linear-gradient(90deg,var(--blue),var(--cyan));color:#fff;border:none;border-radius:8px;font-family:'Inter',sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:opacity .15s;margin-top:6px}
.btn-go:hover{opacity:.9}.btn-go:disabled{opacity:.5;cursor:not-allowed}
.err-box{background:#fef2f2;border:1px solid #fecaca;color:#7f1d1d;border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px;display:none}
.info-box{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:8px;padding:10px 14px;font-size:12px;margin-bottom:16px;display:flex;align-items:flex-start;gap:8px}
.foot{text-align:center;margin-top:18px;font-size:13px;color:var(--muted)}
.foot a{color:var(--blue);font-weight:600;text-decoration:none}
.spinner{display:inline-block;width:13px;height:13px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;vertical-align:middle;margin-right:5px}
@keyframes spin{to{transform:rotate(360deg)}}
</style>
<div class="wrap">
    <div class="logo-block">
        <div class="logo-pill"><div class="rq">RQ</div><div class="sub">University</div></div>
        <h1>Create Your Account</h1>
        <p>Register to access the assessment portal</p>
    </div>
    <div class="card">
        <div class="info-box"><span>ℹ️</span><div>Registration creates a <strong>candidate</strong> account. Admin accounts are created by your administrator.</div></div>
        <div class="err-box" id="err"></div>
        <div class="form-row"><label>Full Name</label><input type="text" id="name" placeholder="Jane Smith" autocomplete="name"></div>
        <div class="form-row"><label>Email Address</label><input type="email" id="email" placeholder="you@company.com" autocomplete="email"></div>
        <div class="form-row"><label>Company <span style="font-weight:400;color:var(--muted);text-transform:none">(optional)</span></label><input type="text" id="company" placeholder="Your company name"></div>
        <div class="form-row"><label>Password</label><input type="password" id="pw" placeholder="Minimum 6 characters" autocomplete="new-password"><div class="hint">At least 6 characters</div></div>
        <div class="form-row"><label>Confirm Password</label><input type="password" id="pw2" placeholder="Repeat password" autocomplete="new-password"></div>
        <button class="btn-go" id="btn" onclick="doRegister()">Create Account →</button>
    </div>
    <div class="foot">Already have an account? <a href="/login">Sign in</a></div>
</div>
@endsection
@push('scripts')
<script>
async function doRegister() {
    const btn = document.getElementById('btn');
    const err = document.getElementById('err');
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const company = document.getElementById('company').value.trim();
    const pw = document.getElementById('pw').value;
    const pw2 = document.getElementById('pw2').value;
    err.style.display = 'none';
    if (!name || !email || !pw) { showErr('Please fill in all required fields.'); return; }
    if (pw !== pw2) { showErr('Passwords do not match.'); return; }
    btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>Creating account…';
    try {
        await RQ.apiPost('register', {name, email, company, password: pw, password_confirmation: pw2});
        window.location = '/quiz';
    } catch (e) {
        let msg = (e && e.message) || 'Registration failed.';
        if (e && e.errors) msg = Object.values(e.errors).flat().join(' ');
        showErr(msg);
        btn.disabled = false; btn.textContent = 'Create Account →';
    }
}
function showErr(msg) { const e=document.getElementById('err'); e.textContent=msg; e.style.display='block'; }
document.getElementById('pw2').addEventListener('keydown', e => { if (e.key==='Enter') doRegister(); });
</script>
@endpush
