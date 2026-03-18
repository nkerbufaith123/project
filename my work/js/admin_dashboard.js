let attendanceChart = null;
let currentSection = 'dashboard';

document.addEventListener('DOMContentLoaded', function() {
    setCurrentDate();
    loadDashboardStats();
    loadActivityLogs();
    loadDeleteNotices();
    loadTeachersForSelect();
    setupNavigation();
    setupForms();
    setInterval(refreshDashboard, 30000);
});

function setCurrentDate() {
    const d = new Date();
    document.getElementById('currentDate').textContent = d.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
}

window.toggleSidebar = function() { document.querySelector('.sidebar').classList.toggle('active'); };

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
    const sects = ['dashboard', 'students', 'teachers', 'courses', 'attendance', 'departments', 'settings'];
    sects.forEach(s => document.getElementById(s + 'Section').style.display = 'none');
    document.getElementById(section + 'Section').style.display = 'block';
    const titles = { dashboard: 'Dashboard', students: 'Students', teachers: 'Teachers', courses: 'Courses', attendance: 'Attendance', departments: 'Departments', settings: 'Settings' };
    document.getElementById('pageTitle').textContent = titles[section];
    if (section === 'students') loadStudents();
    if (section === 'teachers') loadTeachers();
    if (section === 'courses') loadCourses();
    if (section === 'attendance') loadAttendanceOverview();
    currentSection = section;
}

async function loadDashboardStats() {
    try {
        const fd = new FormData(); fd.append('action', 'get_stats');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const d = result.data;
            document.getElementById('totalStudents').textContent = d.total_students;
            document.getElementById('totalTeachers').textContent = d.total_teachers;
            document.getElementById('totalCourses').textContent = d.total_courses;
            document.getElementById('todayPresent').textContent = d.today_present;
            document.getElementById('todayAbsent').textContent = d.today_absent;
            document.getElementById('todayAttendance').textContent = d.today_attendance_percentage + '%';
            document.getElementById('studentsTrend').textContent = '+' + (d.students_added || 0);
            document.getElementById('teachersTrend').textContent = '+' + (d.teachers_added || 0);
            document.getElementById('studentsAdded').textContent = d.students_added || 0;
            document.getElementById('studentsRemoved').textContent = d.students_removed || 0;
            document.getElementById('studentsCurrent').textContent = d.total_students;
            document.getElementById('teachersAdded').textContent = d.teachers_added || 0;
            document.getElementById('teachersRemoved').textContent = d.teachers_removed || 0;
            document.getElementById('teachersCurrent').textContent = d.total_teachers;
            document.getElementById('coursesOffered').textContent = d.total_courses;
            document.getElementById('coursesActive').textContent = d.total_courses;
            const dc = (d.students_removed || 0) + (d.teachers_removed || 0);
            document.getElementById('notificationCount').textContent = dc;
            document.getElementById('notificationCount').style.display = dc > 0 ? 'flex' : 'none';
            renderAttendanceChart(d.weekly_attendance);
        }
    } catch (e) { console.error('Error loading stats:', e); }
}

function renderAttendanceChart(weeklyData) {
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    let pd = [0, 0, 0, 0, 0, 0, 0], td = [0, 0, 0, 0, 0, 0, 0];
    if (weeklyData && weeklyData.length > 0) weeklyData.forEach(item => { const di = days.indexOf(item.day); if (di !== -1) { pd[di] = item.present || 0; td[di] = item.total || 0; } });
    if (attendanceChart) attendanceChart.destroy();
    attendanceChart = new Chart(ctx, { type: 'bar', data: { labels: days, datasets: [{ label: 'Present', data: pd, backgroundColor: 'rgba(76, 175, 80, 0.8)', borderRadius: 6 }, { label: 'Total', data: td, backgroundColor: 'rgba(30, 136, 229, 0.3)', borderRadius: 6 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', labels: { usePointStyle: true, padding: 20 } } }, scales: { y: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' } }, x: { grid: { display: false } } } } });
}

async function loadActivityLogs() {
    try {
        const fd = new FormData(); fd.append('action', 'get_activity');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const al = document.getElementById('activityList');
            if (result.data.length === 0) { al.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle"></i><p>No recent activity</p></div>'; return; }
            let html = '';
            result.data.slice(0, 5).forEach(log => { html += `<div class="activity-item"><div class="activity-icon"><i class="${getActivityIcon(log.action)}"></i></div><div class="activity-details"><p>${log.description}</p><span>${log.user_name || 'System'}</span></div><span class="activity-time">${getRelativeTime(log.created_at)}</span></div>`; });
            al.innerHTML = html;
        }
    } catch (e) { console.error('Error loading activity:', e); }
}

async function loadDeleteNotices() {
    try {
        const fd = new FormData(); fd.append('action', 'get_deletions');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const nc = document.getElementById('deleteNotices');
            if (result.data.length === 0) { nc.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle"></i><p>No recent deletions</p></div>'; return; }
            let html = '';
            result.data.forEach(log => { html += `<div class="delete-notice"><div class="notice-icon"><i class="fas fa-trash-alt"></i></div><div><p><strong>${log.user_name}</strong> was removed from the system</p><span>${getRelativeTime(log.created_at)}</span></div></div>`; });
            nc.innerHTML = html;
        }
    } catch (e) { console.error('Error loading deletions:', e); }
}

async function loadStudents() {
    try {
        const fd = new FormData(); fd.append('action', 'get_students');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const tbody = document.getElementById('studentsTableBody');
            if (result.data.length === 0) { tbody.innerHTML = '<tr><td colspan="6" class="loading">No students found</td></tr>'; return; }
            let html = '';
            result.data.forEach(s => { html += `<tr><td>${s.id}</td><td>${s.full_name}</td><td>${s.email}</td><td>${s.matricle_number || '-'}</td><td>${s.department}</td><td class="actions"><button class="btn-icon edit" onclick="editStudent(${s.id})" title="Edit"><i class="fas fa-edit"></i></button><button class="btn-icon delete" onclick="deleteUser(${s.id}, 'student')" title="Delete"><i class="fas fa-trash-alt"></i></button></td></tr>`; });
            tbody.innerHTML = html;
        }
    } catch (e) { console.error('Error loading students:', e); }
}

async function loadTeachers() {
    try {
        const fd = new FormData(); fd.append('action', 'get_teachers');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const tbody = document.getElementById('teachersTableBody');
            if (result.data.length === 0) { tbody.innerHTML = '<tr><td colspan="6" class="loading">No teachers found</td></tr>'; return; }
            let html = '';
            result.data.forEach(t => { html += `<tr><td>${t.id}</td><td>${t.full_name}</td><td>${t.email}</td><td>${t.employee_id || '-'}</td><td>${t.department}</td><td class="actions"><button class="btn-icon edit" onclick="editTeacher(${t.id})" title="Edit"><i class="fas fa-edit"></i></button><button class="btn-icon delete" onclick="deleteUser(${t.id}, 'teacher')" title="Delete"><i class="fas fa-trash-alt"></i></button></td></tr>`; });
            tbody.innerHTML = html;
        }
    } catch (e) { console.error('Error loading teachers:', e); }
}

async function loadCourses() {
    try {
        const fd = new FormData(); fd.append('action', 'get_courses');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const tbody = document.getElementById('coursesTableBody');
            if (result.data.length === 0) { tbody.innerHTML = '<tr><td colspan="5" class="loading">No courses found</td></tr>'; return; }
            let html = '';
            result.data.forEach(c => { html += `<tr><td>${c.course_code}</td><td>${c.course_name}</td><td>${c.department_name}</td><td>${c.teacher_name || 'Not Assigned'}</td><td class="actions"><button class="btn-icon edit" onclick="editCourse(${c.id})" title="Edit"><i class="fas fa-edit"></i></button><button class="btn-icon delete" onclick="deleteCourse(${c.id})" title="Delete"><i class="fas fa-trash-alt"></i></button></td></tr>`; });
            tbody.innerHTML = html;
        }
    } catch (e) { console.error('Error loading courses:', e); }
}

async function loadAttendanceOverview() { loadDashboardStats(); }

async function loadTeachersForSelect() {
    try {
        const fd = new FormData(); fd.append('action', 'get_teachers');
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) {
            const sel = document.getElementById('courseTeacher');
            let html = '<option value="">Select Teacher</option>';
            result.data.forEach(t => { html += `<option value="${t.id}">${t.full_name}</option>`; });
            sel.innerHTML = html;
        }
    } catch (e) { console.error('Error loading teachers:', e); }
}

function setupForms() {
    document.getElementById('addStudentForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(); fd.append('action', 'add_student');
        fd.append('full_name', document.getElementById('studentName').value);
        fd.append('email', document.getElementById('studentEmail').value);
        fd.append('matricle_number', document.getElementById('studentMatricle').value);
        fd.append('department', document.getElementById('studentDepartment').value);
        try {
            const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) { showToast('Student added successfully!', 'success'); closeModal('addStudent'); this.reset(); loadDashboardStats(); loadActivityLogs(); }
            else showToast(result.message, 'error');
        } catch (e) { showToast('Error adding student', 'error'); }
    });

    document.getElementById('addTeacherForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(); fd.append('action', 'add_teacher');
        fd.append('full_name', document.getElementById('teacherName').value);
        fd.append('email', document.getElementById('teacherEmail').value);
        fd.append('employee_id', document.getElementById('teacherEmployeeId').value);
        fd.append('department', document.getElementById('teacherDepartment').value);
        try {
            const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) { showToast('Teacher added successfully!', 'success'); closeModal('addTeacher'); this.reset(); loadDashboardStats(); loadActivityLogs(); loadTeachersForSelect(); }
            else showToast(result.message, 'error');
        } catch (e) { showToast('Error adding teacher', 'error'); }
    });

    document.getElementById('addCourseForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(); fd.append('action', 'add_course');
        fd.append('course_name', document.getElementById('courseName').value);
        fd.append('course_code', document.getElementById('courseCode').value);
        fd.append('department_id', document.getElementById('courseDepartment').value);
        fd.append('teacher_id', document.getElementById('courseTeacher').value);
        try {
            const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) { showToast('Course added successfully!', 'success'); closeModal('addCourse'); this.reset(); loadDashboardStats(); loadActivityLogs(); }
            else showToast(result.message, 'error');
        } catch (e) { showToast('Error adding course', 'error'); }
    });

    document.getElementById('profileForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(); fd.append('action', 'update_profile');
        fd.append('full_name', document.getElementById('settingsFullName').value);
        fd.append('department', document.getElementById('settingsDepartment').value);
        try {
            const res = await fetch('php/settings.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.success) showToast('Profile updated successfully!', 'success');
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

window.openModal = function(mt) { document.getElementById(mt + 'Modal').style.display = 'flex'; };
window.closeModal = function(mt) { document.getElementById(mt + 'Modal').style.display = 'none'; };
window.onclick = function(e) { if (e.target.classList.contains('modal')) e.target.style.display = 'none'; };

window.deleteUser = async function(userId, userType) {
    if (!confirm('Are you sure you want to delete this ' + userType + '? This action cannot be undone.')) return;
    try {
        const fd = new FormData(); fd.append('action', 'delete_user'); fd.append('user_id', userId); fd.append('user_type', userType);
        const res = await fetch('php/admin_functions.php', { method: 'POST', body: fd });
        const result = await res.json();
        if (result.success) { showToast(result.message, 'success'); loadDashboardStats(); loadActivityLogs(); loadDeleteNotices(); if (currentSection === 'students') loadStudents(); if (currentSection === 'teachers') loadTeachers(); }
        else showToast(result.message, 'error');
    } catch (e) { showToast('Error deleting user', 'error'); }
};

window.editStudent = function(id) { showToast('Edit functionality coming soon', 'success'); };
window.editTeacher = function(id) { showToast('Edit functionality coming soon', 'success'); };
window.editCourse = function(id) { showToast('Edit functionality coming soon', 'success'); };
window.deleteCourse = async function(courseId) { showToast('Course deletion coming soon', 'success'); };

function showToast(message, type) {
    const tc = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i><p>${message}</p>`;
    tc.appendChild(t);
    setTimeout(() => t.remove(), 4000);
}

function refreshDashboard() { loadDashboardStats(); loadActivityLogs(); loadDeleteNotices(); }

function getActivityIcon(action) {
    const icons = { login: 'fas fa-sign-in-alt', logout: 'fas fa-sign-out-alt', add: 'fas fa-plus-circle', delete: 'fas fa-trash-alt', register: 'fas fa-user-plus', generate_qr: 'fas fa-qrcode', mark_present: 'fas fa-check', enroll: 'fas fa-user-graduate' };
    return icons[action] || 'fas fa-circle';
}

function getRelativeTime(dateString) {
    const d = new Date(dateString), n = new Date(), diff = n - d;
    const m = Math.floor(diff / 60000), h = Math.floor(diff / 3600000), da = Math.floor(diff / 86400000);
    if (m < 1) return 'Just now';
    if (m < 60) return m + 'm ago';
    if (h < 24) return h + 'h ago';
    if (da < 7) return da + 'd ago';
    return d.toLocaleDateString();
}
