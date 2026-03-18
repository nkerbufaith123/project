let videoStream = null;
let currentSection = 'dashboard';

document.addEventListener('DOMContentLoaded', function() {
    setCurrentDate();
    loadStudentProfile();
    loadStudentStats();
    loadRecentAttendance();
    setupNavigation();
    setupForms();
});

function setCurrentDate() {
    const d = new Date();
    document.getElementById('currentDate').textContent = d.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
}

function setupNavigation() {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', function(e) {
            if (this.dataset.section) {
                e.preventDefault();
                showSection(this.dataset.section);
                document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
                this.classList.add('active');
            }
        });
    });
}

function showSection(section) {
    const sects = ['dashboard', 'scan', 'courses', 'history', 'settings'];
    sects.forEach(s => document.getElementById(s + 'Section').style.display = 'none');
    document.getElementById(section + 'Section').style.display = 'block';
    const titles = { dashboard: 'Dashboard', scan: 'Scan QR', courses: 'My Courses', history: 'Attendance History', settings: 'Settings' };
    document.getElementById('pageTitle').textContent = titles[section];
    if (section === 'courses') loadStudentCourses();
    if (section === 'history') loadAttendanceHistory();
    currentSection = section;
}

window.goToScan = function() { showSection('scan'); document.querySelector('[data-section="scan"]').classList.add('active'); document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active')); document.querySelector('[data-section="scan"]').classList.add('active'); };

async function loadStudentProfile() {
    try {
        const fd = new FormData(); fd.append('action', 'get_profile');
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const d = result.data;
            document.getElementById('studentName').textContent = d.full_name;
            document.getElementById('welcomeName').textContent = d.full_name;
            document.getElementById('studentMatricle').textContent = d.matricle_number || 'N/A';
            document.getElementById('settingsFullName').value = d.full_name;
            document.getElementById('settingsEmail').value = d.email;
            document.getElementById('settingsMatricle').value = d.matricle_number || 'N/A';
            document.getElementById('settingsDepartment').value = d.department;
        }
    } catch (e) { console.error('Error loading profile:', e); }
}

async function loadStudentStats() {
    try {
        const fd = new FormData(); fd.append('action', 'get_stats');
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const d = result.data;
            document.getElementById('totalCourses').textContent = d.total_courses;
            document.getElementById('presentCount').textContent = d.present_count;
            document.getElementById('absentCount').textContent = d.absent_count;
            document.getElementById('attendancePercentage').textContent = d.attendance_percentage + '%';
        }
    } catch (e) { console.error('Error loading stats:', e); }
}

async function loadRecentAttendance() {
    try {
        const fd = new FormData(); fd.append('action', 'get_attendance');
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const c = document.getElementById('recentAttendance');
            if (result.data.length === 0) { c.innerHTML = '<div class="loading-state"><i class="fas fa-clipboard-check"></i><p>No attendance records yet</p></div>'; return; }
            let html = '';
            result.data.slice(0, 5).forEach(r => { const dt = new Date(r.marked_at).toLocaleDateString(); html += `<div style="display:flex;justify-content:space-between;align-items:center;padding:14px 0;border-bottom:1px solid var(--gray-light);"><div><p style="font-weight:500;color:var(--navy-dark);">${r.course_name}</p><p style="font-size:13px;color:var(--gray-text);">${r.course_code}</p></div><div style="text-align:right;"><span class="status-badge ${r.status === 'present' ? 'present' : 'absent'}">${r.status}</span><p style="font-size:12px;color:var(--gray-text);margin-top:4px;">${dt}</p></div></div>`; });
            c.innerHTML = html;
        }
    } catch (e) { console.error('Error loading attendance:', e); }
}

async function loadStudentCourses() {
    try {
        const fd = new FormData(); fd.append('action', 'get_courses');
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const g = document.getElementById('coursesGrid');
            if (result.data.length === 0) { g.innerHTML = '<div class="loading-card"><i class="fas fa-book"></i><p>No courses enrolled yet</p></div>'; return; }
            let html = '';
            result.data.forEach(c => { html += `<div class="course-card"><div class="course-header"><span class="course-code">${c.course_code}</span></div><h4>${c.course_name}</h4><div class="course-stat"><i class="fas fa-building"></i><span>${c.department_name}</span></div><div class="course-stat"><i class="fas fa-user"></i><span>${c.teacher_name || 'TBA'}</span></div></div>`; });
            g.innerHTML = html;
        }
    } catch (e) { console.error('Error loading courses:', e); }
}

async function loadAttendanceHistory() {
    try {
        const fd = new FormData(); fd.append('action', 'get_attendance');
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const tbody = document.getElementById('historyTableBody');
            if (result.data.length === 0) { tbody.innerHTML = '<tr><td colspan="5" class="loading">No attendance records yet</td></tr>'; return; }
            let html = '';
            result.data.forEach(r => { const dt = new Date(r.marked_at).toLocaleDateString(); html += `<tr><td>${r.course_name}</td><td>${r.course_code}</td><td>${r.teacher_name || 'TBA'}</td><td>${dt}</td><td><span class="status-badge ${r.status === 'present' ? 'present' : 'absent'}">${r.status}</span></td></tr>`; });
            tbody.innerHTML = html;
        }
    } catch (e) { console.error('Error loading history:', e); }
}

window.startScanner = async function() {
    const v = document.getElementById('videoElement');
    const ce = document.getElementById('canvasElement');
    const c = ce.getContext('2d');
    const sb = document.getElementById('startScanBtn');
    const stb = document.getElementById('stopScanBtn');
    const stat = document.getElementById('scannerStatus');
    const ph = document.querySelector('.scanner-placeholder');

    try {
        videoStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        v.srcObject = videoStream;
        v.setAttribute('playsinline', 'true');
        v.play();
        ph.style.display = 'none';
        v.style.display = 'block';
        sb.style.display = 'none';
        stb.style.display = 'inline-flex';
        stat.innerHTML = '<p style="color:var(--success);"><i class="fas fa-spinner fa-spin"></i> Scanning for QR codes...</p>';
        requestAnimationFrame(tick);
    } catch (e) { console.error('Error starting scanner:', e); showToast('Could not access camera. Please grant permission.', 'error'); }
};

function tick() {
    if (videoStream && videoStream.readyState === videoStream.HAVE_ENOUGH_DATA) {
        const ve = document.getElementById('videoElement');
        const cle = document.getElementById('canvasElement');
        const ctx = cle.getContext('2d');
        cle.height = ve.videoHeight;
        cle.width = ve.videoWidth;
        ctx.drawImage(ve, 0, 0, cle.width, cle.height);
        const imageData = ctx.getImageData(0, 0, cle.width, cle.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'dontInvert' });
        if (code) { stopScanner(); processQRCode(code.data); return; }
    }
    if (videoStream) requestAnimationFrame(tick);
}

window.stopScanner = function() {
    if (videoStream) { videoStream.getTracks().forEach(t => t.stop()); videoStream = null; }
    const v = document.getElementById('videoElement');
    const sb = document.getElementById('startScanBtn');
    const stb = document.getElementById('stopScanBtn');
    const stat = document.getElementById('scannerStatus');
    const ph = document.querySelector('.scanner-placeholder');
    v.style.display = 'none';
    ph.style.display = 'flex';
    sb.style.display = 'inline-flex';
    stb.style.display = 'none';
    stat.innerHTML = '<p>Click "Start Camera" to begin scanning</p>';
};

async function processQRCode(qrData) {
    const stat = document.getElementById('scannerStatus');
    stat.innerHTML = '<p style="color:var(--primary-blue);"><i class="fas fa-spinner fa-spin"></i> Validating QR code...</p>';
    try {
        const fd = new FormData(); fd.append('action', 'scan_qr'); fd.append('qr_data', qrData);
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) showScanResult(result.data, true);
        else showScanResult({ message: result.message }, false);
    } catch (e) { console.error('Error processing QR:', e); showToast('Error processing QR code', 'error'); }
}

window.submitManualQR = async function() {
    const qr = document.getElementById('manualQRInput').value.trim();
    if (!qr) { showToast('Please enter QR code data', 'error'); return; }
    try {
        const fd = new FormData(); fd.append('action', 'scan_qr'); fd.append('qr_data', qr);
        const res = await fetch('php/student_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) showScanResult(result.data, true);
        else showScanResult({ message: result.message }, false);
    } catch (e) { console.error('Error submitting QR:', e); showToast('Error processing QR code', 'error'); }
};

function showScanResult(data, success) {
    const rc = document.getElementById('resultCard');
    const ri = document.getElementById('resultIcon');
    const rt = document.getElementById('resultTitle');
    if (success) {
        ri.className = 'result-icon success';
        ri.innerHTML = '<i class="fas fa-check-circle"></i>';
        rt.textContent = 'Attendance Marked!';
        document.getElementById('resultCourse').textContent = data.course_name;
        document.getElementById('resultDepartment').textContent = data.department || 'N/A';
        document.getElementById('resultStudent').textContent = data.student_name;
        document.getElementById('resultMatricle').textContent = data.matricle_number;
        document.getElementById('resultDate').textContent = data.date || new Date().toLocaleDateString();
        document.getElementById('resultTime').textContent = data.time;
    } else {
        ri.className = 'result-icon error';
        ri.innerHTML = '<i class="fas fa-exclamation-circle"></i>';
        rt.textContent = 'Error';
        document.getElementById('resultCourse').textContent = '-';
        document.getElementById('resultDepartment').textContent = '-';
        document.getElementById('resultStudent').textContent = '-';
        document.getElementById('resultMatricle').textContent = '-';
        document.getElementById('resultDate').textContent = '-';
        document.getElementById('resultTime').textContent = '-';
        document.querySelector('.result-details').innerHTML = `<p style="color:var(--error);">${data.message}</p>`;
    }
    document.getElementById('scanResult').style.display = 'block';
    document.getElementById('scannerPreview').style.display = 'none';
    document.getElementById('scannerStatus').style.display = 'none';
}

window.resetScanner = function() {
    document.getElementById('scanResult').style.display = 'none';
    document.getElementById('scannerPreview').style.display = 'flex';
    document.getElementById('scannerStatus').style.display = 'block';
    document.getElementById('manualQRInput').value = '';
    const v = document.getElementById('videoElement');
    const ph = document.querySelector('.scanner-placeholder');
    const sb = document.getElementById('startScanBtn');
    const stb = document.getElementById('stopScanBtn');
    const stat = document.getElementById('scannerStatus');
    v.style.display = 'none';
    ph.style.display = 'flex';
    sb.style.display = 'inline-flex';
    stb.style.display = 'none';
    stat.innerHTML = '<p>Click "Start Camera" to begin scanning</p>';
};

function setupForms() {
    document.getElementById('profileForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(); fd.append('action', 'update_profile');
        fd.append('full_name', document.getElementById('settingsFullName').value);
        fd.append('department', document.getElementById('settingsDepartment').value);
        try {
            const res = await fetch('php/settings.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) { showToast('Profile updated successfully!', 'success'); loadStudentProfile(); }
            else showToast(result.message, 'error');
        } catch (e) { showToast('Error updating profile', 'error'); }
    });

    document.getElementById('passwordForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const np = document.getElementById('newPassword').value;
        const cp = document.getElementById('confirmPassword').value;
        if (np !== cp) { showToast('Passwords do not match', 'error'); return; }
        const fd = new FormData(); fd.append('action', 'change_password');
        fd.append('current_password', document.getElementById('currentPassword').value);
        fd.append('new_password', np); fd.append('confirm_password', cp);
        try {
            const res = await fetch('php/settings.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) { showToast('Password changed successfully!', 'success'); this.reset(); }
            else showToast(result.message, 'error');
        } catch (e) { showToast('Error changing password', 'error'); }
    });
}

window.toggleSidebar = function() { document.querySelector('.sidebar').classList.toggle('active'); };

function showToast(message, type) {
    const tc = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i><p>${message}</p>`;
    tc.appendChild(t);
    setTimeout(() => t.remove(), 4000);
}
