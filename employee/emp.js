// =====================================================
// Global state
// =====================================================
let allItems = [];

// =====================================================
// Date helper — show today's date everywhere
// =====================================================
function todayStr() {
    return new Date().toLocaleDateString('en-GB', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
    });
}

function setDates() {
    const d = todayStr();
    const els = ['dash-date', 'sellDate2', 'hist-date'];
    els.forEach(id => { const e = document.getElementById(id); if (e) e.textContent = d; });
    const sd = document.getElementById('sellDate');
    if (sd) sd.value = new Date().toLocaleDateString('en-GB');
}

// =====================================================
// Sidebar navigation
// =====================================================
function showSection(name, el) {
    document.querySelectorAll('.page-section').forEach(s => s.classList.add('hidden'));
    document.querySelectorAll('.sidebar ul li').forEach(li => li.classList.remove('active'));

    const target = document.getElementById('section-' + name);
    if (target) target.classList.remove('hidden');
    if (el) el.classList.add('active');

    const titles = {
        dashboard: '<i class="fa-solid fa-house"></i> Dashboard',
        sell:      '<i class="fa-solid fa-cart-shopping"></i> Sell Product',
        history:   '<i class="fa-solid fa-clock-rotate-left"></i> Sales History'
    };
    document.getElementById('pageTitle').innerHTML = titles[name] || name;

    if (name === 'history') loadSalesHistory();
    if (name === 'sell')    loadSellSection();
}

// =====================================================
// Load dashboard stats
// =====================================================
function loadStats() {
    fetch('../php/emp_stats.php')
        .then(r => r.json())
        .then(data => {
            document.getElementById('stat-items').textContent     = data.items_available;
            document.getElementById('stat-today-cnt').textContent = data.today.count;
            document.getElementById('stat-today-rev').textContent = Number(data.today.revenue).toLocaleString();
            document.getElementById('stat-today-disc').textContent = Number(data.today_discount).toLocaleString();
            document.getElementById('stat-low-stock').textContent = data.low_stock_count;

            // Render today's sales table on dashboard
            renderTodayTable(data.today_detail);
        })
        .catch(() => {});
}

// =====================================================
// Render today's sales on dashboard
// =====================================================
function renderTodayTable(sales) {
    const tbody = document.getElementById('dashSalesBody');
    if (!sales || sales.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="loading-cell">No sales today yet.</td></tr>';
        return;
    }
    tbody.innerHTML = '';
    sales.forEach((s, i) => {
        const time = new Date(s.sale_date).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        tbody.innerHTML += `
        <tr>
            <td>${i + 1}</td>
            <td>${s.item_name}</td>
            <td>${s.category || '-'}</td>
            <td>${s.quantity}</td>
            <td>${Number(s.total_price).toLocaleString()}</td>
            <td>${time}</td>
        </tr>`;
    });
}

// =====================================================
// Load items from DB
// =====================================================
function loadItems() {
    return fetch('../php/get_items.php')
        .then(r => r.json())
        .then(items => {
            allItems = items;
            // populate dashboard search category filter
            const cats = [...new Set(items.map(i => i.category).filter(Boolean))].sort();
            const catFilter = document.getElementById('searchCategory');
            catFilter.innerHTML = '<option value="">All Categories</option>';
            cats.forEach(c => catFilter.innerHTML += `<option value="${c}">${c}</option>`);
            renderItemTable(items);
        });
}

// =====================================================
// Render items table (no Action column)
// =====================================================
function renderItemTable(items) {
    const tbody = document.getElementById('itemBody');
    if (items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="loading-cell">No items found.</td></tr>';
        return;
    }
    tbody.innerHTML = '';
    items.forEach((item, i) => {
        const low = item.quantity < 3;
        tbody.innerHTML += `
        <tr>
            <td>${i + 1}</td>
            <td>${item.name}</td>
            <td>${item.category || '-'}</td>
            <td>${item.selling_price > 0 ? Number(item.selling_price).toLocaleString() + ' ETB' : '-'}</td>
            <td>${low ? `<span class="badge-low">${item.quantity} LOW</span>` : item.quantity}</td>
        </tr>`;
    });
}

// =====================================================
// Filter items
// =====================================================
function filterItems() {
    const name = document.getElementById('searchName').value.toLowerCase().trim();
    const cat  = document.getElementById('searchCategory').value.toLowerCase();
    const filtered = allItems.filter(item => {
        const mName = !name || item.name.toLowerCase().includes(name);
        const mCat  = !cat  || (item.category || '').toLowerCase() === cat;
        return mName && mCat;
    });
    renderItemTable(filtered);
}

// =====================================================
// SELL SECTION — setup
// =====================================================
function loadSellSection() {
    populateCategorySelect();
    loadSellSessionTable();
}

function populateCategorySelect() {
    const catSel = document.getElementById('sellCatSelect');
    const cats   = [...new Set(allItems.map(i => i.category).filter(Boolean))].sort();
    catSel.innerHTML = '<option value="">— Select Category —</option>';
    cats.forEach(c => catSel.innerHTML += `<option value="${c}">${c}</option>`);
}

// ── Step 1: category selected → populate item dropdown ──
function onCategorySelect() {
    const cat    = document.getElementById('sellCatSelect').value;
    const itemSel = document.getElementById('sellItem');

    itemSel.innerHTML = '<option value="">— Select Item —</option>';
    const filtered = cat ? allItems.filter(i => i.category === cat) : allItems;
    filtered.forEach(item => {
        itemSel.innerHTML += `<option value="${item.id}">${item.name}</option>`;
    });

    // Clear fields
    clearSellFields();
}

// ── Step 2: item selected → fill unit price, stock ──
function onItemSelect() {
    const id   = document.getElementById('sellItem').value;
    const item = allItems.find(i => i.id == id);

    if (!item) { clearSellFields(); return; }

    document.getElementById('sellUnitPrice').value = item.selling_price || 0;
    document.getElementById('sellPrice').value     = item.selling_price || 0; // default = DB price
    document.getElementById('sellStock').value     = item.quantity;
    document.getElementById('sellQty').value       = '';
    document.getElementById('sellTotal').value     = '';
    document.getElementById('discountBadge').style.display = 'none';
}

function clearSellFields() {
    ['sellUnitPrice','sellPrice','sellStock','sellQty','sellTotal']
        .forEach(id => { const el = document.getElementById(id); if(el) el.value = ''; });
    document.getElementById('discountBadge').style.display = 'none';
}

// ── Step 3: qty or sell price changed → calculate total ──
function calcTotal() {
    const qty       = parseFloat(document.getElementById('sellQty').value)       || 0;
    const sellPrice = parseFloat(document.getElementById('sellPrice').value)      || 0;
    const unitPrice = parseFloat(document.getElementById('sellUnitPrice').value)  || 0;

    // Total = qty × actual sell price
    const total = qty > 0 && sellPrice > 0 ? (qty * sellPrice) : 0;
    document.getElementById('sellTotal').value = total > 0 ? total.toFixed(2) : '';

    // Show discount badge if sell price < unit price
    const badge = document.getElementById('discountBadge');
    if (sellPrice > 0 && unitPrice > 0 && sellPrice < unitPrice) {
        const diff = ((unitPrice - sellPrice) * qty).toFixed(2);
        document.getElementById('discountAmt').textContent = Number(diff).toLocaleString();
        badge.style.display = '';
    } else {
        badge.style.display = 'none';
    }
}

// =====================================================
// Submit sell form
// =====================================================
document.getElementById('sellForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const item_id   = document.getElementById('sellItem').value;
    const qty       = parseFloat(document.getElementById('sellQty').value)   || 0;
    const sellPrice = parseFloat(document.getElementById('sellPrice').value) || 0;
    const stock     = parseFloat(document.getElementById('sellStock').value) || 0;

    if (!item_id)        { showSellMsg('Please select an item.', false);        return; }
    if (qty <= 0)        { showSellMsg('Enter a valid quantity.', false);       return; }
    if (sellPrice <= 0)  { showSellMsg('Enter a valid sell price.', false);     return; }
    if (qty > stock)     { showSellMsg(`Not enough stock. Available: ${stock}`, false); return; }

    const formData = new FormData();
    formData.append('item_id',    item_id);
    formData.append('quantity',   qty);
    formData.append('sell_price', sellPrice);

    try {
        const res  = await fetch('../php/sell_item.php', { method: 'POST', body: formData });
        const text = await res.text();
        let data;
        try   { data = JSON.parse(text); }
        catch { showSellMsg('Server error: ' + text, false); return; }

        showSellMsg(data.message, data.success);

        if (data.success) {
            resetSellForm();
            // refresh everything
            await loadItems();
            loadStats();
            loadSellSessionTable();
            populateCategorySelect();
        }
    } catch (err) {
        showSellMsg('Network error: ' + err.message, false);
    }
});

function resetSellForm() {
    document.getElementById('sellForm').reset();
    document.getElementById('sellDate').value = new Date().toLocaleDateString('en-GB');
    clearSellFields();
    // reset item dropdown
    document.getElementById('sellItem').innerHTML = '<option value="">— Select Item —</option>';
    document.getElementById('sellMsg').textContent = '';
    document.getElementById('discountBadge').style.display = 'none';
}

// =====================================================
// Today's sell session table (inside sell section)
// =====================================================
function loadSellSessionTable() {
    fetch('../php/get_sales.php')
        .then(r => r.json())
        .then(sales => {
            const tbody = document.getElementById('sellSessionBody');
            if (!sales || sales.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="loading-cell">No sales yet today.</td></tr>';
                document.getElementById('sellSessionTotal').textContent = '0 ETB';
                return;
            }
            let total = 0;
            tbody.innerHTML = '';
            sales.forEach((s, i) => {
                const time = new Date(s.sale_date).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
                const unit = s.total_price / s.quantity;
                total += parseFloat(s.total_price);
                tbody.innerHTML += `
                <tr>
                    <td>${i + 1}</td>
                    <td>${s.item_name}</td>
                    <td>${s.category || '-'}</td>
                    <td>${s.quantity}</td>
                    <td>${Number(unit).toLocaleString()}</td>
                    <td>${Number(s.total_price).toLocaleString()}</td>
                    <td>${time}</td>
                </tr>`;
            });
            document.getElementById('sellSessionTotal').textContent =
                Number(total).toLocaleString() + ' ETB';
        });
}

// =====================================================
// Sales history section
// =====================================================
function loadSalesHistory() {
    fetch('../php/get_sales.php')
        .then(r => r.json())
        .then(sales => {
            const tbody = document.getElementById('salesBody');
            if (!sales || sales.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="loading-cell">No sales today.</td></tr>';
                document.getElementById('histTotal').textContent = '0 ETB';
                return;
            }
            let total = 0;
            tbody.innerHTML = '';
            sales.forEach((s, i) => {
                const time = new Date(s.sale_date).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
                total += parseFloat(s.total_price);
                tbody.innerHTML += `
                <tr>
                    <td>${i + 1}</td>
                    <td>${s.item_name}</td>
                    <td>${s.category || '-'}</td>
                    <td>${s.quantity}</td>
                    <td>${Number(s.total_price).toLocaleString()}</td>
                    <td>${time}</td>
                </tr>`;
            });
            document.getElementById('histTotal').textContent =
                Number(total).toLocaleString() + ' ETB';
        });
}

// =====================================================
// Helpers
// =====================================================
function showSellMsg(msg, success) {
    const el = document.getElementById('sellMsg');
    el.textContent = msg;
    el.style.color = success ? '#16a34a' : '#dc2626';
}

// =====================================================
// Init
// =====================================================
setDates();
loadItems().then(() => loadStats());

// Profile
fetch('../php/get_profile.php?role=employee&t=' + Date.now())
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        const name = data.name || data.username;
        document.getElementById('empName').textContent = name;
        if (data.photo) document.getElementById('empAvatar').src = '../' + data.photo;
    })
    .catch(() => {});
