/* Northwind University — shared frontend helpers */
(function (w) {
    'use strict';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function handle(path, r) {
        if ((r.status === 401 || r.status === 419) && !/^\/*(login|register|verify)\b/.test(path)) {
            window.location.href = '/login';
        }
        return r.text().then(t => {
            let j;
            try { j = JSON.parse(t); } catch (_) { return Promise.reject({message: 'Server error (' + r.status + '). Please try again.', status: r.status}); }
            return r.ok ? j : Promise.reject(Object.assign({}, j, {status: r.status}));
        });
    }

    function netErr() { return Promise.reject({message: 'Network error. Please check your connection.', status: 0}); }

    function apiPost(path, data) {
        return fetch('/api/' + path.replace(/^\/+/, ''), {
            method: 'POST', credentials: 'include',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            body: JSON.stringify(data || {})
        }).then(r => handle(path, r), netErr);
    }

    function apiUpload(path, formData) {
        return fetch('/api/' + path.replace(/^\/+/, ''), {
            method: 'POST', credentials: 'include',
            headers: {'X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            body: formData
        }).then(r => handle(path, r), netErr);
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function toast(msg, type) {
        const color = type === 'error' ? '#7f1d1d' : type === 'success' ? '#065f46' : '#1a2341';
        const el = document.createElement('div');
        el.style.cssText = 'position:fixed;bottom:24px;right:24px;padding:13px 18px;background:'+color+';color:#fff;border-radius:8px;font-size:13px;font-weight:500;box-shadow:0 8px 24px rgba(0,0,0,.25);z-index:9999;font-family:Inter,sans-serif;max-width:340px';
        el.textContent = (type === 'success' ? '✓ ' : type === 'error' ? '⚠ ' : '') + msg;
        document.body.appendChild(el);
        setTimeout(() => { el.style.opacity='0'; el.style.transition='opacity .3s'; setTimeout(()=>el.remove(),300); }, 2800);
    }

    function logout() {
        apiPost('logout', {}).finally(() => { window.location = '/login'; });
    }

    w.RQ = { apiPost, apiUpload, esc, toast, logout };
})(window);
