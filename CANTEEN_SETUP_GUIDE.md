# Canteen System - Quick Start Guide

## Overview
A multi-seller canteen system where:
- **Sellers** can upload products (images, prices, inventory) for the day
- **Students/Teachers** can browse sellers and their products
- **Sellers** can manage orders and inventory

## System Components

### 1. **Seller Login & Dashboard**
- **URL**: `unified_login.html` (Use Seller ID to login)
- **File**: `seller_dashboard.php`
- **Features**:
  - Simple seller login with seller ID and password
  - Upload products with images, prices, and quantities
  - Manage inventory
  - View and manage orders
  - Update order status (pending → preparing → ready → completed)

### 2. **Student/Teacher Canteen View**
- **Location**: Student Home → Canteen tab
- **File**: `student_home.html`
- **Features**:
  - Browse all active sellers
  - View products by category
  - Place orders with quantity selection
  - Track order status
  - Order history

### 3. **Admin Management**
- **Seller Management**: Create new seller accounts (pre-approved only)
- **Prevent Self-Signup**: Sellers cannot create their own accounts

---

## Setup Instructions

### Step 1: Initialize Database Tables
Run this PHP file in your browser:
```
http://localhost/rfid_portal/create_test_sellers.php
```

**What it does:**
- Creates three tables:
  - `canteen_sellers` - Seller accounts
  - `canteen_seller_products` - Products uploaded by sellers
  - `canteen_seller_orders` - Student orders

- Creates 3 test sellers:
  - **SELLER001** / `Maria's Kitchen` / Password: `seller123`
  - **SELLER002** / `Quick Bites` / Password: `seller123`
  - **SELLER003** / `Juice & Smoothies` / Password: `seller123`

### Step 2: Test the System

#### As a Seller:
1. Go to: `unified_login.html` and use your Seller ID
2. Login with:
   - Seller ID: `SELLER001`
   - Password: `seller123`
3. Add products:
   - Product Name: "Fried Rice"
   - Price: 60
   - Quantity: 10
   - Category: "Rice Meals"
   - Upload an image (optional)

#### As a Student:
1. Login to Student Home normally
2. Go to **Canteen** tab
3. Click on a seller to browse their products
4. Select quantity and click "Order"
5. Check order status in "My Orders" section

---

## Database Tables

### `canteen_sellers`
```
- id (INT, AUTO_INCREMENT)
- seller_id (VARCHAR, UNIQUE) - e.g., SELLER001
- store_name (VARCHAR) - e.g., Maria's Kitchen
- password (VARCHAR, HASHED)
- description (TEXT)
- phone (VARCHAR)
- email (VARCHAR)
- is_active (BOOLEAN)
- created_at, updated_at (TIMESTAMP)
```

### `canteen_seller_products`
```
- id (INT, AUTO_INCREMENT)
- seller_id (VARCHAR, FK)
- product_name (VARCHAR)
- description (TEXT)
- price (DECIMAL)
- quantity_available (INT)
- image_path (VARCHAR)
- category (VARCHAR)
- is_available (BOOLEAN)
- created_at, updated_at (TIMESTAMP)
```

### `canteen_seller_orders`
```
- id (INT, AUTO_INCREMENT)
- seller_id (VARCHAR, FK)
- student_id (VARCHAR)
- product_id (INT, FK)
- product_name (VARCHAR)
- quantity (INT)
- price (DECIMAL)
- total (DECIMAL)
- status (VARCHAR) - pending, preparing, ready, completed, cancelled
- order_date, completed_date (TIMESTAMP)
```

---

## API Endpoints

### Seller APIs
- `seller_login_api.php?action=login` - Authenticate seller
- `seller_product_api.php?action=add_product` - Add new product
- `seller_product_api.php?action=get_products` - Get seller's products
- `seller_product_api.php?action=update_product` - Update product details/stock
- `seller_product_api.php?action=delete_product` - Remove product
- `seller_product_api.php?action=get_orders` - View all orders
- `seller_product_api.php?action=update_order_status` - Change order status

### Student APIs
- `student_canteen_api.php?action=get_sellers` - List all active sellers
- `student_canteen_api.php?action=get_seller_products` - Get products from a seller
- `student_canteen_api.php?action=place_order` - Place an order
- `student_canteen_api.php?action=get_student_orders` - Get order history

---

## Features Summary

✅ **Seller Features:**
- Simple, clean dashboard
- Upload products with images
- Manage ingredient/product quantity
- View real-time orders
- Update order status
- No self-registration (admin creates accounts only)

✅ **Student/Teacher Features:**
- Browse multiple sellers
- View products organized by category
- Place orders with quantity selection
- Track order status
- View order history
- Responsive design

✅ **Admin Features:**
- Create seller accounts (planned)
- View all orders across sellers (planned)
- Analytics and reporting (planned)

---

## Customization

### Adding More Test Sellers
Edit `create_test_sellers.php` and add to the `$testSellers` array:
```php
['seller_id' => 'SELLER004', 'store_name' => 'Your Store', 'password' => '[demo password omitted]']
```

### Changing Product Categories
Edit the category dropdown in `seller_dashboard.php` (line ~350):
```php
<select id="productCategory" name="category">
    <option value="Your Category">Your Category</option>
</select>
```

### Customizing UI Colors
- Primary color: `#1fdbe4` (turquoise)
- Secondary color: `#063f54` (dark blue)
- Edit CSS in respective files

---

## Security Notes

- ✓ Seller sessions are required for product management
- ✓ Only sellers can manage their own products
- ✓ Students cannot become sellers
- ✓ Passwords are hashed using PHP's `password_hash()`
- ⚠ Consider adding: Email verification, phone verification, seller approval workflow

---

## Files Created

```
├── unified_login.html             - Unified login page (Students, Teachers, Sellers, Admin)
├── seller_dashboard.php            - Main seller interface
├── seller_login_api.php            - Seller authentication
├── seller_product_api.php          - Seller product management
├── student_canteen_api.php         - Student canteen API
├── create_test_sellers.php         - Database setup & test data
├── init_seller_tables.php          - Standalone table creator
└── uploads/canteen_products/       - Product image storage (auto-created)
```

---

## Troubleshooting

### "Seller not found" error
- Check seller_id is correct (case-sensitive)
- Verify seller exists in database
- Try resetting with `create_test_sellers.php`

### Images not uploading
- Ensure `/uploads/canteen_products/` directory has write permissions
- Check file size limits in PHP config
- Supported formats: JPG, PNG, GIF, WebP

### Orders not appearing
- Verify student is logged in
- Check browser console for API errors
- Confirm `student_id` is set in sessionStorage

---

## Next Steps

1. Run initialization: `create_test_sellers.php`
2. Test seller login
3. Add test products as SELLER001
4. Test student ordering
5. Customize for your needs

Enjoy your multi-seller canteen system! 🍜
