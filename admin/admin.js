let products = [];
let categories = JSON.parse(localStorage.getItem("categories")) || [];

// ======================================
// Load Products from DB
// ======================================
function loadProducts() {
    fetch('../php/get_items.php')
        .then(res => res.json())
        .then(data => {
            products = data;
            renderProducts();
        })
        .catch(err => console.error(err));
}

function renderProducts() {
    const table = document.querySelector("#itemsTable tbody");
    if (!table) return;

    table.innerHTML = "";
    products.forEach((item) => {
        let status = "Available";
        // Show warning if remaining is less than 2
        if (parseInt(item.remaining) < 2) {
            status = "<span style='color:red;font-weight:bold'>LOW STOCK WARNING</span>";
        }

        let buyPrice = item.buying_price !== null && item.buying_price !== undefined ? item.buying_price : '-';

        table.innerHTML += `
        <tr>
            <td>${item.id}</td>
            <td>${item.name}</td>
            <td>${item.category || ''}</td>
            <td>${buyPrice}</td>
            <td>${item.selling_price}</td>
            <td>${item.total_price}</td>
            <td style="font-weight:bold; ${parseInt(item.remaining) < 2 ? 'color:red' : ''}">${item.remaining}</td>
            <td>${status}</td>
            <td>
                <!-- Not implementing full edit here to keep it simple, but we can -->
                <!-- <button onclick="editItem(${item.id})">Edit</button> -->
                <button class="delete" onclick="deleteItem(${item.id})">Delete</button>
            </td>
        </tr>
        `;
    });
}

// ======================================
// Add Item
// ======================================
const addForm = document.getElementById("addItemForm");
if (addForm) {
    addForm.addEventListener("submit", function (e) {
        e.preventDefault();
        
        let formData = new FormData();
        formData.append("name", document.getElementById("itemName").value);
        formData.append("category", document.getElementById("category").value);
        formData.append("buying_price", document.getElementById("buyingPrice").value);
        formData.append("selling_price", document.getElementById("sellingPrice").value);
        formData.append("quantity", document.getElementById("quantity").value);

        fetch('../php/add_item.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(res => {
            alert(res);
            this.reset();
            loadProducts();
        })
        .catch(err => console.error(err));
    });
}

// ======================================
// Delete Item
// ======================================
function deleteItem(id) {
    if (confirm("Delete this item from the database?")) {
        fetch(`../php/delete_item.php?id=${id}`)
            .then(res => res.text())
            .then(res => {
                alert(res);
                loadProducts();
            })
            .catch(err => console.error(err));
    }
}

let categories = [];

// ======================================
// Categories Management from DB
// ======================================
function loadCategories() {
    fetch('../php/get_categories.php')
        .then(res => res.json())
        .then(data => {
            categories = data;
            renderCategories();
        })
        .catch(err => console.error(err));
}

function renderCategories() {
    const categorySelects = document.querySelectorAll("select#category");
    categorySelects.forEach(select => {
        const firstOption = select.querySelector("option");
        select.innerHTML = "";
        if (firstOption) select.appendChild(firstOption);
        
        categories.forEach(cat => {
            let option = document.createElement("option");
            option.value = cat.name;
            option.textContent = cat.name;
            select.appendChild(option);
        });
    });

    const catTable = document.getElementById("categoryList");
    if (catTable) {
        catTable.innerHTML = "";
        categories.forEach((cat, index) => {
            // Display sequential ID instead of DB ID to satisfy the 1, 2, 3, 4 requirement visually
            let displayId = index + 1;
            catTable.innerHTML += `
            <tr>
                <td>${displayId}</td>
                <td>${cat.name}</td>
                <td>
                    <button onclick="editCategory(${index})">Edit</button>
                    <button class="delete" onclick="deleteCategory(${index})">Delete</button>
                </td>
            </tr>`;
        });
    }
}

const catForm = document.getElementById("categoryForm");
if (catForm) {
    catForm.addEventListener("submit", function (e) {
        e.preventDefault();
        let catName = document.getElementById("catName").value.trim();
        
        if (categories.some(c => c.name.toLowerCase() === catName.toLowerCase())) {
            alert("Category already exists!");
            return;
        }

        let formData = new FormData();
        formData.append("name", catName);

        fetch('../php/add_category.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(res => {
            alert(res);
            this.reset();
            loadCategories();
        })
        .catch(err => console.error(err));
    });
}

function deleteCategory(index) {
    if (confirm("Delete this category?")) {
        let catId = categories[index].id;
        fetch(`../php/delete_category.php?id=${catId}`)
            .then(res => res.text())
            .then(res => {
                alert(res);
                loadCategories();
            })
            .catch(err => console.error(err));
    }
}

function editCategory(index) {
    let cat = categories[index];
    let newName = prompt("Edit Category Name", cat.name);
    
    if (newName !== null && newName.trim() !== "") {
        if (categories.some((c, i) => i !== index && c.name.toLowerCase() === newName.trim().toLowerCase())) {
            alert("Category name already exists!");
            return;
        }
        
        let formData = new FormData();
        formData.append("id", cat.id);
        formData.append("name", newName.trim());

        fetch('../php/update_category.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(res => {
            alert(res);
            loadCategories();
        })
        .catch(err => console.error(err));
    }
}

// Initialize
loadProducts();
loadCategories();