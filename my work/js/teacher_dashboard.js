let currentQRData = null;
let qrTimer = null;
let currentSection = 'dashboard';

document.addEventListener('DOMContentLoaded', function() {
    setCurrentDate();
    loadTeacherProfile();
    loadTeacherStats();
    loadTeacherCourses();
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
    const sects = ['dashboard', 'courses', 'qr', 'attendance', 'settings'];
    sects.forEach(s => document.getElementById(s + 'Section').style.display = 'none');
    document.getElementById(section + 'Section').style.display = 'block';
    const titles = { dashboard: 'Dashboard', courses: 'My Courses', qr: 'Generate QR', attendance: 'Attendance', settings: 'Settings' };
    document.getElementById('pageTitle').textContent = titles[section];
    if (section === 'courses') loadTeacherCourses();
    if (section === 'qr') loadCoursesForQR();
    if (section === 'attendance') loadCoursesForAttendance();
    currentSection = section;
}

async function loadTeacherProfile() {
    try {
        const fd = new FormData(); fd.append('action', 'get_profile');
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const d = result.data;
            document.getElementById('teacherName').textContent = d.full_name;
            document.getElementById('welcomeName').textContent = d.full_name;
            document.getElementById('teacherDept').textContent = d.department;
            document.getElementById('settingsFullName').value = d.full_name;
            document.getElementById('settingsEmail').value = d.email;
            document.getElementById('settingsDepartment').value = d.department;
        }
    } catch (e) { console.error('Error loading profile:', e); }
}

async function loadTeacherStats() {
    try {
        const fd = new FormData(); fd.append('action', 'get_stats');
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const d = result.data;
            document.getElementById('totalCourses').textContent = d.total_courses;
            document.getElementById('totalStudents').textContent = d.total_students_school || d.total_students;
            document.getElementById('todayPresent').textContent = d.today_present;
            document.getElementById('todayAbsent').textContent = d.today_absent || (d.today_total - d.today_present);
        }
    } catch (e) { console.error('Error loading stats:', e); }
}

async function loadTeacherCourses() {
    try {
        const fd = new FormData(); fd.append('action', 'get_courses');
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const cg = document.getElementById('coursesGrid');
            const acg = document.getElementById('allCoursesGrid');
            if (result.data.length === 0) { const eh = '<div class="loading-card"><i class="fas fa-book"></i><p>No courses assigned yet</p></div>'; cg.innerHTML = eh; acg.innerHTML = eh; return; }
            let html = '';
            result.data.forEach(c => { html += `<div class="course-card"><div class="course-header"><span class="course-code">${c.course_code}</span></div><h4>${c.course_name}</h4><div class="course-stats"><div class="course-stat"><i class="fas fa-user-graduate"></i><span>${c.total_students || 0} Students</span></div><div class="course-stat"><i class="fas fa-check"></i><span>${c.today_present || 0} Present</span></div></div><div class="course-actions"><button class="btn-primary" onclick="generateQRForCourse(${c.id}, '${c.course_name}')"><i class="fas fa-qrcode"></i>QR Code</button></div></div>`; });
            cg.innerHTML = html; acg.innerHTML = html;
        }
    } catch (e) { console.error('Error loading courses:', e); }
}

async function loadCoursesForQR() {
    try {
        const fd = new FormData(); fd.append('action', 'get_courses');
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const sel = document.getElementById('qrCourseSelect');
            let html = '<option value="">Select a course</option>';
            result.data.forEach(c => { html += `<option value="${c.id}">${c.course_code} - ${c.course_name}</option>`; });
            sel.innerHTML = html;
        }
    } catch (e) { console.error('Error loading courses:', e); }
}

async function loadCoursesForAttendance() {
    try {
        const fd = new FormData(); fd.append('action', 'get_courses');
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const sel = document.getElementById('attendanceCourseSelect');
            let html = '<option value="">Select Course</option>';
            result.data.forEach(c => { html += `<option value="${c.id}">${c.course_code} - ${c.course_name}</option>`; });
            sel.innerHTML = html;
        }
    } catch (e) { console.error('Error loading courses:', e); }
}

async function generateQRCode() {
    const cid = document.getElementById('qrCourseSelect').value;
    if (!cid) { showToast('Please select a course', 'error'); return; }
    try {
        const fd = new FormData(); fd.append('action', 'generate_qr'); fd.append('course_id', cid);
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            currentQRData = result.qr_data;
            document.getElementById('qrPlaceholder').style.display = 'none';
            document.getElementById('qrDisplay').style.display = 'block';
            const cs = document.getElementById('qrCourseSelect');
            document.getElementById('qrCourseName').textContent = cs.options[cs.selectedIndex].text;
            document.getElementById('qrCodeContainer').innerHTML = '';
            new QRCode(document.getElementById('qrCodeContainer'), { text: result.qr_data, width: 200, height: 200, colorDark: '#0D47A1', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H });
            startQRTimer(result.remaining_minutes);
            showToast('QR Code generated successfully!', 'success');
        } else showToast(result.message, 'error');
    } catch (e) { console.error('Error generating QR:', e); showToast('Error generating QR code', 'error'); }
}

async function generateQRForCourse(courseId, courseName) {
    try {
        const fd = new FormData(); fd.append('action', 'generate_qr'); fd.append('course_id', courseId);
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            currentQRData = result.qr_data;
            showSection('qr');
            document.querySelector('[data-section="qr"]').classList.add('active');
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            document.querySelector('[data-section="qr"]').classList.add('active');
            document.getElementById('qrPlaceholder').style.display = 'none';
            document.getElementById('qrDisplay').style.display = 'block';
            document.getElementById('qrCourseName').textContent = courseName;
            document.getElementById('qrCourseSelect').value = courseId;
            document.getElementById('qrCodeContainer').innerHTML = '';
            new QRCode(document.getElementById('qrCodeContainer'), { text: result.qr_data, width: 200, height: 200, colorDark: '#0D47A1', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H });
            startQRTimer(result.remaining_minutes);
            showToast('QR Code generated successfully!', 'success');
        } else showToast(result.message, 'error');
    } catch (e) { console.error('Error generating QR:', e); showToast('Error generating QR code', 'error'); }
}

function refreshQRCode() { const cid = document.getElementById('qrCourseSelect').value; if (cid) generateQRCode(); }

function startQRTimer(minutes) {
    if (qrTimer) clearInterval(qrTimer);
    let tr = (minutes || 10) * 60;
    const td = document.getElementById('qrTimer');
    qrTimer = setInterval(() => {
        tr--;
        const m = Math.floor(tr / 60), s = (tr % 60).toString().padStart(2, '0');
        td.textContent = `${m}:${s}`;
        if (tr < 60) { td.parentElement.style.background = 'rgba(244, 67, 54, 0.2)'; td.parentElement.style.color = '#F44336'; }
        if (tr <= 0) { clearInterval(qrTimer); showToast('QR Code has expired. Please generate a new one.', 'error'); document.getElementById('qrDisplay').style.display = 'none'; document.getElementById('qrPlaceholder').style.display = 'block'; }
    }, 1000);
}

async function loadCourseAttendance() {
    const cid = document.getElementById('attendanceCourseSelect').value;
    const tbody = document.getElementById('attendanceTableBody');
    if (!cid) { tbody.innerHTML = '<tr><td colspan="4" class="loading">Select a course to view attendance</td></tr>'; return; }
    try {
        const fd = new FormData(); fd.append('action', 'get_students'); fd.append('course_id', cid);
        const res = await fetch('php/teacher_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            if (result.data.length === 0) { tbody.innerHTML = '<tr><td colspan="4" class="loading">No students found for this course</td></tr>'; return; }
            let html = '';
            result.data.forEach(s => { const sc = s.status === 'present' ? 'present' : 'absent'; const t = s.marked_at ? new Date(s.marked_at).toLocaleTimeString() : '-'; html += `<tr><td>${s.full_name}</td><td>${s.matricle_number || '-'}</td><td><span class="status-badge ${sc}">${s.status || 'absent'}</span></td><td>${t}</td></tr>`; });
            tbody.innerHTML = html;
        }
    } catch (e) { console.error('Error loading attendance:', e); }
}

function setupForms() {
    document.getElementById('profileForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(); fd.append('action', 'update_profile');
        fd.append('full_name', document.getElementById('settingsFullName').value);
        fd.append('department', document.getElementById('settingsDepartment').value);
        try {
            const res = await fetch('php/settings.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) { showToast('Profile updated successfully!', 'success'); loadTeacherProfile(); }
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
