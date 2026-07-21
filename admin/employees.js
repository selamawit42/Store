let employees = [];

// ── Load employees from DB ──────────────────────────────
function loadEmployeesFromDB() {
    fetch('../php/get_employees.php')
        .then(res => res.json())
        .then(data => {
            // Check for PHP-level error
            if (data.error) {
                showError('Server error: ' + data.error);
                return;
            }
            employees = data;
            showEmployees();
        })
        .catch(err => {
            showError('Failed to load employees. Check your database connection.');
            console.error(err);
        });
}

// ── Render table ────────────────────────────────────────
function showEmployees() {
    const tbody = document.getElementById('employeeList');

    if (!employees.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#999;padding:20px">No employees found.</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    employees.forEach((emp, index) => {

        // Profile avatar
        const avatarHTML = emp.photo
            ? `<img src="../${emp.photo}" class="emp-avatar" alt="${emp.username}" onerror="this.outerHTML='<div class=\\'emp-avatar-placeholder\\'><i class=\\'fa-solid fa-user\\'></i></div>'">`
            : `<div class="emp-avatar-placeholder"><i class="fa-solid fa-user"></i></div>`;

        // Phone
        const phone = emp.phone
            ? emp.phone
            : '<span class="no-data">—</span>';

        // Registered date
        let regDate = '<span class="no-data">—</span>';
        if (emp.created_at) {
            const d = new Date(emp.created_at);
            regDate = `<span class="reg-date">${d.toLocaleDateString('en-GB', { day:'2-digit', month:'short', year:'numeric' })}</span>`;
        }

        tbody.innerHTML += `
        <tr>
            <td>${index + 1}</td>
            <td>${avatarHTML}</td>
            <td><strong>${emp.username}</strong></td>
            <td>${phone}</td>
            <td>${regDate}</td>
            <td>
                <button onclick="editEmployee(${index})"><i class="fa-solid fa-pen"></i> Edit</button>
                <button class="delete" onclick="deleteEmployee(${index})"><i class="fa-solid fa-trash"></i> Delete</button>
            </td>
        </tr>`;
    });
}

// ── Add Employee ────────────────────────────────────────
document.getElementById('employeeForm').addEventListener('submit', function (e) {
    e.preventDefault();
    showError('');

    const username = document.getElementById('empUsername').value.trim();
    const password = document.getElementById('empPassword').value.trim();

    if (!username || !password) {
        showError('Username and password are required.');
        return;
    }

    const formData = new FormData();
    formData.append('username', username);
    formData.append('password', password);

    fetch('../php/add_employee.php', { method: 'POST', body: formData })
        .then(res => res.text())
        .then(res => {
            if (res.toLowerCase().includes('error') || res.toLowerCase().includes('fail')) {
                showError(res);
            } else {
                this.reset();
                loadEmployeesFromDB();
            }
        })
        .catch(err => showError('Network error: ' + err.message));
});

// ── Delete Employee ─────────────────────────────────────
function deleteEmployee(index) {
    if (!confirm(`Delete employee "${employees[index].username}"? This cannot be undone.`)) return;

    fetch('../php/delete_employee.php?id=' + employees[index].id)
        .then(res => res.text())
        .then(() => loadEmployeesFromDB())
        .catch(err => showError('Delete failed: ' + err.message));
}

// ── Edit Employee ───────────────────────────────────────
function editEmployee(index) {
    const emp = employees[index];
    const newUsername = prompt('New username:', emp.username);
    if (newUsername === null || !newUsername.trim()) return;

    const newPassword = prompt('New password (leave blank to keep current):', '');
    if (newPassword === null) return;

    const formData = new FormData();
    formData.append('id',       emp.id);
    formData.append('username', newUsername.trim());
    if (newPassword.trim()) formData.append('password', newPassword.trim());

    fetch('../php/update_employee.php', { method: 'POST', body: formData })
        .then(res => res.text())
        .then(() => loadEmployeesFromDB())
        .catch(err => showError('Update failed: ' + err.message));
}

// ── Helper ──────────────────────────────────────────────
function showError(msg) {
    const el = document.getElementById('empError');
    if (el) el.textContent = msg;
}

// ── Init ────────────────────────────────────────────────
loadEmployeesFromDB();

// ── Load Admin Profile ──────────────────────────────────
fetch('../php/get_profile.php')
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const adminNameEl = document.getElementById('adminName');
            const adminAvatarEl = document.getElementById('adminAvatar');
            if (adminNameEl) adminNameEl.textContent = data.username;
            if (adminAvatarEl && data.photo) adminAvatarEl.src = '../' + data.photo + '?t=' + Date.now();
        }
    })
    .catch(() => {});