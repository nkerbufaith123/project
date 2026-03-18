document.addEventListener('DOMContentLoaded', function() {
    const navT = document.querySelector('.nav-toggle');
    const navL = document.querySelector('.nav-links');
    const navB = document.querySelector('.nav-buttons');

    if (navT) {
        navT.addEventListener('click', function() {
            if (navL) {
                navL.style.display = navL.style.display === 'flex' ? 'none' : 'flex';
                navL.style.position = 'absolute'; navL.style.top = '100%'; navL.style.left = '0'; navL.style.right = '0';
                navL.style.background = '#fff'; navL.style.flexDirection = 'column'; navL.style.padding = '20px';
                navL.style.boxShadow = '0 4px 20px rgba(0,0,0,0.1)';
            }
            if (navB) {
                navB.style.display = navB.style.display === 'flex' ? 'none' : 'flex';
                navB.style.flexDirection = 'column'; navB.style.gap = '10px'; navB.style.marginTop = '10px';
            }
        });
    }

    document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const t = this.getAttribute('href');
            if (t === '#') return;
            const te = document.querySelector(t);
            if (te) window.scrollTo({ top: te.offsetTop - document.querySelector('.navbar').offsetHeight, behavior: 'smooth' });
        });
    });

    const secs = document.querySelectorAll('section[id]');
    const navIs = document.querySelectorAll('.nav-links a');

    function updAct() {
        const sy = window.pageYOffset;
        secs.forEach(s => {
            const sh = s.offsetHeight, st = s.offsetTop - 150, sid = s.getAttribute('id');
            if (sy > st && sy <= st + sh) navIs.forEach(i => {
                i.classList.remove('active');
                if (i.getAttribute('href') === '#' + sid) i.classList.add('active');
            });
        });
    }
    window.addEventListener('scroll', updAct);

    const nb = document.querySelector('.navbar');
    window.addEventListener('scroll', () => nb.style.boxShadow = window.scrollY > 50 ? '0 4px 20px rgba(0,0,0,0.15)' : '0 4px 20px rgba(0,0,0,0.1)');

    const anEls = document.querySelectorAll('.about-card, .feature-card, .step, .contact-card');
    const obs = new IntersectionObserver((ents) => ents.forEach(en => { if (en.isIntersecting) { en.target.style.opacity = '1'; en.target.style.transform = 'translateY(0)'; } }), { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    anEls.forEach(el => { el.style.opacity = '0'; el.style.transform = 'translateY(30px)'; el.style.transition = 'opacity 0.6s ease, transform 0.6s ease'; obs.observe(el); });

    const nf = document.querySelector('.newsletter-form');
    if (nf) {
        nf.addEventListener('submit', function(e) {
            e.preventDefault();
            const em = this.querySelector('input[type="email"]').value;
            if (em && validateEmail(em)) { showNotification('Thank you for subscribing!', 'success'); this.querySelector('input[type="email"]').value = ''; }
            else showNotification('Please enter a valid email address.', 'error');
        });
    }

    let lst = 0;
    window.addEventListener('scroll', function() {
        const st = window.pageYOffset || document.documentElement.scrollTop;
        nb.style.transform = st > lst && st > 100 ? 'translateY(-100%)' : 'translateY(0)';
        lst = st;
    });
});

function validateEmail(email) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email); }

function showNotification(msg, type) {
    const n = document.createElement('div');
    n.className = `notification notification-${type}`;
    n.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i><span>${msg}</span>`;
    n.style.position = 'fixed'; n.style.top = '100px'; n.style.right = '20px'; n.style.padding = '16px 24px';
    n.style.borderRadius = '8px'; n.style.background = type === 'success' ? '#4CAF50' : '#F44336';
    n.style.color = '#fff'; n.style.display = 'flex'; n.style.alignItems = 'center'; n.style.gap = '12px';
    n.style.zIndex = '10000'; n.style.animation = 'slideIn 0.3s ease';

    if (!document.getElementById('notification-styles')) {
        const s = document.createElement('style');
        s.id = 'notification-styles';
        s.textContent = `@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}@keyframes slideOut{from{transform:translateX(0);opacity:1}to{transform:translateX(100%);opacity:0}}`;
        document.head.appendChild(s);
    }
    document.body.appendChild(n);
    setTimeout(() => { n.style.animation = 'slideOut 0.3s ease'; setTimeout(() => n.remove(), 300); }, 3000);
}

function showLoader() {
    const l = document.createElement('div');
    l.className = 'loader';
    l.innerHTML = '<div class="spinner"></div>';
    l.style.position = 'fixed'; l.style.top = '0'; l.style.left = '0'; l.style.width = '100%'; l.style.height = '100%';
    l.style.background = 'rgba(0,0,0,0.5)'; l.style.display = 'flex'; l.style.justifyContent = 'center'; l.style.alignItems = 'center'; l.style.zIndex = '9999';
    const sp = l.querySelector('.spinner');
    sp.style.width = '50px'; sp.style.height = '50px'; sp.style.border = '5px solid #f3f3f3'; sp.style.borderTop = '5px solid #1E88E5';
    sp.style.borderRadius = '50%'; sp.style.animation = 'spin 1s linear infinite';
    if (!document.getElementById('spinner-styles')) {
        const s = document.createElement('style');
        s.id = 'spinner-styles'; s.textContent = '@keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}';
        document.head.appendChild(s);
    }
    document.body.appendChild(l);
    return l;
}

function hideLoader(l) { if (l) l.remove(); }
function formatDate(ds) { return new Date(ds).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }); }
function formatTime(ds) { return new Date(ds).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }); }

function getRelativeTime(ds) {
    const d = new Date(ds), n = new Date(), diff = n - d;
    const m = Math.floor(diff / 60000), h = Math.floor(diff / 3600000), da = Math.floor(diff / 86400000);
    if (m < 1) return 'Just now';
    if (m < 60) return `${m} minute${m > 1 ? 's' : ''} ago`;
    if (h < 24) return `${h} hour${h > 1 ? 's' : ''} ago`;
    if (da < 7) return `${da} day${da > 1 ? 's' : ''} ago`;
    return formatDate(ds);
}

async function apiRequest(url, method = 'GET', data = null) {
    const opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (data) opts.body = JSON.stringify(data);
    try {
        const res = await fetch(url, opts);
        const result = await res.json();
        if (!res.ok) throw new Error(result.message || 'Something went wrong');
        return result;
    } catch (e) { console.error('API Error:', e); throw e; }
}

function isUserLoggedIn() { return localStorage.getItem('userLoggedIn') === 'true'; }
function redirectToDashboard(role) {
    switch (role) {
        case 'admin': window.location.href = 'admin_dashboard.html'; break;
        case 'teacher': window.location.href = 'teacher_dashboard.html'; break;
        case 'student': window.location.href = 'student_dashboard.html'; break;
        default: window.location.href = 'index.html';
    }
}

window.QRAttendance = { validateEmail, showNotification, showLoader, hideLoader, formatDate, formatTime, getRelativeTime, apiRequest, isUserLoggedIn, redirectToDashboard };
