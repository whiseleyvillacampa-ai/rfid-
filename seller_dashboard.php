<?php
session_start();
require 'db.php';

// Deny access if another user type is logged in
if (!empty($_SESSION['student_id']) || !empty($_SESSION['teacher_id']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['is_admin'])) {
    // Another user type is logged in, redirect them away
    if (!empty($_SESSION['student_id'])) {
        header('Location: student_home.html');
    } elseif (!empty($_SESSION['teacher_id'])) {
        header('Location: teacher_home.html');
    } else {
        header('Location: admin_panel.php');
    }
    exit;
}

// Check if seller is logged in
if (empty($_SESSION['seller_id'])) {
    header('Location: unified_login.html');
    exit;
}

$seller_id = $_SESSION['seller_id'];
$store_name = $_SESSION['store_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($store_name); ?> - Seller Dashboard</title>
    <!-- Prevent theme flash by applying theme immediately -->
    <script>
        (function() {
            const THEME_KEY = 'cpnhs_theme_preference';
            const DARK_THEME = 'dark';
            const LIGHT_THEME = 'light';
            
            // Get stored theme or system preference
            let theme = localStorage.getItem(THEME_KEY);
            
            if (!theme) {
                // Check system preference
                if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    theme = DARK_THEME;
                } else {
                    theme = LIGHT_THEME;
                }
            }
            
            // Apply theme immediately to prevent flash
            document.documentElement.setAttribute('data-theme', theme);
            if (document.body) {
                document.body.setAttribute('data-theme', theme);
            }
        })();
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--secondary-bg-light);
            color: var(--primary-text);
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar h2 {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-actions {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
        }

        .tab-btn {
            padding: 12px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: var(--primary-text-light);
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .tab-btn:hover {
            color: #667eea;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .card {
            background: var(--card-bg);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            
            color: var(--primary-text);
        }

        .card h3 {
            margin-bottom: 15px;
            color: var(--primary-text);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--primary-text-light);
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            background: var(--input-bg);
            color: var(--input-text);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
        }

        .product-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            transition: box-shadow 0.3s;
        }

        .product-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .product-image {
            width: 100%;
            height: 150px;
            background: var(--hover-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-text-light);
            font-size: 3rem;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-content {
            padding: 15px;
        }

        .product-name {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary-text);
        }

        .product-price {
            font-size: 18px;
            color: #667eea;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .product-qty {
            font-size: 13px;
            color: var(--primary-text-light);
            margin-bottom: 10px;
        }

        .product-actions {
            display: flex;
            gap: 8px;
        }

        .product-actions button {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
        }

        .btn-edit {
            background: #007bff;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table th,
        .orders-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            color: var(--primary-text);
        }

        .orders-table th {
            background: var(--hover-bg);
            font-weight: 600;
            color: var(--primary-text);
        }
            font-weight: 600;
            color: #333;
        }

        .orders-table tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-preparing {
            background: #cfe2ff;
            color: #084298;
        }

        .status-ready {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-completed {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #842029;
        }

        .status-select {
            padding: 5px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
        }

        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
            display: none;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            .orders-table {
                font-size: 13px;
            }

            .orders-table th,
            .orders-table td {
                padding: 8px;
            }

            .navbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .navbar-actions {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2><i class="fas fa-store"></i> <?php echo htmlspecialchars($store_name); ?></h2>
        <div class="navbar-actions">
            <span>Seller ID: <strong><?php echo htmlspecialchars($seller_id); ?></strong></span>
            <button class="logout-btn" onclick="logout()">Logout</button>
        </div>
    </div>

    <div class="container">
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab(event, 'products')">
                <i class="fas fa-box"></i> Products
            </button>
            <button class="tab-btn" onclick="switchTab(event, 'orders')">
                <i class="fas fa-shopping-cart"></i> Orders
            </button>
            <button class="tab-btn" onclick="switchTab(event, 'settings')">
                <i class="fas fa-cog"></i> Settings
            </button>
        </div>

        <!-- Products Tab -->
        <div id="products" class="tab-content active">
            <div class="card">
                <h3><i class="fas fa-plus-circle"></i> Add New Product</h3>
                <div id="addProductMessage" class="message"></div>
                <form id="addProductForm" onsubmit="addProduct(event)">
                    <div class="form-group">
                        <label for="productName">Product Name *</label>
                        <input type="text" id="productName" name="product_name" required placeholder="e.g., Fried Rice">
                    </div>

                    <div class="form-group">
                        <label for="productDesc">Description</label>
                        <textarea id="productDesc" name="description" placeholder="Describe your product..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="productPrice">Price (₱) *</label>
                            <input type="number" id="productPrice" name="price" required step="0.01" min="0" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label for="productQty">Quantity Available *</label>
                            <input type="number" id="productQty" name="quantity" required min="0" placeholder="0">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="productCategory">Category</label>
                            <select id="productCategory" name="category">
                                <option value="Other">Other</option>
                                <option value="Rice Meals">Rice Meals</option>
                                <option value="Noodles">Noodles</option>
                                <option value="Snacks">Snacks</option>
                                <option value="Drinks">Drinks</option>
                                <option value="Desserts">Desserts</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="productImage">Product Image</label>
                            <input type="file" id="productImage" name="image" accept="image/*">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Add Product</button>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-list"></i> Your Products</h3>
                <div id="productsContainer" class="products-grid">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>No products added yet.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders Tab -->
        <div id="orders" class="tab-content">
            <div class="card">
                <h3><i class="fas fa-shopping-cart"></i> Order Management</h3>
                <div id="ordersContainer">
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No orders yet.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings Tab -->
        <div id="settings" class="tab-content">
            <div class="card">
                <h3><i class="fas fa-cog"></i> Store Settings</h3>
                <div id="settingsMessage" class="message"></div>
                <form id="settingsForm" onsubmit="updateSettings(event)">
                    <div class="form-group">
                        <label for="storeNameInput">Store Name *</label>
                        <input type="text" id="storeNameInput" name="store_name" required>
                    </div>
                    <div class="form-group">
                        <label for="emailInput">Email</label>
                        <input type="email" id="emailInput" name="email">
                    </div>
                    <div class="form-group">
                        <label for="phoneInput">Phone Number</label>
                        <input type="tel" id="phoneInput" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="descriptionInput">Store Description</label>
                        <textarea id="descriptionInput" name="description" placeholder="Describe your store and what you offer..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
                <div id="passwordMessage" class="message"></div>
                <form id="passwordForm" onsubmit="changePassword(event)">
                    <div class="form-group">
                        <label for="currentPassword">Current Password *</label>
                        <input type="password" id="currentPassword" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="newPassword">New Password *</label>
                        <input type="password" id="newPassword" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm New Password *</label>
                        <input type="password" id="confirmPassword" name="confirm_password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;">
        <div class="card" style="max-width: 500px; width: 90%;">
            <h3>Edit Product</h3>
            <form id="editProductForm" onsubmit="updateProduct(event)">
                <input type="hidden" id="editProductId" name="product_id">
                <div class="form-group">
                    <label for="editProductName">Product Name</label>
                    <input type="text" id="editProductName" name="product_name" required>
                </div>
                <div class="form-group">
                    <label for="editProductDesc">Description</label>
                    <textarea id="editProductDesc" name="description"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="editProductPrice">Price (₱)</label>
                        <input type="number" id="editProductPrice" name="price" required step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label for="editProductQty">Quantity Available</label>
                        <input type="number" id="editProductQty" name="quantity" required min="0">
                    </div>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <button type="button" class="btn" style="background: #ccc; color: #333;" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const sellerId = '<?php echo htmlspecialchars($seller_id); ?>';

        function switchTab(e, tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));

            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            e.target.closest('.tab-btn').classList.add('active');

            // Load data
            if (tabName === 'products') {
                loadProducts();
            } else if (tabName === 'orders') {
                loadOrders();
            } else if (tabName === 'settings') {
                loadSettings();
            }
        }

        function addProduct(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('addProductForm'));

            fetch(`seller_product_api.php?action=add_product`, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                const msg = document.getElementById('addProductMessage');
                if (data.success) {
                    msg.className = 'message success';
                    msg.textContent = 'Product added successfully!';
                    document.getElementById('addProductForm').reset();
                    setTimeout(() => loadProducts(), 500);
                } else {
                    msg.className = 'message error';
                    msg.textContent = data.message || 'Error adding product';
                }
            })
            .catch(err => {
                document.getElementById('addProductMessage').className = 'message error';
                document.getElementById('addProductMessage').textContent = 'An error occurred';
            });
        }

        function loadProducts() {
            fetch(`seller_product_api.php?action=get_products`)
                .then(r => r.json())
                .then(data => {
                    const container = document.getElementById('productsContainer');
                    if (!data.products || data.products.length === 0) {
                        container.innerHTML = '<div class="empty-state"><i class="fas fa-box-open"></i><p>No products added yet.</p></div>';
                        return;
                    }

                    container.innerHTML = data.products.map(p => `
                        <div class="product-card">
                            <div class="product-image">
                                ${p.image_path ? `<img src="${p.image_path}" alt="${p.product_name}">` : '<i class="fas fa-image"></i>'}
                            </div>
                            <div class="product-content">
                                <div class="product-name">${p.product_name}</div>
                                <div class="product-price">₱${parseFloat(p.price).toFixed(2)}</div>
                                <div class="product-qty">Stock: ${p.quantity_available}</div>
                                <div class="product-actions">
                                    <button class="btn-edit" onclick="openEditModal(${p.id}, '${p.product_name}', ${p.price}, ${p.quantity_available}, '${p.description || ''}')">Edit</button>
                                    <button class="btn-delete" onclick="deleteProduct(${p.id})">Delete</button>
                                </div>
                            </div>
                        </div>
                    `).join('');
                });
        }

        function openEditModal(id, name, price, qty, desc) {
            document.getElementById('editProductId').value = id;
            document.getElementById('editProductName').value = name;
            document.getElementById('editProductPrice').value = price;
            document.getElementById('editProductQty').value = qty;
            document.getElementById('editProductDesc').value = desc;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function updateProduct(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('editProductForm'));

            fetch(`seller_product_api.php?action=update_product`, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    closeEditModal();
                    loadProducts();
                } else {
                    alert(data.message || 'Error updating product');
                }
            });
        }

        function deleteProduct(id) {
            if (!confirm('Are you sure you want to delete this product?')) return;

            const formData = new FormData();
            formData.append('product_id', id);

            fetch(`seller_product_api.php?action=delete_product`, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    loadProducts();
                } else {
                    alert(data.message || 'Error deleting product');
                }
            });
        }

        function loadOrders() {
            fetch(`seller_product_api.php?action=get_orders`)
                .then(r => r.json())
                .then(data => {
                    const container = document.getElementById('ordersContainer');
                    if (!data.orders || data.orders.length === 0) {
                        container.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>No orders yet.</p></div>';
                        return;
                    }

                    container.innerHTML = `
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Student ID</th>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.orders.map(o => `
                                    <tr>
                                        <td>#${o.id}</td>
                                        <td>${o.student_id || 'N/A'}</td>
                                        <td>${o.product_name}</td>
                                        <td>${o.quantity}</td>
                                        <td>₱${parseFloat(o.total).toFixed(2)}</td>
                                        <td>
                                            <select class="status-select" onchange="updateOrderStatus(${o.id}, this.value)">
                                                <option value="pending" ${o.status === 'pending' ? 'selected' : ''}>Pending</option>
                                                <option value="preparing" ${o.status === 'preparing' ? 'selected' : ''}>Preparing</option>
                                                <option value="ready" ${o.status === 'ready' ? 'selected' : ''}>Ready</option>
                                                <option value="completed" ${o.status === 'completed' ? 'selected' : ''}>Completed</option>
                                                <option value="cancelled" ${o.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                            </select>
                                        </td>
                                        <td>${new Date(o.order_date).toLocaleDateString()}</td>
                                        <td>-</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    `;
                });
        }

        function updateOrderStatus(orderId, status) {
            const formData = new FormData();
            formData.append('order_id', orderId);
            formData.append('status', status);

            fetch(`seller_product_api.php?action=update_order_status`, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    loadOrders();
                }
            });
        }

        function loadSettings() {
            fetch(`seller_product_api.php?action=get_seller_info`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('storeNameInput').value = data.seller.store_name || '';
                        document.getElementById('emailInput').value = data.seller.email || '';
                        document.getElementById('phoneInput').value = data.seller.phone || '';
                        document.getElementById('descriptionInput').value = data.seller.description || '';
                    }
                });
        }

        function updateSettings(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('settingsForm'));

            fetch(`seller_product_api.php?action=update_seller_info`, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                const msg = document.getElementById('settingsMessage');
                if (data.success) {
                    msg.className = 'message success';
                    msg.textContent = 'Settings updated successfully!';
                    // Update navbar store name if changed
                    const newStoreName = document.getElementById('storeNameInput').value;
                    document.querySelector('.navbar h2').textContent = newStoreName;
                    sessionStorage.setItem('store_name', newStoreName);
                } else {
                    msg.className = 'message error';
                    msg.textContent = data.message || 'Error updating settings';
                }
            })
            .catch(err => {
                document.getElementById('settingsMessage').className = 'message error';
                document.getElementById('settingsMessage').textContent = 'An error occurred';
            });
        }

        function changePassword(e) {
            e.preventDefault();
            const newPass = document.getElementById('newPassword').value;
            const confirmPass = document.getElementById('confirmPassword').value;

            if (newPass !== confirmPass) {
                document.getElementById('passwordMessage').className = 'message error';
                document.getElementById('passwordMessage').textContent = 'New passwords do not match!';
                return;
            }

            const formData = new FormData(document.getElementById('passwordForm'));

            fetch(`seller_product_api.php?action=change_password`, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                const msg = document.getElementById('passwordMessage');
                if (data.success) {
                    msg.className = 'message success';
                    msg.textContent = 'Password changed successfully!';
                    document.getElementById('passwordForm').reset();
                } else {
                    msg.className = 'message error';
                    msg.textContent = data.message || 'Error changing password';
                }
            })
            .catch(err => {
                document.getElementById('passwordMessage').className = 'message error';
                document.getElementById('passwordMessage').textContent = 'An error occurred';
            });
        }

        function logout() {
            fetch('seller_login_api.php?action=logout')
                .then(() => {
                    // Clear client-side storage
                    sessionStorage.clear();
                    localStorage.clear();
                    window.location.href = 'unified_login.html';
                });
        }

        // Load products on page load
        loadProducts();
    </script>
</body>
</html>
