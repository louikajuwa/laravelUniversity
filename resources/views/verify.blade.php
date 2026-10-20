@extends('layouts.app')
@section('title', 'Verify Certificate · Northwind University')
@section('content')
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--navy:#1a2341;--blue:#2563eb;--body-bg:#f7f8fa;--white:#fff;--text:#0f172a;--muted:#64748b;--border:#e5e7eb}
body{font-family:'Inter',sans-serif;background:var(--body-bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.wrap{max-width:520px;width:100%}
.logo-area{text-align:center;margin-bottom:24px}
.logo-area img{max-width:280px;border-radius:12px}
.card{background:var(--white);border:1px solid var(--border);border-radius:16px;box-shadow:0 4px 24px rgba(15,23,42,.06);padding:36px 32px}
.card-title{font-size:18px;font-weight:700;color:var(--navy);text-align:center;margin-bottom:4px}
.card-sub{font-size:13px;color:var(--muted);text-align:center;margin-bottom:20px}
.search-row{display:flex;gap:10px;margin-bottom:20px}
.search-row input{flex:1;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;outline:none;transition:border-color .15s;color:var(--text)}
.search-row input:focus{border-color:var(--blue)}
.search-row button{padding:10px 20px;background:linear-gradient(90deg,#2563eb,#29abe2);color:#fff;border:none;border-radius:8px;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap}
.search-row button:hover{opacity:.9}.search-row button:disabled{opacity:.5;cursor:not-allowed}
.vrow{display:flex;justify-content:space-between;gap:16px;padding:12px 0;border-bottom:1px solid #eef2f7;font-size:14px}
.vrow:last-child{border-bottom:none}
.vrow .l{color:var(--muted)}.vrow .r{color:var(--text);font-weight:600;text-align:right}
.badge{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700}
.result-icon{width:72px;height:72px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.result-title{font-size:22px;font-weight:800;color:var(--text);text-align:center;margin-bottom:6px}
.result-sub{font-size:14px;color:var(--muted);text-align:center;line-height:1.6;margin-bottom:20px}
#result{display:none}
.foot{text-align:center;margin-top:20px;font-size:11px;color:#94a3b8}
</style>
<div class="wrap">
    <div class="logo-area"><img src="{{ asset('favicon.ico') }}" alt="Northwind University" onerror="this.style.display='none'"></div>
    <div class="card">
        <div class="card-title">Certificate Verification</div>
        <div class="card-sub">Enter the certificate ID printed on the certificate</div>
        <div class="search-row">
            <input type="text" id="code" placeholder="e.g. RQU-BSC-AB12CD34" autocomplete="off">
            <button id="vbtn" onclick="doVerify()">Verify →</button>
        </div>
        <div id="result"></div>
    </div>
    <div class="foot">&copy; {{ date('Y') }} Northwind University · <a href="/login" style="color:#64748b">Sign in</a></div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('code').addEventListener('keydown', e => { if (e.key==='Enter') doVerify(); });
function esc(s){return String(s||'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function vrow(l,v){return '<div class="vrow"><span class="l">'+l+'</span><span class="r">'+v+'</span></div>';}
async function checkPdf(file, expected) {
    const out = document.getElementById('pdfcheck-out');
    if (!file) { out.textContent=''; return; }
    if (!window.crypto || !crypto.subtle) {
        out.style.color='#b45309'; out.textContent='File checking needs a secure (https or localhost) connection.'; return;
    }
    try {
        const buf = await file.arrayBuffer();
        const hash = await crypto.subtle.digest('SHA-256', buf);
        const hex = Array.from(new Uint8Array(hash)).map(b=>b.toString(16).padStart(2,'0')).join('');
        if (hex === String(expected).toLowerCase()) {
            out.style.color='#16a34a'; out.textContent='✓ This file is identical to the certificate issued.';
        } else {
            out.style.color='#dc2626'; out.textContent='✗ This file does not match the issued certificate.';
        }
    } catch (err) {
        out.style.color='#dc2626'; out.textContent='Could not read this file.';
    }
}
async function doVerify() {
    const code = document.getElementById('code').value.trim();
    if (!code) return;
    const btn = document.getElementById('vbtn');
    const res = document.getElementById('result');
    btn.disabled=true; btn.textContent='…'; res.style.display='none';
    try {
        const r = await RQ.apiPost('verify', {cert_code: code});
        const d = r.data || {};
        res.style.display = 'block';
        if (d.valid) {
            const isAdv = d.track==='advanced';
            const bg = isAdv?'#fef3c7':'#dbeafe', fg = isAdv?'#b45309':'#2563eb';
            res.innerHTML =
                '<div class="result-icon" style="background:#dcfce7"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></div>'+
                '<div class="result-title">Certificate Verified</div>'+
                '<div class="result-sub">This code matches a certificate issued by Northwind University.</div>'+
                '<div style="text-align:center;margin-bottom:18px"><span class="badge" style="background:'+bg+';color:'+fg+'">'+(isAdv?'Advanced':'Basic')+' Certification</span></div>'+
                '<div style="border-top:1px solid #eef2f7">'+
                vrow('Candidate',esc(d.candidate_name))+
                (d.company?vrow('Company',esc(d.company)):'')+
                vrow('Certificate ID','<span style="color:#2563eb">'+esc(d.cert_code)+'</span>')+
                (d.validation_number?vrow('Validation No.','<span style="color:#6d28d9">'+esc(d.validation_number)+'</span>'):'')+
                vrow('Score',esc(d.score_pct)+'% ('+esc(d.correct_count)+' correct)')+
                vrow('Issued',esc(d.issued_date||'—'))+
                vrow('File fingerprint (SHA-256)','<span style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;word-break:break-all">'+(d.pdf_sha256?esc(d.pdf_sha256):'—')+'</span>')+
                '</div>'+
                (d.pdf_sha256?
                '<div style="margin-top:20px;padding-top:16px;border-top:1px solid #eef2f7">'+
                '<div style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:8px">Check a PDF file</div>'+
                '<input type="file" id="pdfcheck" accept="application/pdf" style="font-size:13px;max-width:100%">'+
                '<div id="pdfcheck-out" style="font-size:13px;font-weight:600;margin-top:10px"></div>'+
                '<div style="font-size:11px;color:#94a3b8;margin-top:10px;line-height:1.5">Integrity check: confirms the file is byte-for-byte identical to the one issued. It is not a digital signature. The file never leaves your device.</div>'+
                '</div>':'');
            if (d.pdf_sha256) {
                document.getElementById('pdfcheck').addEventListener('change', e => checkPdf(e.target.files[0], d.pdf_sha256));
            }
        } else {
            res.innerHTML =
                '<div class="result-icon" style="background:#fef2f2"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>'+
                '<div class="result-title">Certificate Not Found</div>'+
                '<div class="result-sub">'+(code?'No certificate matches <strong>'+esc(code)+'</strong>.<br>':'')+'Please check the code and try again.</div>';
        }
    } catch(e) {
        res.style.display='block';
        res.innerHTML='<div class="result-title">Could not verify right now</div><div class="result-sub">Could not verify right now, please try again.</div>';
    }
    btn.disabled=false; btn.textContent='Verify →';
}
</script>
@endpush
