document.addEventListener('DOMContentLoaded', function() {
    var regForm = document.getElementById('registerForm');
    var alertC = document.getElementById('alertContainer');

    function showAlert(msg, type) {
        alertC.innerHTML = '<div class="alert alert-' + type + '">' + msg + '</div>';
    }

    function validateEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    if (regForm) {
        regForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            var role = document.getElementById('role').value;
            var fullName = document.getElementById('full_name').value.trim();
            var email = document.getElementById('email').value.trim();
            var dept = document.getElementById('department').value;
            var pass = document.getElementById('password').value;

            if (!fullName || !email || !dept || !pass) {
                showAlert('Please fill in all required fields.', 'error');
                return;
            }
            if (!validateEmail(email)) {
                showAlert('Please enter a valid email address.', 'error');
                return;
            }
            if (pass.length < 6) {
                showAlert('Password must be at least 6 characters.', 'error');
                return;
            }

            var btn = regForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = 'Creating Account...';

            var fdata = new URLSearchParams();
            fdata.append('role', role);
            fdata.append('full_name', fullName);
            fdata.append('email', email);
            fdata.append('department', dept);
            fdata.append('password', pass);
            fdata.append('ajax', '1');

            fetch('php/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: fdata.toString()
            })
            .then(function(res) { return res.json(); })
            .then(function(result) {
                if (result.success) {
                    showAlert('Account created! Redirecting to login...', 'success');
                    setTimeout(function() {
                        window.location.href = 'login.html';
                    }, 1500);
                } else {
                    showAlert(result.message, 'error');
                    btn.disabled = false;
                    btn.textContent = 'Create Account';
                }
            })
            .catch(function(err) {
                console.error('Registration Error:', err);
                showAlert('An error occurred. Please try again.', 'error');
                btn.disabled = false;
                btn.textContent = 'Create Account';
            });
        });
    }
});
