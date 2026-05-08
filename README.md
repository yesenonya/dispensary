# Ebenezer Dispensary Management System

A comprehensive multi-branch dispensary management system built with PHP and MySQL, designed for pharmacies and medical dispensaries in Tanzania.

## Features

### 🔐 Authentication & Security
- Secure login system with PIN-based authentication
- Role-based access control (Administrator, Pharmacist, Cashier)
- Multi-branch support
- Activity logging and audit trails

### 💊 Core Operations
- **Point of Sale (POS)**: Complete sales system with receipt printing
- **Inventory Management**: Real-time stock tracking, expiry monitoring
- **Patient Management**: Complete patient records with medical history
- **Prescription Management**: Track and dispense prescriptions
- **Purchase Management**: Record and track supplier purchases
- **Expense Tracking**: Monitor operational expenses

### 📊 Reporting & Analytics
- Real-time dashboard with key metrics
- Sales vs expense visualization
- Multi-period reporting (daily, weekly, monthly, annual)
- CSV export functionality
- Branch-wise performance tracking

### 🏥 Clinical Features
- Patient registration and management
- Prescription tracking and dispensing
- Allergy and chronic condition recording
- Emergency contact information

### 📦 Inventory Features
- Real-time stock management
- Expiry date tracking with alerts
- Low stock notifications
- Batch management
- Stock adjustment functionality

## System Requirements

- XAMPP (Apache, MySQL, PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher / MariaDB 10.2 or higher
- Modern web browser (Chrome, Firefox, Safari, Edge)

## Installation Guide

### 1. Setup XAMPP
1. Download and install XAMPP from https://www.apachefriends.org/
2. Start Apache and MySQL services from XAMPP Control Panel

### 2. Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Click on "Import" tab
3. Select the `database_setup.sql` file from the dispensary folder
4. Click "Go" to import the database structure and sample data

### 3. File Placement
Ensure all files are in the correct directory:
```
C:\xampp\htdocs\dispensary\
├── database_setup.sql
├── config.php
├── login.php
├── index.php
├── logout.php
├── patients.php
├── inventory.php
├── sales.php
├── reports.php
└── README.md
```

### 4. Access the System
Open your web browser and navigate to:
```
http://localhost/dispensary/
```

## Default Login Credentials

| Username | PIN | Role | Permissions |
|----------|-----|------|-------------|
| admin | 1234 | Administrator | Full system access |
| cashier | 5678 | Cashier | Sales, basic reports |
| pharmacist | 9999 | Pharmacist | Clinical, inventory, sales |

## User Guide

### Dashboard
- View today's sales, purchases, and expenses
- Monitor stock levels and expiry alerts
- Track recent system activity
- Switch between branches

### Sales (POS)
1. Select patient or choose "Walk-in customer"
2. Add products by selecting from inventory
3. Adjust quantity and apply discounts if needed
4. Select payment method
5. Complete sale and print receipt

### Patient Management
1. Click "+ New Patient" to register
2. Fill in patient details including medical information
3. Search patients using the search bar
4. View patient history and purchases

### Inventory Management
1. View all products with current stock levels
2. Add new products with pricing and stock details
3. Adjust stock levels (add/remove)
4. Monitor expiry dates and low stock alerts
5. Filter by category or search products

### Reports
1. Select reporting period (daily, weekly, monthly, annual)
2. Choose specific branch or view all branches
3. View sales vs expenses chart
4. Export data to CSV for further analysis

## Database Structure

### Key Tables
- `users` - Staff accounts and authentication
- `patients` - Patient records and medical information
- `products` - Inventory items and pricing
- `sales` - Sales transactions
- `purchases` - Supplier purchases
- `expenses` - Operational expenses
- `prescriptions` - Medical prescriptions
- `branches` - Multi-branch information
- `suppliers` - Supplier details

### Views
- `inventory_summary` - Combined inventory data with status
- `daily_sales_summary` - Daily sales aggregation
- `patient_summary` - Patient purchase history

## Security Features

- PIN-based authentication (no password storage)
- Session management with automatic timeout
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Activity logging for audit trails
- Role-based access control

## Customization

### Adding New Branches
1. Update the `branches` table in the database
2. Modify the branch dropdown in login.php and other pages
3. Update the branch selection in the sidebar

### Adding New User Roles
1. Modify the `hasPermission()` function in config.php
2. Update the role-based navigation visibility
3. Add role-specific features as needed

### Customizing Categories
1. Update product categories in inventory.php
2. Modify the database schema if needed
3. Update any related reporting functions

## Troubleshooting

### Common Issues

**"Cannot connect to database"**
- Check if MySQL is running in XAMPP
- Verify database credentials in config.php
- Ensure the database was imported correctly

**"Access denied" errors**
- Verify user permissions in hasPermission() function
- Check if user is logged in properly
- Ensure session is working correctly

**"No data displayed"**
- Check if sample data was imported
- Verify database table names match the code
- Check for any SQL errors in the logs

### Error Logging
- Check PHP error logs in XAMPP
- Enable error reporting in config.php for development
- Monitor browser console for JavaScript errors

## Support

For technical support or questions:
1. Check the troubleshooting section above
2. Review the error logs
3. Verify all installation steps were completed correctly

## License

This system is developed for educational and demonstration purposes. Please ensure compliance with local regulations when implementing in a production environment.

## Version History

- **v3.0** - Complete system with database integration
- Multi-branch support
- Full POS functionality
- Patient and prescription management
- Real-time inventory tracking
- Comprehensive reporting system
