document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const alertContainer = document.getElementById('alertContainer');

    window.togglePassword = function() {
        const p = document.getElementById('password');
        const i = document.getElementById('eyeIcon');
        p.type = p.type === 'password' ? 'text' : 'password';
        i.classList.toggle('fa-eye');
        i.classList.toggle('fa-eye-slash');
    };

    function showAlert(msg, type) {
        const d = document.createElement('div');
        d.className = `alert alert-${type}`;
        d.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i><span>${msg}</span>`;
        alertContainer.innerHTML = '';
        alertContainer.appendChild(d);
        setTimeout(() => d.remove(), 5000);
    }

    function validateEmail(email) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email); }

    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const email = emailInput.value.trim();
            const pass = passwordInput.value;

            if (!email || !pass) { showAlert('Please enter both email and password.', 'error'); return; }
            if (!validateEmail(email)) { showAlert('Please enter a valid email address.', 'error'); return; }

            const btn = loginForm.querySelector('button[type="submit"]');
            const btnText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';

            try {
                const res = await fetch('php/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `email=${encodeURIComponent(email)}&password=${encodeURIComponent(pass)}&ajax=1`
                });
                const result = await res.json();

                if (result.success) {
                    showAlert('Login successful! Redirecting...', 'success');
                    localStorage.setItem('userLoggedIn', 'true');
                    setTimeout(() => {
                        if (email === 'admin@school.com') window.location.href = 'admin_dashboard.html';
                        else if (email.includes('teacher') || email.includes('john') || email.includes('sarah') || email.includes('michael')) window.location.href = 'teacher_dashboard.html';
                        else window.location.href = 'student_dashboard.html';
                    }, 1000);
                } else {
                    showAlert(result.message || 'Invalid email or password.', 'error');
                    btn.disabled = false;
                    btn.innerHTML = btnText;
                }
            } catch (err) {
                console.error('Login Error:', err);
                showAlert('An error occurred. Please try again.', 'error');
                btn.disabled = false;
                btn.innerHTML = btnText;
            }
        });
    }

    checkSession();
    async function checkSession() { try { await fetch('php/config.php'); } catch (e) { console.log('Session check skipped'); } }

    emailInput.addEventListener('input', function() { this.style.borderColor = this.value && !validateEmail(this.value) ? 'var(--error)' : ''; });
    emailInput.addEventListener('input', () => alertContainer.innerHTML = '');
    passwordInput.addEventListener('input', () => alertContainer.innerHTML = '');
});
