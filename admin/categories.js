// =====================================================
// Load categories from DB and render table
// =====================================================
function loadCategories() {
    fetch('../php/get_categories.php')
        .then(r => r.json())
        .then(cats => {
            const tbody = document.getElementById('categoryList');
            if (cats.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;color:#999;padding:18px">No categories found.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            cats.forEach((cat, i) => {
                tbody.innerHTML += `
                <tr id="row-${cat.id}">
                    <td>${i + 1}</td>
                    <td>${cat.name}</td>
                    <td>
                        <button onclick="editCategory(${cat.id}, '${cat.name.replace(/'/g, "\\'")}')">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                        <button class="delete" onclick="deleteCategory(${cat.id})">
                            <i class="fa-solid fa-trash"></i> Delete
                        </button>
                    </td>
                </tr>`;
            });
        })
        .catch(() => {
            document.getElementById('categoryList').innerHTML =
                '<tr><td colspan="3" style="text-align:center;color:red">Failed to load categories.</td></tr>';
        });
}

// =====================================================
// Edit — fill form with selected category
// =====================================================
function editCategory(id, name) {
    document.getElementById('editId').value      = id;
    document.getElementById('catName').value     = name;
    document.getElementById('formTitle').textContent = 'Edit Category';
    document.getElementById('submitBtn').innerHTML   = '<i class="fa-solid fa-floppy-disk"></i> Update Category';
    document.getElementById('submitBtn').style.background = '#16a34a';
    document.getElementById('cancelEditBtn').style.display = '';
    document.getElementById('catName').focus();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// =====================================================
// Cancel edit — reset form back to Add mode
// =====================================================
function cancelEdit() {
    document.getElementById('editId').value      = '';
    document.getElementById('catName').value     = '';
    document.getElementById('formTitle').textContent = 'Add New Category';
    document.getElementById('submitBtn').innerHTML   = '<i class="fa-solid fa-plus"></i> Add Category';
    document.getElementById('submitBtn').style.background = '#2563eb';
    document.getElementById('cancelEditBtn').style.display = 'none';
    document.getElementById('catMsg').textContent = '';
}

// =====================================================
// Submit — handles both Add and Update
// =====================================================
document.getElementById('categoryForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const id   = document.getElementById('editId').value;
    const name = document.getElementById('catName').value.trim();

    if (!name) {
        showMsg('Category name is required.', false);
        return;
    }

    const formData = new FormData();
    formData.append('name', name);

    const url = id
        ? (formData.append('id', id), '../php/update_category.php')
        : '../php/add_category.php';

    try {
        const res  = await fetch(url, { method: 'POST', body: formData });
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch { showMsg('Server error: ' + text, false); return; }

        showMsg(data.message, data.success);

        if (data.success) {
            cancelEdit();
            loadCategories();
        }
    } catch (err) {
        showMsg('Network error: ' + err.message, false);
    }
});

// =====================================================
// Delete category
// =====================================================
function deleteCategory(id) {
    if (!confirm('Delete this category?')) return;

    const formData = new FormData();
    formData.append('id', id);

    fetch('../php/delete_category.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            showMsg(data.message, data.success);
            if (data.success) loadCategories();
        })
        .catch(() => showMsg('Network error.', false));
}

// =====================================================
// Helper
// =====================================================
function showMsg(msg, success) {
    const el = document.getElementById('catMsg');
    el.textContent = msg;
    el.style.color = success ? '#16a34a' : '#dc2626';
}

// =====================================================
// Init
// =====================================================
loadCategories();
