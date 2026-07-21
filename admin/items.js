// ===================================================
// Global state
// ===================================================
let allItems       = [];
let activeCategory = 'all';


// ===================================================
// Load categories into the form select dropdown
// ===================================================
function loadCategories() {
    fetch('../php/get_categories.php')
        .then(r => r.json())
        .then(cats => {
            const select = document.getElementById('category');
            select.innerHTML = '<option value="">-- Select Category --</option>';
            cats.forEach(cat => {
                const opt = document.createElement('option');
                opt.value       = cat.name;
                opt.textContent = cat.name;
                select.appendChild(opt);
            });
        })
        .catch(() => console.warn('Could not load categories.'));
}


// ===================================================
// Load items from DB, build filter buttons, render table
// ===================================================
function loadItems() {
    fetch('../php/get_items.php')
        .then(r => r.json())
        .then(items => {
            allItems = items;
            buildFilterButtons(items);
            renderTable(items);
        })
        .catch(() => {
            document.getElementById('itemList').innerHTML =
                '<tr><td colspan="8" style="text-align:center;color:red;padding:20px">Failed to load items.</td></tr>';
        });
}


// ===================================================
// Build category filter buttons
// ===================================================
function buildFilterButtons(items) {
    const container = document.getElementById('catFilters');

    const cats = ['all', ...new Set(
        items.map(i => i.category || 'Uncategorized').sort()
    )];

    container.innerHTML = '';

    cats.forEach(cat => {
        const count = cat === 'all'
            ? items.length
            : items.filter(i => (i.category || 'Uncategorized') === cat).length;

        const btn       = document.createElement('button');
        btn.className   = 'cat-btn' + (cat === activeCategory ? ' active' : '');
        btn.textContent = cat === 'all' ? `All (${count})` : `${cat} (${count})`;
        btn.onclick     = () => filterByCategory(cat, btn);
        container.appendChild(btn);
    });
}


// ===================================================
// Filter by category button click
// ===================================================
function filterByCategory(cat, btn) {
    activeCategory = cat;
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const filtered = cat === 'all'
        ? allItems
        : allItems.filter(i => (i.category || 'Uncategorized') === cat);

    renderTable(filtered);
}


// ===================================================
// Render items table
// ===================================================
function renderTable(items) {
    const tbody   = document.getElementById('itemList');
    const countEl = document.getElementById('itemsCount');

    countEl.textContent = `Showing ${items.length} item${items.length !== 1 ? 's' : ''}`;

    if (items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#999;padding:20px">No items in this category.</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    items.forEach((item, index) => {
        const buyP  = item.buying_price  != null && item.buying_price  !== '' ? Number(item.buying_price).toLocaleString()  : '-';
        const sellP = item.selling_price != null && item.selling_price !== '' ? Number(item.selling_price).toLocaleString() : '-';

        // total_price: stored value or auto-calc from qty × sell
        const calcT  = Number(item.quantity) * Number(item.selling_price);
        const totalP = Number(item.total_price) > 0
            ? Number(item.total_price).toLocaleString()
            : (calcT > 0 ? calcT.toLocaleString() : '-');

        // remaining = quantity - total_sold (stored in DB, updated on each sale)
        const rem = Number(item.quantity);  // quantity IS the remaining stock after sales
        const remDisplay = `<span style="color:${rem < 3 ? '#dc2626' : '#16a34a'};font-weight:600">${rem}</span>`;

        tbody.innerHTML += `
        <tr>
            <td>${index + 1}</td>
            <td>${item.name}</td>
            <td>${item.category || '-'}</td>
            <td>${item.quantity}</td>
            <td>${buyP}</td>
            <td>${sellP}</td>
            <td>${totalP}</td>
            <td>${remDisplay}</td>
            <td>
                <button onclick="editItem(${item.id})">
                    <i class="fa-solid fa-pen"></i> Edit
                </button>
                <button class="delete" onclick="deleteItem(${item.id})">
                    <i class="fa-solid fa-trash"></i> Delete
                </button>
            </td>
        </tr>`;
    });
}


// ===================================================
// Auto-calculate total_price = quantity × sell_price
// ===================================================
function calcTotal() {
    const qty   = parseFloat(document.getElementById('quantity').value)   || 0;
    const price = parseFloat(document.getElementById('sell_price').value) || 0;
    document.getElementById('total_price').value = (qty > 0 && price > 0)
        ? (qty * price).toFixed(2)
        : '';
}


// ===================================================
// Save item (Add or Update)
// ===================================================
document.getElementById('itemForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const id         = document.getElementById('itemId').value;
    const name       = document.getElementById('name').value.trim();
    const category   = document.getElementById('category').value;
    const quantity   = document.getElementById('quantity').value   || 0;
    const buy_price  = document.getElementById('buy_price').value  || 0;
    const sell_price = document.getElementById('sell_price').value || 0;
    const total_price = document.getElementById('total_price').value || 0;

    if (!name) { showMsg('Item name is required.', false); return; }

    const formData = new FormData();
    if (id) formData.append('id', id);
    formData.append('name',        name);
    formData.append('category',    category);
    formData.append('quantity',    quantity);
    formData.append('buy_price',   buy_price);
    formData.append('sell_price',  sell_price);
    formData.append('total_price', total_price);
    // remaining is auto-managed by sell_item.php — never sent from this form

    const url = id ? '../php/update_item.php' : '../php/add_item.php';

    try {
        const res  = await fetch(url, { method: 'POST', body: formData });
        const text = await res.text();
        let data;
        try   { data = JSON.parse(text); }
        catch { showMsg('Server error: ' + text, false); return; }

        showMsg(data.message, data.success);

        if (data.success) {
            resetForm();
            activeCategory = 'all';
            loadItems();
        }
    } catch (err) {
        showMsg('Network error: ' + err.message, false);
    }
});


// ===================================================
// Edit item — fill form (no supplier/description/remaining)
// ===================================================
function editItem(id) {
    const item = allItems.find(i => i.id == id);
    if (!item) return;

    document.getElementById('itemId').value       = item.id;
    document.getElementById('name').value         = item.name;
    document.getElementById('quantity').value     = item.quantity;
    document.getElementById('buy_price').value    = item.buying_price  || '';
    document.getElementById('sell_price').value   = item.selling_price || '';
    document.getElementById('total_price').value  = item.total_price   || '';

    // set category select
    const catSelect = document.getElementById('category');
    catSelect.value = item.category || '';
    if (item.category && catSelect.value !== item.category) {
        const opt       = document.createElement('option');
        opt.value       = item.category;
        opt.textContent = item.category;
        catSelect.appendChild(opt);
        catSelect.value = item.category;
    }

    document.getElementById('formTitle').textContent = 'Edit Item';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}


// ===================================================
// Delete item
// ===================================================
function deleteItem(id) {
    if (!confirm('Delete this item?')) return;

    const formData = new FormData();
    formData.append('id', id);

    fetch('../php/delete_item.php', { method: 'POST', body: formData })
        .then(r => r.text())
        .then(text => {
            let data;
            try   { data = JSON.parse(text); }
            catch { data = { success: false, message: text }; }
            alert(data.message);
            activeCategory = 'all';
            loadItems();
        });
}


// ===================================================
// Helpers
// ===================================================
function resetForm() {
    document.getElementById('itemForm').reset();
    document.getElementById('itemId').value         = '';
    document.getElementById('formMsg').textContent  = '';
    document.getElementById('total_price').value    = '';
    document.getElementById('formTitle').textContent = 'Add New Item';
}

function showMsg(msg, success) {
    const el        = document.getElementById('formMsg');
    el.textContent  = msg;
    el.className    = success ? 'success-msg' : 'error-msg';
}


// ===================================================
// Init
// ===================================================
loadCategories();
loadItems();
