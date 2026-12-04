<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
// Load site_name from database if not in session
if (!isset($_SESSION['site_name'])) {
    if (file_exists(__DIR__ . '/../models/Setting.php')) {
        require_once __DIR__ . '/../models/Setting.php';
        $setting = new Setting();
        $_SESSION['site_name'] = $setting->getValue('site_name') ?? 'Sport Management';
    }
}
function __($key) {
    $lang = $_SESSION['language'] ?? 'km';
    $translations = [
        'en' => [
            'Dashboard' => 'Dashboard',
            'Booking Sport' => 'Booking Sport',
            'Book Table (Mobile)' => 'Book Table (Mobile)',
            'Inventory' => 'Inventory',
            'POS' => 'POS',
            'Sale' => 'Sale',
            'Settings' => 'Settings',
            'Users' => 'Users',
            'Logged in as' => 'Logged in as',
            'Profile' => 'Profile',
            'Logout' => 'Logout',
            'System Settings' => 'System Settings',
            'Back to Dashboard' => 'Back to Dashboard',
            'General' => 'General',
            'Currency' => 'Currency',
            'Booking' => 'Booking',
            'Payment' => 'Payment',
            'Payment failed' => 'Payment failed',
            'Site Name' => 'Site Name',
            'Admin Email' => 'Admin Email',
            'Language' => 'Language',
            'Upload Logo' => 'Upload Logo',
            'Current Logo' => 'Current Logo',
            'No logo uploaded yet.' => 'No logo uploaded yet.',
            'Save Settings' => 'Save Settings',
            'Reset' => 'Reset',
            'Exchange Rate (1 USD = X Riel)' => 'Exchange Rate (1 USD = X Riel)',
            'Booking Price Currency' => 'Booking Price Currency',
            'Table Booking Price per Minute' => 'Table Booking Price per Minute',
            'Table Booking Price per Hour' => 'Table Booking Price per Hour',
            'Upload QR Code for Payment' => 'Upload QR Code for Payment',
            'Current QR Code' => 'Current QR Code',
            'No QR code uploaded yet.' => 'No QR code uploaded yet.',
            'Crop the image:' => 'Crop the image:',
            'Crop & Save' => 'Crop & Save',
            'Cancel' => 'Cancel',
            'User Management' => 'User Management',
            'Create New User' => 'Create New User',
            'Username' => 'Username',
            'Role' => 'Role',
            'Status' => 'Status',
            'Created' => 'Created',
            'Actions' => 'Actions',
            'Active' => 'Active',
            'Inactive' => 'Inactive',
            'Edit' => 'Edit',
            'Deactivate' => 'Deactivate',
            'Activate' => 'Activate',
            'Delete' => 'Delete',
            'Help & Info' => 'Help & Info',
            'Sport Management Dashboard' => 'Sport Management Dashboard',
            'Overview of system status and quick actions' => 'Overview of system status and quick actions',
            'New Sale' => 'New Sale',
            'Manage Inventory' => 'Manage Inventory',
            'Products' => 'Products',
            'Events' => 'Events',
            'Today\'s Sales' => 'Today\'s Sales',
            'Recent Activity' => 'Recent Activity',
            'No recent activity.' => 'No recent activity.',
            'Quick Actions' => 'Quick Actions',
            'View Inventory' => 'View Inventory',
            'Manage Schedules' => 'Manage Schedules',
            'Table List' => 'Table List',
            'Open POS' => 'Open POS',
            'Open Shift' => 'Open Shift',
            'Select Cashier' => 'Select Cashier',
            'Starting Cash' => 'Starting Cash',
            'Choose a cashier...' => 'Choose a cashier...',
            'POS - Point of Sale' => 'POS - Point of Sale',
            'Close Shift' => 'Close Shift',
            'Open Display Window' => 'Open Display Window',
            'Back to Dashboard' => 'Back to Dashboard',
            'Products' => 'Products',
            'Search:' => 'Search:',
            'Card Size:' => 'Card Size:',
            'Small' => 'Small',
            'Medium' => 'Medium',
            'Large' => 'Large',
            'All' => 'All',
            'Stock:' => 'Stock:',
            'Calculator' => 'Calculator',
            'Cart' => 'Cart',
            'Cart is empty.' => 'Cart is empty.',
            'Total Items' => 'Total Items',
            'Items:' => 'Items:',
            'PAY' => 'PAY',
            'Clear Cart' => 'Clear Cart',
            'Recent Transactions' => 'Recent Transactions',
            'No transactions yet.' => 'No transactions yet.',
            'Date:' => 'Date:',
            'Product:' => 'Product:',
            'Qty:' => 'Qty:',
            'Return' => 'Return',
            'Scan QR to Pay' => 'Scan QR to Pay',
            'No QR code configured.' => 'No QR code configured.',
            'Scan QR Code to Pay' => 'Scan QR Code to Pay',
            'Pay' => 'Pay',
            'Cancel' => 'Cancel',
            'Calculator' => 'Calculator',
            'Clear' => 'Clear',
            'Close' => 'Close',
            'Shift Summary' => 'Shift Summary',
            'Close Shift' => 'Close Shift',
            'No products found matching your search criteria.' => 'No products found matching your search criteria.',
            'Out of stock!' => 'Out of stock!',
            'Stock limit reached. Added max available.' => 'Stock limit reached. Added max available.',
            'Adjusted to available stock.' => 'Adjusted to available stock.',
            'No stock available' => 'No stock available',
            'Partial increase due to stock limit.' => 'Partial increase due to stock limit.',
            'Payment successful' => 'Payment successful',
            'Payment failed' => 'Payment failed',
            'Request failed' => 'Request failed',
            'Shift opened successfully' => 'Shift opened successfully',
            'Failed to open shift: ' => 'Failed to open shift: ',
            'Failed to get summary' => 'Failed to get summary',
            'Item returned successfully' => 'Item returned successfully',
            'Return failed' => 'Return failed',
            'Are you sure you want to return this item? Stock will be restored.' => 'Are you sure you want to return this item? Stock will be restored.',
            'Point of Sale Receipt' => 'Point of Sale Receipt',
            'Items Purchased:' => 'Items Purchased:',
            'Total:' => 'Total:',
            'Thank you for your purchase!' => 'Thank you for your purchase!',
            'Please come again' => 'Please come again',
            'Error' => 'Error',
            'Starting Cash:' => 'Starting Cash:',
            'Total Sales:' => 'Total Sales:',
            'Total Spent:' => 'Total Spent:',
            'Net Cash:' => 'Net Cash:',
            'Transactions' => 'Transactions',
            'Shift closed successfully' => 'Shift closed successfully',
            'Failed to close shift: ' => 'Failed to close shift: ',
            'Starting Cash:' => 'Starting Cash:',
            'Total Sales:' => 'Total Sales:',
            'Total Spent:' => 'Total Spent:',
            'Print' => 'Print',
            'Pay' => 'Pay',
            'Clear' => 'Clear',
            'Close' => 'Close',
            'Filter Sale Reports' => 'Filter Sale Reports',
            'Start Date' => 'Start Date',
            'End Date' => 'End Date',
            'Filter' => 'Filter',
            'Total Sales Value' => 'Total Sales Value',
            'Total Items Sold' => 'Total Items Sold',
            'Sales Transactions' => 'Sales Transactions',
            'Date' => 'Date',
            'Product ID' => 'Product ID',
            'Quantity' => 'Quantity',
            'Price' => 'Price',
            'Total' => 'Total',
            'Seller' => 'Seller',
            'Sport Management' => 'Sport Management',
            'Back to Dashboard' => 'Back to Dashboard',
            'Tables (Football / Volleyball)' => 'Tables (Football / Volleyball)',
            'Add Table' => 'Add Table',
            'Sport' => 'Sport',
            'Football' => 'Football',
            'Volleyball' => 'Volleyball',
            'Name' => 'Name',
            'Minutes' => 'Minutes',
            'Reset' => 'Reset',
            'Tables List' => 'Tables List',
            'No tables yet.' => 'No tables yet.',
            'Minutes:' => 'Minutes:',
            'Booked by:' => 'Booked by:',
            'Start Booked' => 'Start Booked',
            'Stop' => 'Stop',
            'Stop Table' => 'Stop Table',
            'Start' => 'Start',
            'Edit' => 'Edit',
            'Delete' => 'Delete',
            'Delete this table?' => 'Delete this table?',
            'Stop this table?' => 'Stop this table?',
            'Inventory Management' => 'Inventory Management',
            'Manage Categories' => 'Manage Categories',
            'Search Products' => 'Search Products',
            'Filter by Category' => 'Filter by Category',
            'All Categories' => 'All Categories',
            'Clear' => 'Clear',
            'Products' => 'Products',
            'found' => 'found',
            'Image' => 'Image',
            'Product' => 'Product',
            'Category' => 'Category',
            'Stock' => 'Stock',
            'Price' => 'Price',
            'Discount' => 'Discount',
            'Status' => 'Status',
            'Actions' => 'Actions',
            'No Image' => 'No Image',
            'None' => 'None',
            'Active' => 'Active',
            'Inactive' => 'Inactive',
            'Delete this product?' => 'Delete this product?',
            'No products found.' => 'No products found.',
            'Overview' => 'Overview',
            'Stock Report' => 'Stock Report',
            'Total Stock Value' => 'Total Stock Value',
            'Total Items in Stock' => 'Total Items in Stock',
            'Filter Stock Reports' => 'Filter Stock Reports',
            'Low Stock Alert (Stock < 10)' => 'Low Stock Alert (Stock < 10)',
            'All products have sufficient stock.' => 'All products have sufficient stock.',
            'Stock: ' => 'Stock: ',
            'Low' => 'Low',
            'Value' => 'Value',
            'Manage Schedules' => 'Manage Schedules',
            'Booking Sport' => 'Booking Sport',
            'View Products' => 'View Products',
            'Add Product' => 'Add Product',
            'Add New Product' => 'Add New Product',
            'Product Name' => 'Product Name',
            'Stock Quantity' => 'Stock Quantity',
            'Category' => 'Category',
            'Price' => 'Price',
            'Discount (%)' => 'Discount (%)',
            'Status' => 'Status',
            'Upload Image' => 'Upload Image',
            'Image URL' => 'Image URL',
            'Select Category' => 'Select Category',
            'Categories' => 'Categories',
            'Add New Category' => 'Add New Category',
            'Back to Inventory' => 'Back to Inventory',
            'Existing Categories' => 'Existing Categories',
            'Description' => 'Description',
            'Are you sure?' => 'Are you sure?',
            'Category Name' => 'Category Name',
            'Add Category' => 'Add Category',
            'Reports' => 'Reports',
            'Sale Report' => 'Sale Report',
            'Combined Sales Report' => 'Combined Sales Report',
            'Sales Transaction' => 'Sales Transaction',
            'Invoice' => 'Invoice',
            'Sales Transactions' => 'Sales Transactions',
            'ID' => 'ID',
            'Date' => 'Date',
            'Product ID' => 'Product ID',
            'Quantity' => 'Quantity',
            'Price' => 'Price',
            'Total' => 'Total',
            'Seller' => 'Seller',
            'Invoices' => 'Invoices',
            'Invoice - ' => 'Invoice - ',
            'Total Items: ' => 'Total Items: ',
            'Total Amount: ' => 'Total Amount: ',
            'View Details' => 'View Details',
            'Open Session for Sports Table' => 'Open Session for Sports Table',
            'Open Session' => 'Open Session',
            'Select Sport' => 'Select Sport',
            'Select Opener' => 'Select Opener',
            'Choose an opener...' => 'Choose an opener...',
            'Current Session' => 'Current Session',
            'Sport:' => 'Sport:',
            'Opened by:' => 'Opened by:',
            'Opened at:' => 'Opened at:',
            'Close Session' => 'Close Session',
            'Close this session?' => 'Close this session?',
            'Shift Report' => 'Shift Report',
            'Book Table' => 'Book Table',
            'Start Time' => 'Start Time',
            'Stop Time' => 'Stop Time',
            'Shift ID' => 'Shift ID',
            'Shifts' => 'Shifts',
            'Sports Shifts Management' => 'Sports Shifts Management',
            'Add New Shift' => 'Add New Shift',
            'Shift Name' => 'Shift Name',
            'Table Type' => 'Table Type',
            'Day Type' => 'Day Type',
            'Table Prices' => 'Table Prices',
            'Close Shift' => 'Close Shift',
            'Closing this shift will stop all running tables, record their sales, and archive them so they are not visible in future shifts. The data will remain in the database.' => 'Closing this shift will stop all running tables, record their sales, and archive them so they are not visible in future shifts. The data will remain in the database.',
            'Close Shift and Archive Tables' => 'Close Shift and Archive Tables',
        ],
        'km' => [
            'Dashboard' => 'ផ្ទាំងគ្រប់គ្រង',
            'Booking Sport' => 'ការកក់កីឡា',
            'Book Table (Mobile)' => 'កក់តុ (ទូរស័ព្ទ)',
            'Inventory' => 'ស្តុកទំនិញ',
            'POS' => 'POS',
            'Sale' => 'ការលក់',
            'Settings' => 'ការកំណត់',
            'Users' => 'អ្នកប្រើ',
            'Logged in as' => 'ចូលជា',
            'Profile' => 'ប្រវត្តិរូប',
            'Logout' => 'ចាកចេញ',
            'System Settings' => 'ការកំណត់ប្រព័ន្ធ',
            'Back to Dashboard' => 'ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង',
            'General' => 'ទូទៅ',
            'Currency' => 'រូបិយប័ណ្ណ',
            'Booking' => 'ការកក់',
            'Payment' => 'ការទូទាត់',
            'Payment failed' => 'ការទូទាត់បរាជ័យ',
            'Site Name' => 'ឈ្មោះគេហទំព័រ',
            'Admin Email' => 'អ៊ីមែលអ្នកគ្រប់គ្រង',
            'Language' => 'ភាសា',
            'Upload Logo' => 'ផ្ទុកឡូហ្គោ',
            'Current Logo' => 'ឡូហ្គោបច្ចុប្បន្ន',
            'No logo uploaded yet.' => 'មិនទាន់មានឡូហ្គោផ្ទុកនៅឡើយទេ។',
            'Save Settings' => 'រក្សាការកំណត់',
            'Reset' => 'កំណត់ឡើងវិញ',
            'Exchange Rate (1 USD = X Riel)' => 'អត្រាប្តូរប្រាក់ (1 USD = X រៀល)',
            'Booking Price Currency' => 'រូបិយប័ណ្ណតម្លៃការកក់',
            'Table Booking Price per Minute' => 'តម្លៃការកក់តុក្នុងមួយនាទី',
            'Table Booking Price per Hour' => 'តម្លៃការកក់តុក្នុងមួយម៉ោង',
            'Upload QR Code for Payment' => 'ផ្ទុកកូដ QR សម្រាប់ការទូទាត់',
            'Current QR Code' => 'កូដ QR បច្ចុប្បន្ន',
            'No QR code uploaded yet.' => 'មិនទាន់មានកូដ QR ផ្ទុកនៅឡើយទេ។',
            'Crop the image:' => 'កាត់រូបភាព:',
            'Crop & Save' => 'កាត់ និងរក្សា',
            'Cancel' => 'បោះបង់',
            'User Management' => 'ការគ្រប់គ្រងអ្នកប្រើ',
            'Create New User' => 'បង្កើតអ្នកប្រើថ្មី',
            'Username' => 'ឈ្មោះអ្នកប្រើ',
            'Role' => 'តួនាទី',
            'Status' => 'ស្ថានភាព',
            'Created' => 'បានបង្កើត',
            'Actions' => 'សកម្មភាព',
            'Active' => 'សកម្ម',
            'Inactive' => 'អសកម្ម',
            'Edit' => 'កែសម្រួល',
            'Deactivate' => 'ធ្វើឱ្យអសកម្ម',
            'Activate' => 'ធ្វើឱ្យសកម្ម',
            'Delete' => 'លុប',
            'Help & Info' => 'ជំនួយ និងព័ត៌មាន',
            'Sport Management Dashboard' => 'ផ្ទាំងគ្រប់គ្រងកីឡា',
            'Overview of system status and quick actions' => 'ទិដ្ឋភាពទូទៅនៃស្ថានភាពប្រព័ន្ធ និងសកម្មភាពរហ័ស',
            'New Sale' => 'ការលក់ថ្មី',
            'Manage Inventory' => 'គ្រប់គ្រងសារពើភ័ណ្ឌ',
            'Products' => 'ផលិតផល',
            'Events' => 'ព្រឹត្តិការណ៍',
            'Today\'s Sales' => 'ការលក់ថ្ងៃនេះ',
            'Recent Activity' => 'សកម្មភាពថ្មីៗ',
            'No recent activity.' => 'មិនមានសកម្មភាពថ្មីៗទេ។',
            'Quick Actions' => 'សកម្មភាពរហ័ស',
            'View Inventory' => 'មើលសារពើភ័ណ្ឌ',
            'Manage Schedules' => 'គ្រប់គ្រងកាលវិភាគ',
            'Table List' => 'បញ្ចីតារាង',
            'Open POS' => 'បើក POS',
            'Open Shift' => 'បើកវេន',
            'Select Cashier' => 'ជ្រើសអ្នកគិតលុយ',
            'Starting Cash' => 'លុយចាប់ផ្ដើម',
            'Choose a cashier...' => 'ជ្រើសអ្នកគិតលុយ...',
            'POS - Point of Sale' => 'POS - កន្លែងលក់',
            'Close Shift' => 'បិទវេន',
            'Open Display Window' => 'បើកបង្ហាញផ្ទាំង',
            'Back to Dashboard' => 'ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង',
            'Products' => 'ផលិតផល',
            'Search:' => 'ស្វែងរក:',
            'Card Size:' => 'ទំហំកាត:',
            'Small' => 'តូច',
            'Medium' => 'មធ្យម',
            'Large' => 'ធំ',
            'All' => 'ទាំងអស់',
            'Stock:' => 'ស្តុក:',
            'Calculator' => 'ម៉ាស៊ីនគិតលេខ',
            'Cart' => 'រទេះ',
            'Cart is empty.' => 'រទេះទទេ។',
            'Total Items' => 'ចំនួនសរុប',
            'Items:' => 'ធាតុ:',
            'PAY' => 'បង់',
            'Clear Cart' => 'សម្អាតរទេះ',
            'Recent Transactions' => 'ប្រតិបត្តិការថ្មីៗ',
            'No transactions yet.' => 'មិនទាន់មានប្រតិបត្តិការនៅឡើយទេ។',
            'Date:' => 'កាលបរិច្ឆេទ:',
            'Product:' => 'ផលិតផល:',
            'Qty:' => 'ចំនួន:',
            'Return' => 'ត្រឡប់',
            'Scan QR to Pay' => 'ស្កេន QR ដើម្បីបង់',
            'No QR code configured.' => 'មិនទាន់កំណត់ QR code នៅឡើយទេ។',
            'Scan QR Code to Pay' => 'ស្កេន QR Code ដើម្បីបង់',
            'Pay' => 'បង់',
            'Cancel' => 'បោះបង់',
            'Calculator' => 'ម៉ាស៊ីនគិតលេខ',
            'Clear' => 'សម្អាត',
            'Close' => 'បិទ',
            'Shift Summary' => 'សង្ខេបវេន',
            'Close Shift' => 'បិទវេន',
            'No products found matching your search criteria.' => 'មិនមានផលិតផលដែលត្រូវគ្នានឹងលក្ខណៈស្វែងរករបស់អ្នកទេ។',
            'Out of stock!' => 'អស់ស្តុក!',
            'Stock limit reached. Added max available.' => 'ដល់ដែនកំណត់ស្តុក។ បានបន្ថែមចំនួនអតិបរមាដែលមាន។',
            'Adjusted to available stock.' => 'បានកែតាមស្តុកដែលមាន។',
            'No stock available' => 'មិនមានស្តុកទេ',
            'Partial increase due to stock limit.' => 'ការកើនឡើងដោយផ្នែកដោយសារដែនកំណត់ស្តុក។',
            'Payment successful' => 'ការទូទាត់ជោគជ័យ',
            'Payment failed' => 'ការទូទាត់បរាជ័យ',
            'Request failed' => 'សំណើបរាជ័យ',
            'Shift opened successfully' => 'បើកវេនជោគជ័យ',
            'Failed to open shift: ' => 'បរាជ័យក្នុងការបើកវេន: ',
            'Failed to get summary' => 'បរាជ័យក្នុងការទទួលសង្ខេប',
            'Item returned successfully' => 'ត្រឡប់ធាតុជោគជ័យ',
            'Return failed' => 'ត្រឡប់បរាជ័យ',
            'Are you sure you want to return this item? Stock will be restored.' => 'តើអ្នកប្រាកដថាចង់ត្រឡប់ធាតុនេះទេ? ស្តុកនឹងត្រូវបានស្ដារឡើងវិញ។',
            'Point of Sale Receipt' => 'វិក្កយបត្រកន្លែងលក់',
            'Items Purchased:' => 'ធាតុដែលបានទិញ:',
            'Total:' => 'សរុប:',
            'Thank you for your purchase!' => 'សូមអរគុណសម្រាប់ការទិញ!',
            'Please come again' => 'សូមមកម្ដងទៀត',
            'Error' => 'កំហុស',
            'Starting Cash:' => 'លុយចាប់ផ្ដើម:',
            'Total Sales:' => 'ការលក់សរុប:',
            'Total Spent:' => 'ចំណាយសរុប:',
            'Net Cash:' => 'លុយសុទ្ធ:',
            'Transactions' => 'ប្រតិបត្តិការ',
            'Shift closed successfully' => 'បិទវេនជោគជ័យ',
            'Failed to close shift: ' => 'បរាជ័យក្នុងការបិទវេន: ',
            'Starting Cash:' => 'លុយចាប់ផ្ដើម:',
            'Total Sales:' => 'ការលក់សរុប:',
            'Total Spent:' => 'ចំណាយសរុប:',
            'Print' => 'បោះពុម្ព',
            'Pay' => 'បង់',
            'Clear' => 'សម្អាត',
            'Close' => 'បិទ',
            'Filter Sale Reports' => 'ត្រងរបាយការណ៍លក់',
            'Start Date' => 'កាលបរិច្ឆេទចាប់ផ្ដើម',
            'End Date' => 'កាលបរិច្ឆេទបញ្ចប់',
            'Filter' => 'ត្រង',
            'Total Sales Value' => 'តម្លៃលក់សរុប',
            'Total Items Sold' => 'ចំនួនសរុប',
            'Sales Transactions' => 'ប្រតិបត្តិការលក់',
            'Date' => 'កាលបរិច្ឆេទ',
            'Product ID' => 'លេខសម្គាល់ផលិតផល',
            'Quantity' => 'បរិមាណ',
            'Price' => 'តម្លៃ',
            'Total' => 'សរុប',
            'Seller' => 'អ្នកលក់',
            'Sport Management' => 'ការគ្រប់គ្រងកីឡា',
            'Back to Dashboard' => 'ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង',
            'Tables (Football / Volleyball)' => 'កីឡា (បាល់ទាត់ / បាល់ទះ)',
            'Add Table' => 'បន្ថែមតារាង',
            'Sport' => 'កីឡា',
            'Football' => 'បាល់ទាត់',
            'Volleyball' => 'បាល់ទះ',
            'Name' => 'ឈ្មោះ',
            'Minutes' => 'នាទី',
            'Reset' => 'កំណត់ឡើងវិញ',
            'Tables List' => 'បញ្ជីតារាង',
            'No tables yet.' => 'មិនទាន់មានតុទេ។',
            'Minutes:' => 'នាទី:',
            'Booked by:' => 'បានកក់ដោយ:',
            'Start Booked' => 'ចាប់ផ្ដើមកក់',
            'Stop' => 'ឈប់',
            'Stop Table' => 'បញ្ចប់តារាង',
            'Start' => 'ចាប់ផ្ដើម',
            'Edit' => 'កែសម្រួល',
            'Delete' => 'លុប',
            'Delete this table?' => 'លុបតុនេះ?',
            'Stop this table?' => 'បញ្ចប់តុនេះ?',
            'Inventory Management' => 'ការគ្រប់គ្រងស្តុកទំ​និញ',
            'Manage Categories' => 'គ្រប់គ្រងប្រភេទ',
            'Search Products' => 'ស្វែងរកផលិតផល',
            'Filter by Category' => 'ត្រងតាមប្រភេទ',
            'All Categories' => 'ប្រភេទទាំងអស់',
            'Clear' => 'សម្អាត',
            'Products' => 'ផលិតផល',
            'found' => 'បានរកឃើញ',
            'Image' => 'រូបភាព',
            'Product' => 'ផលិតផល',
            'Category' => 'ប្រភេទ',
            'Stock' => 'ស្តុក',
            'Price' => 'តម្លៃ',
            'Discount' => 'បញ្ចុះតម្លៃ',
            'Status' => 'ស្ថានភាព',
            'Actions' => 'សកម្មភាព',
            'No Image' => 'មិនមានរូបភាព',
            'None' => 'គ្មាន',
            'Active' => 'សកម្ម',
            'Inactive' => 'អសកម្ម',
            'Delete this product?' => 'លុបផលិតផលនេះ?',
            'No products found.' => 'មិនមានផលិតផលបានរកឃើញទេ។',
            'Overview' => 'ទិដ្ឋភាពទូទៅ',
            'Stock Report' => 'របាយការណ៍ស្តុក',
            'Total Stock Value' => 'តម្លៃស្តុកសរុប',
            'Total Items in Stock' => 'ចំនួនធាតុក្នុងស្តុក',
            'Filter Stock Reports' => 'ត្រងរបាយការណ៍ស្តុក',
            'Low Stock Alert (Stock < 10)' => 'ការព្រមានស្តុកទាប (ស្តុក < 10)',
            'All products have sufficient stock.' => 'ផលិតផលទាំងអស់មានស្តុកគ្រប់គ្រាន់។',
            'Stock: ' => 'ស្តុក: ',
            'Low' => 'ទាប',
            'Value' => 'តម្លៃ',
            'Manage Schedules' => 'គ្រប់គ្រងកាលវិភាគ',
            'Booking Sport' => 'កក់តារាង',
            'View Products' => 'មើលផលិតផល',
            'Add Product' => 'បន្ថែមផលិតផល',
            'Add New Product' => 'បន្ថែមផលិតផលថ្មី',
            'Product Name' => 'ឈ្មោះផលិតផល',
            'Stock Quantity' => 'ចំនួនស្តុក',
            'Category' => 'ប្រភេទ',
            'Price' => 'តម្លៃ',
            'Discount (%)' => 'បញ្ចុះតម្លៃ (%)',
            'Status' => 'ស្ថានភាព',
            'Upload Image' => 'ផ្ទុករូបភាព',
            'Image URL' => 'URL រូបភាព',
            'Select Category' => 'ជ្រើសប្រភេទ',
            'Categories' => 'ប្រភេទ',
            'Add New Category' => 'បន្ថែមប្រភេទថ្មី',
            'Back to Inventory' => 'ត្រឡប់ទៅសារពើភ័ណ្ឌ',
            'Existing Categories' => 'ប្រភេទដែលមាន',
            'Description' => 'ការពិពណ៌នា',
            'Are you sure?' => 'តើអ្នកប្រាកដទេ?',
            'Category Name' => 'ឈ្មោះប្រភេទ',
            'Add Category' => 'បន្ថែមប្រភេទ',
            'Reports' => 'របាយការណ៍',
            'Sale Report' => 'របាយការណ៍លក់',
            'Combined Sales Report' => 'របាយការណ៍លក់ (ពេញ)',
            'Sales Transaction' => 'ប្រតិបត្តិការលក់',
            'Invoice' => 'វិក្កយបត្រ',
            'Sales Transactions' => 'ប្រតិបត្តិការលក់',
            'ID' => 'លេខសម្គាល់',
            'Date' => 'កាលបរិច្ឆេទ',
            'Product ID' => 'លេខសម្គាល់ផលិតផល',
            'Quantity' => 'បរិមាណ',
            'Price' => 'តម្លៃ',
            'Total' => 'សរុប',
            'Seller' => 'អ្នកលក់',
            'Invoices' => 'វិក្កយបត្រ',
            'Invoice - ' => 'វិក្កយបត្រ - ',
            'Total Items: ' => 'ចំនួនធាតុសរុប: ',
            'Total Amount: ' => 'ចំនួនទឹកប្រាក់សរុប: ',
            'View Details' => 'មើលព័ត៌មានលម្អិត',
            'Open Session for Sports Table' => 'បើកវគ្គសម្រាប់តារាងកីឡា',
            'Open Session' => 'បើកវគ្គ',
            'Select Sport' => 'ជ្រើសកីឡា',
            'Select Opener' => 'ជ្រើសអ្នកបើក',
            'Choose an opener...' => 'ជ្រើសអ្នកបើក...',
            'Current Session' => 'វគ្គបច្ចុប្បន្ន',
            'Sport:' => 'កីឡា:',
            'Opened by:' => 'បើកដោយ:',
            'Opened at:' => 'បើកនៅ:',
            'Close Session' => 'បិទវគ្គ',
            'Close this session?' => 'បិទវគ្គនេះ?',
            'Shift Report' => 'របាយការណ៍វគ្គ',
            'Book Table' => 'កក់តារាង',
            'Start Time' => 'Start Time',
            'Stop Time' => 'ពេលវេលាឈប់',
            'Shift ID' => 'លេខសម្គាល់វគ្គ',
            'Shifts' => 'វេន',
            'Sports Shifts Management' => 'ការគ្រប់គ្រងវេនកីឡា',
            'Add New Shift' => 'បន្ថែមវេនថ្មី',
            'Shift Name' => 'ឈ្មោះវេន',
            'Table Type' => 'ប្រភេទតារាង',
            'Day Type' => 'ប្រភេទថ្ងៃ',
            'Table Prices' => 'តម្លៃតារាង',
            'Close Shift' => 'បិទវេន',
            'Closing this shift will stop all running tables, record their sales, and archive them so they are not visible in future shifts. The data will remain in the database.' => 'ការបិទវេននេះនឹងបញ្ចប់តារាងទាំងអស់ដែលកំពុងដំណើរការ កត់ត្រាការលក់របស់ពួកវា និងទុកពួកវានៅក្នុងបណ្ណសារ ដើម្បីមិនឱ្យឃើញក្នុងវេនអនាគតទេ។ ទិន្នន័យនឹងនៅសល់ក្នុងមូលដ្ឋានទិន្នន័យ។',
            'Close Shift and Archive Tables' => 'បិទវេន និងទុកតារាងក្នុងបណ្ណសារ',
            'Shift Close Receipt' => 'វិក្កយបត្របិទវេន',
        ],
    ];
    return $translations[$lang][$key] ?? $key;
}
/**
 * Normalize and format stored datetimes that use the legacy placeholder date `2000-01-01`.
 * If the stored datetime has year 2000, replace the date part with `$preferDate` (Y-m-d)
 * or with today's date if not provided. Returns a formatted string using `$format`.
 */
function formatDisplayDateTime($storedDatetime, $preferDate = null, $format = 'd-m-Y h:i A') {
    if (empty($storedDatetime)) return '';
    $ts = strtotime($storedDatetime);
    if ($ts === false) return $storedDatetime;
    $year = date('Y', $ts);
    if ($year == '2000') {
        // use preferDate (Y-m-d) or today
        $datePart = $preferDate ? date('Y-m-d', strtotime($preferDate)) : date('Y-m-d');
        $timePart = date('H:i:s', $ts);
        $combined = $datePart . ' ' . $timePart;
        $ts = strtotime($combined);
    }
    return date($format, $ts);
}
$currentAction = $_GET['action'] ?? 'dashboard';
$isDisplay = isset($_GET['display']);

// Load categories for the add product sidebar
$categories = [];
if (file_exists(__DIR__ . '/../models/Category.php')) {
    require_once __DIR__ . '/../models/Category.php';
    $categoryModel = new Category();
    $categories = $categoryModel->getAll();
}

// Calculate low stock count
$lowStockCount = 0;
if (file_exists(__DIR__ . '/../models/Product.php')) {
    require_once __DIR__ . '/../models/Product.php';
    $productModel = new Product();
    $products = $productModel->getAll();
    foreach ($products as $product) {
        if (intval($product['stock']) < 10) {
            $lowStockCount++;
        }
    }
}

// Calculate booked tables count
$bookedCount = 0;
if (file_exists(__DIR__ . '/../models/GameTable.php')) {
    require_once __DIR__ . '/../models/GameTable.php';
    $tableModel = new GameTable();
    $tables = $tableModel->getAll();
    foreach ($tables as $table) {
        if ($table['status'] === 'booked') {
            $bookedCount++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3498db">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Happy Sport">
    <link rel="apple-touch-icon" href="https://i.ibb.co/qLTQ0V5y/image.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Mona+Sans:ital,wght@0,200..900;1,200..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@100..700&display=swap" rel="stylesheet">
    <link rel="manifest" href="/manifest.php">
    <title><?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management Dashboard'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <link rel="icon" href="https://i.ibb.co/qLTQ0V5y/image.png">
    <style>
        body {
            font-family: 'Kantumruy Pro', 'Mona Sans', sans-serif;
        }
        @media (max-width: 767px) {
            body {
                margin-left: 0 !important;
                padding-bottom: 80px; /* Space for bottom nav */
                font-size: 14px; /* Smaller font for mobile */
            }
            h1 {
                font-size: 1.8em; /* Smaller headings */
            }
            h2 {
                font-size: 1.5em;
            }
            h3 {
                font-size: 1.3em;
            }
            button, input, select, textarea {
                font-size: 14px;
            }
            .card h3 {
                font-size: 1.1em;
            }
            .btn {
                font-size: 14px;
                padding: 10px 20px;
            }
            table th, table td {
                font-size: 13px;
                padding: 10px;
            }
        }
        /* Sidebar responsive improvements */
        @media (max-height: 600px) {
            #main-sidebar {
                padding-bottom: 100px; /* Extra space for small screens */
            }
            .sidebar-nav {
                padding-top: 1rem;
                padding-bottom: 1rem;
            }
            .sidebar-nav li {
                margin: 0.25rem 1rem;
            }
        }
        @media (max-height: 500px) {
            #main-sidebar {
                padding-bottom: 120px;
            }
            .sidebar-nav {
                padding-top: 0.5rem;
                padding-bottom: 0.5rem;
            }
            .sidebar-nav li a {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }
            .sidebar-nav li .sub-menu li a {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
            }
        }
        @media (max-width: 768px) and (max-height: 600px) {
            #main-sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                overflow-y: auto;
                z-index: 1000;
            }
        }
        /* Hide sidebar on very small screens to avoid conflicts with bottom nav */
        @media (max-width: 640px) and (max-height: 500px) {
            #main-sidebar {
                display: none !important;
            }
        }
        /* Custom scrollbar for sidebar */
        #main-sidebar::-webkit-scrollbar {
            width: 6px;
        }
        #main-sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
        }
        #main-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }
        #main-sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        .sortable-placeholder {
            background: rgba(255,255,255,0.2);
            border: 2px dashed #fff;
            height: 60px;
            margin: 8px 16px;
            border-radius: 12px;
        }
    </style>
</head>
<body class="<?php echo $isDisplay ? 'bg-white' : 'bg-gradient-to-br from-blue-50 to-indigo-50'; ?> text-gray-800">
</head>
    <aside id="main-sidebar" class="sidebar fixed left-0 top-0 h-screen w-72 bg-gradient-to-b from-indigo-800 to-indigo-900 text-white flex flex-col shadow-2xl z-50 transition-all duration-200 transform hidden md:flex md:translate-x-0 border-b-2 border-indigo-600 overflow-y-auto">
        <div class="sidebar-header">
            <h2 class="flex items-center justify-between gap-3 text-indigo-100 text-xl font-medium px-4 py-6">
                <?php
                // Fetch logo from DB (Setting model)
                $imgSrc = null;
                if (!class_exists('Setting')) {
                    if (file_exists(__DIR__ . '/../models/Setting.php')) {
                        require_once __DIR__ . '/../models/Setting.php';
                    }
                }
                if (class_exists('Setting')) {
                    $settingModel = new Setting();
                    $logo = $settingModel->getLogo();
                    if ($logo && !empty($logo['data'])) {
                        $imgSrc = 'data:' . ($logo['mime'] ?? 'image/png') . ';base64,' . base64_encode($logo['data']);
                    }
                }
                ?>
                <div class="flex items-center gap-3">
                    <?php if ($imgSrc): ?>
                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="Logo" class="w-12 h-12 object-cover rounded-lg shadow-lg">
                    <?php else: ?>
                        <i class="fas fa-futbol text-3xl mr-2"></i>
                    <?php endif; ?>
                        <?php
                        // Load exchange rate setting (1 USD = X Riel)
                        $exchangeRate = null;
                        if (class_exists('Setting')) {
                            try {
                                $exchangeRate = $settingModel->getValue('exchange_rate');
                            } catch (Throwable $e) {
                                $exchangeRate = null;
                            }
                        }
                        if (empty($exchangeRate)) {
                            $exchangeRate = $_SESSION['exchange_rate'] ?? '4000';
                        }
                        $_SESSION['exchange_rate'] = $exchangeRate;
                        ?>
                    <span class="sidebar-label text-lg"><?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management'); ?></span>
                </div>
            </h2>
            <style>
                .Line-header {
                    margin: 8px 16px;
                    border: 1px solid #fff;
                    max-width: calc(100% - 32px);
                    width: auto;
                    display: block;
             
                }
            </style>
            <hr class="Line-header">
        </div>
        <nav class="flex-1"><ul id="sortable-nav" class="sidebar-nav flex flex-col py-8 list-none">
            <?php
            $userPerms = $_SESSION['user']['sidebar_permissions'] ?? [];
            $isSuper = $_SESSION['user']['role'] === 'super_admin';
            ?>
            <li class="sortable-item" data-action="dashboard"><?php if ($isSuper || in_array('dashboard', $userPerms)): ?>
            <a href="?action=dashboard" class="block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg <?php echo ($currentAction=='dashboard') ? 'bg-indigo-700 shadow-lg' : ''; ?>" data-action="dashboard"><i class="fas fa-tachometer-alt mr-3"></i> <span class="sidebar-label"><?php echo __('Dashboard'); ?></span></a>
                
            <?php endif; ?></li>
            <li class="sortable-item" data-action="booking"><?php if ($isSuper || in_array('schedule', $userPerms)): ?>
            <div class="dropdown">
                <a href="#" class="dropdown-toggle flex justify-between items-center block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg" onclick="toggleDropdown(event, 'booking-dropdown'); return false;">
                    <span><i class="fas fa-calendar mr-3"></i> <span class="sidebar-label"><?php echo __('Booking Sport'); ?></span></span>
                    <?php if ($bookedCount > 0): ?>
                        <span class="bg-yellow-500 text-white text-xs font-bold px-2 py-1 rounded-full ml-2"><?php echo $bookedCount; ?></span>
                    <?php endif; ?>
                    <i class="fa-solid fa-circle-chevron-down"></i>
                </a>
                <ul class="sub-menu <?php echo (in_array($currentAction, ['schedule', 'shift_report', 'table_list', 'shift_close_receipt'])) ? 'pl-8' : 'hidden pl-8'; ?>" id="booking-dropdown">
                    <li><a href="?action=schedule" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='schedule') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="schedule"><i class="fas fa-calendar mr-2"></i> <span class="sidebar-label"><?php echo __('Manage Schedules'); ?></span></a></li>
                    <li><a href="?action=table_list" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='table_list') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="table_list"><i class="fas fa-list mr-2"></i> <span class="sidebar-label"><?php echo __('Table List'); ?></span></a></li>
                    <li><a href="?action=shift_report" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='shift_report') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="shift_report"><i class="fas fa-chart-line mr-2"></i> <span class="sidebar-label"><?php echo __('Shift Report'); ?></span></a></li>
                    <li><a href="?action=shift_close_receipt" target="_blank" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='shift_close_receipt') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="shift_close_receipt"><i class="fas fa-receipt mr-2"></i> <span class="sidebar-label"><?php echo __('Shift Close Receipt'); ?></span></a></li>
                </ul>
            </div>
            <?php endif; ?></li>
            <li class="sortable-item" data-action="book_table"><?php if ($isSuper || in_array('book_table', $userPerms)): ?>
            <a href="?action=book_table" class="block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg <?php echo ($currentAction=='book_table') ? 'bg-indigo-700 shadow-lg' : ''; ?>" data-action="book_table"><i class="fas fa-mobile-alt mr-3"></i> <span class="sidebar-label"><?php echo __('Book Table (Mobile)'); ?></span></a>
            <?php endif; ?></li>
            <li class="sortable-item" data-action="inventory"><?php if ($isSuper || in_array('inventory', $userPerms)): ?>
            <div class="dropdown">
                <a href="#" class="dropdown-toggle flex justify-between items-center block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg" onclick="toggleDropdown(event, 'inventory-dropdown'); return false;">
                    <span><i class="fas fa-boxes mr-3"></i> <span class="sidebar-label"><?php echo __('Inventory'); ?></span></span>
                    <?php if ($lowStockCount > 0): ?>
                        <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full ml-2"><?php echo $lowStockCount; ?></span>
                    <?php endif; ?>
                    <i class="fa-solid fa-circle-chevron-down"></i>
                </a>
                <ul class="sub-menu <?php echo (in_array($currentAction, ['inventory', 'categories', 'report'])) ? 'pl-8' : 'hidden pl-8'; ?>" id="inventory-dropdown">
                    <li><a href="?action=inventory" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='inventory') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="inventory"><i class="fas fa-list mr-2"></i> <span class="sidebar-label"><?php echo __('View Products'); ?></span></a></li>
                    <li><a id="add-product-panel-btn" href="#" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors"><i class="fas fa-plus mr-2"></i> <span class="sidebar-label"><?php echo __('Add Product'); ?></span></a></li>
                    <li><a href="?action=categories" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='categories') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="categories"><i class="fas fa-tags mr-2"></i> <span class="sidebar-label"><?php echo __('Categories'); ?></span></a></li>
                    <li>
                        <a href="?action=report" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='report') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="report">
                            <i class="fas fa-chart-bar mr-2"></i>
                            <span class="sidebar-label"><?php echo __('Reports'); ?></span>
                            <?php if (isset($lowStockCount) && $lowStockCount > 0): ?>
                                <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full ml-2"><?php echo $lowStockCount; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
            </div>
            <?php endif; ?></li>
            <li class="sortable-item" data-action="pos"><?php if ($isSuper || in_array('pos', $userPerms)): ?>
            <a href="?action=pos" class="block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-semibold hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg <?php echo ($currentAction=='pos') ? 'bg-indigo-700 shadow-lg' : ''; ?>" data-action="pos"><i class="fas fa-cash-register mr-3"></i> <span class="sidebar-label"><?php echo __('POS'); ?></span></a>
            <?php endif; ?></li>
            <li class="sortable-item" data-action="sale"><?php if ($isSuper || in_array('sale', $userPerms)): ?>
            <div class="dropdown">
                <a href="#" class="dropdown-toggle flex justify-between items-center block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg" onclick="toggleDropdown(event, 'sale-dropdown'); return false;">
                    <span><i class="fas fa-shopping-cart mr-3"></i> <span class="sidebar-label"><?php echo __('Sale'); ?></span></span>
                    <i class="fa-solid fa-circle-chevron-down"></i>
                </a>
                <ul class="sub-menu <?php echo (in_array($currentAction, ['sale_report', 'sales_transaction', 'invoice'])) ? 'pl-8' : 'hidden pl-8'; ?>" id="sale-dropdown">
                    <li><a href="?action=sale_report" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='sale_report') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="sale_report"><i class="fas fa-chart-line mr-2"></i> <span class="sidebar-label"><?php echo __('Sale Report'); ?></span></a></li>
                    <li><a href="?action=sales_transaction" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='sales_transaction') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="sales_transaction"><i class="fas fa-list mr-2"></i> <span class="sidebar-label"><?php echo __('Sales Transaction'); ?></span></a></li>
                    <li><a href="?action=invoice" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='invoice') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="invoice"><i class="fas fa-file-invoice mr-2"></i> <span class="sidebar-label"><?php echo __('Invoice'); ?></span></a></li>
                    <li><a href="?action=sales_report_full" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='sales_report_full') ? 'bg-indigo-700 text-white' : ''; ?>" data-action="sales_report_full"><i class="fas fa-file-alt mr-2"></i> <span class="sidebar-label"><?php echo __('Combined Sales Report'); ?></span></a></li>
                </ul>
            </div>
            <?php endif; ?></li>
            <li class="sortable-item" data-action="settings"><?php if ($isSuper || in_array('settings', $userPerms)): ?>
            <a href="?action=settings" class="block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg <?php echo ($currentAction=='settings') ? 'bg-indigo-700 shadow-lg' : ''; ?>" data-action="settings"><i class="fas fa-cog mr-3"></i> <span class="sidebar-label"><?php echo __('Settings'); ?></span></a>
            <?php endif; ?></li>
            <li class="sortable-item" data-action="users"><?php if ($isSuper || in_array('users', $userPerms)): ?>
            <a href="?action=users" class="block text-lg text-white px-6 py-4 mx-4 my-2 rounded-xl font-normal hover:bg-indigo-700 transition-all duration-300 transform hover:translate-x-1 hover:shadow-lg <?php echo ($currentAction=='users') ? 'bg-indigo-700 shadow-lg' : ''; ?>" data-action="users"><i class="fas fa-users mr-3"></i> <span class="sidebar-label"><?php echo __('Users'); ?></span></a>
            <?php endif; ?></li>
        </ul></nav>
        <div class="px-4 pb-4 border-t border-indigo-400 pt-4 mt-4 bg-indigo-800 bg-opacity-50 rounded-lg mx-4">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center text-indigo-100 text-sm font-medium">
                    <i class="fas fa-user-circle mr-2 text-lg"></i>
                    <span><?php echo __('Logged in as'); ?> <?php echo htmlspecialchars($_SESSION['user']['username']); ?> (<?php echo htmlspecialchars($_SESSION['user']['role']); ?>)</span>
                </div>
                <div class="flex space-x-2">
                    <a href="?action=settings" class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1 rounded-md transition-colors" title="<?php echo __('Profile'); ?>">
                        <i class="fas fa-user"></i>
                    </a>
                    <a href="?action=logout" class="inline-block bg-red-600 hover:bg-red-700 text-white text-xs px-3 py-1 rounded-md transition-colors" title="<?php echo __('Logout'); ?>">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </aside>
    <!-- Mobile Bottom Navigation -->
    <div id="mobile-nav" class="fixed bottom-0 left-0 right-0 bg-gradient-to-r from-indigo-800 to-indigo-900 text-white flex justify-around items-center py-3 px-2 md:hidden z-50 shadow-2xl border-t border-indigo-600">
        <?php if ($isSuper || in_array('dashboard', $userPerms)): ?>
        <a href="?action=dashboard" class="flex flex-col items-center py-1 px-2 text-center <?php echo ($currentAction=='dashboard') ? 'text-yellow-300' : 'text-white'; ?> hover:text-yellow-300 transition-colors">
            <i class="fas fa-tachometer-alt text-lg mb-1"></i>
            <span class="text-xs"><?php echo __('Dashboard'); ?></span>
        </a>
        <?php endif; ?>
        <?php if ($isSuper || in_array('schedule', $userPerms)): ?>
        <button onclick="toggleMobileSubmenu('booking-submenu')" class="flex flex-col items-center py-1 px-2 text-center <?php echo (in_array($currentAction, ['schedule', 'table_list'])) ? 'text-yellow-300' : 'text-white'; ?> hover:text-yellow-300 transition-colors bg-transparent border-none">
            <i class="fas fa-calendar text-lg mb-1"></i>
            <span class="text-xs"><?php echo __('Booking Sport'); ?></span>
        </button>
        <?php endif; ?>
        <?php if ($isSuper || in_array('inventory', $userPerms)): ?>
        <button onclick="toggleMobileSubmenu('inventory-submenu')" class="flex flex-col items-center py-1 px-2 text-center <?php echo (in_array($currentAction, ['inventory', 'categories', 'report'])) ? 'text-yellow-300' : 'text-white'; ?> hover:text-yellow-300 transition-colors bg-transparent border-none">
            <i class="fas fa-boxes text-lg mb-1"></i>
            <span class="text-xs"><?php echo __('Inventory'); ?></span>
        </button>
        <?php endif; ?>
        <?php if ($isSuper || in_array('sale', $userPerms)): ?>
        <button onclick="toggleMobileSubmenu('sale-submenu')" class="flex flex-col items-center py-1 px-2 text-center <?php echo (in_array($currentAction, ['sale_report', 'sales_transaction', 'invoice'])) ? 'text-yellow-300' : 'text-white'; ?> hover:text-yellow-300 transition-colors bg-transparent border-none">
            <i class="fas fa-shopping-cart text-lg mb-1"></i>
            <span class="text-xs"><?php echo __('Sale'); ?></span>
        </button>
        <?php endif; ?>
        <?php if ($isSuper || in_array('settings', $userPerms)): ?>
        <a href="?action=settings" class="flex flex-col items-center py-1 px-2 text-center <?php echo ($currentAction=='settings') ? 'text-yellow-300' : 'text-white'; ?> hover:text-yellow-300 transition-colors">
            <i class="fas fa-cog text-lg mb-1"></i>
            <span class="text-xs"><?php echo __('Settings'); ?></span>
        </a>
        <?php endif; ?>
        <?php if ($isSuper || in_array('users', $userPerms)): ?>
        <a href="?action=users" class="flex flex-col items-center py-1 px-2 text-center <?php echo ($currentAction=='users') ? 'text-yellow-300' : 'text-white'; ?> hover:text-yellow-300 transition-colors">
            <i class="fas fa-users text-lg mb-1"></i>
            <span class="text-xs"><?php echo __('Users'); ?></span>
        </a>
        <?php endif; ?>
    </div>

    <!-- Mobile Submenu Popup -->
    <div id="mobile-submenu-popup" class="fixed top-0 left-0 right-0 bg-gradient-to-b from-indigo-800 to-indigo-900 text-white transform -translate-y-full transition-transform duration-300 z-50 shadow-2xl hidden">
        <div class="flex justify-between items-center p-4 border-b border-indigo-600">
            <h3 id="submenu-title" class="text-lg font-bold">Submenu</h3>
            <button onclick="closeMobileSubmenu()" class="text-white hover:text-yellow-300">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="submenu-content" class="p-4">
            <!-- Submenu items will be populated here -->
        </div>
    </div>
    <!-- Edit Modal (hidden) -->
    <div id="edit-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 items-center justify-center">
        
    </div>
    <!-- Add Product Panel -->
    <div id="add-product-panel" class="fixed top-0 right-0 h-full w-full md:w-96 bg-white shadow-2xl transform translate-x-full transition-transform duration-300 z-50 overflow-y-auto">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-900"><?php echo __('Add New Product'); ?></h2>
                <button id="close-panel-btn" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
            <form action="?action=add_product" method="post" enctype="multipart/form-data" class="space-y-6">
                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label for="panel-name" class="block text-sm font-medium text-gray-700"><?php echo __('Product Name'); ?></label>
                        <input type="text" id="panel-name" name="name" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label for="panel-stock" class="block text-sm font-medium text-gray-700"><?php echo __('Stock Quantity'); ?></label>
                        <div class="flex items-center space-x-2">
                            <input type="number" id="panel-stock" name="stock" min="0" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            <div class="flex items-center space-x-1">
                                <button type="button" class="panel-stock-btn px-3 py-2 bg-blue-500 text-white rounded text-sm" data-stock="1">ដប (Bottle)</button>
                                <button type="button" class="panel-stock-btn px-3 py-2 bg-gray-300 text-gray-700 rounded text-sm" data-stock="24">កេស (Case)</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="panel-category_id" class="block text-sm font-medium text-gray-700"><?php echo __('Category'); ?></label>
                        <select id="panel-category_id" name="category_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            <option value=""><?php echo __('Select Category'); ?></option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="panel-price" class="block text-sm font-medium text-gray-700"><?php echo __('Price'); ?></label>
                        <div class="flex items-center space-x-2">
                            <input type="number" id="panel-price" name="price" step="0.01" min="0" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            <span id="panel-currency-symbol">$</span>
                            <div class="flex items-center space-x-1">
                                <button type="button" class="panel-currency-btn px-3 py-2 bg-blue-500 text-white rounded text-sm" data-currency="usd">USD</button>
                                <button type="button" class="panel-currency-btn px-3 py-2 bg-gray-300 text-gray-700 rounded text-sm" data-currency="riel">Riel</button>
                            </div>
                        </div>
                        <input type="hidden" name="currency" value="usd" id="panel-currency-input">
                    </div>
                    <div>
                        <label for="panel-discount" class="block text-sm font-medium text-gray-700"><?php echo __('Discount (%)'); ?></label>
                        <input type="number" id="panel-discount" name="discount" min="0" max="100" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700"><?php echo __('Status'); ?></label>
                        <div class="mt-2">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                <span class="ml-2"><?php echo __('Active'); ?></span>
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Image'); ?></label>
                    <div class="space-y-4">
                        <div>
                            <label class="inline-flex items-center">
                                <input type="radio" name="image_type" value="upload" checked class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                <span class="ml-2"><?php echo __('Upload Image'); ?></span>
                            </label>
                            <input type="file" name="image_file" accept="image/*" class="ml-4">
                        </div>
                        <div>
                            <label class="inline-flex items-center">
                                <input type="radio" name="image_type" value="url" class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                <span class="ml-2"><?php echo __('Image URL'); ?></span>
                            </label>
                            <input type="url" name="image_url" placeholder="https://example.com/image.jpg" class="ml-4 w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" disabled>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-4">
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"><?php echo __('Add Product'); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Panel -->
    <div id="edit-product-panel" class="fixed top-0 right-0 h-full w-full md:w-96 bg-white shadow-2xl transform translate-x-full transition-transform duration-300 z-50 overflow-y-auto">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-900"><?php echo __('កែប្រែផលិតផល'); ?></h2>
                <button id="close-edit-panel-btn" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
            <div id="edit-product-content"></div>
        </div>
    </div>

    <!-- Overlay -->
    <div id="panel-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40"></div>

    <!-- PWA Install Button -->
    <div id="pwa-install-btn" class="fixed bottom-4 right-4 bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 text-white px-6 py-3 rounded-full shadow-2xl hidden z-50 transition-all duration-300 transform hover:scale-105 animate-pulse">
        <i class="fas fa-mobile-alt mr-2"></i> Install App
        <div class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">!</div>
    </div>

    <script>
    // expose exchange rate to JS
    window.EXCHANGE_RATE = <?php echo json_encode((float)($exchangeRate ?? 4000)); ?>;
    function toggleDropdown(event, dropdownId) {
        if (event && typeof event === 'object' && event.preventDefault) {
            event.preventDefault();
        }
        if (typeof event === 'string') {
            dropdownId = event;
        }
        const dropdown = document.getElementById(dropdownId);
        if (dropdown) {
            // Close all other dropdowns
            const allDropdowns = ['inventory-dropdown', 'sale-dropdown', 'booking-dropdown'];
            allDropdowns.forEach(id => {
                if (id !== dropdownId) {
                    const otherDropdown = document.getElementById(id);
                    if (otherDropdown) {
                        otherDropdown.classList.add('hidden');
                    }
                }
            });
            // Toggle this one
            dropdown.classList.toggle('hidden');
        }
    }
    function toggleMobileSubmenu(submenuType) {
        const popup = document.getElementById('mobile-submenu-popup');
        const title = document.getElementById('submenu-title');
        const content = document.getElementById('submenu-content');
        if (submenuType === 'booking-submenu') {
            title.textContent = '<?php echo __('Booking Sport'); ?>';
            content.innerHTML = `
                <a href="?action=schedule" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='schedule') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-calendar mr-2"></i> <?php echo __('Manage Schedules'); ?>
                </a>
                <a href="?action=table_list" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='table_list') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-list mr-2"></i> <?php echo __('Table List'); ?>
                </a>
                <a href="?action=shift_report" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='shift_report') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-chart-line mr-2"></i> <?php echo __('Shift Report'); ?>
                </a>
                <a href="?action=shift_close_receipt" target="_blank" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='shift_close_receipt') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-receipt mr-2"></i> <?php echo __('Shift Close Receipt'); ?>
                </a>
            `;
        } else if (submenuType === 'inventory-submenu') {
            title.textContent = '<?php echo __('Inventory'); ?>';
            content.innerHTML = `
                <a href="?action=inventory" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='inventory') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-list mr-2"></i> <?php echo __('View Products'); ?>
                </a>
                <a id="mobile-add-product-btn" href="?action=inventory&add=1" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i> <?php echo __('Add Product'); ?>
                </a>
                <a href="?action=categories" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='categories') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-tags mr-2"></i> <?php echo __('Categories'); ?>
                </a>
                <a href="?action=report" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='report') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-chart-bar mr-2"></i> <?php echo __('Reports'); ?><?php if (isset($lowStockCount) && $lowStockCount > 0): ?><span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full ml-2"><?php echo $lowStockCount; ?></span><?php endif; ?>
                </a>
            `;
        } else if (submenuType === 'sale-submenu') {
            title.textContent = '<?php echo __('Sale'); ?>';
            content.innerHTML = `
                <a href="?action=sale_report" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='sale_report') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-chart-line mr-2"></i> <?php echo __('Sale Report'); ?>
                </a>
                <a href="?action=sales_transaction" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='sales_transaction') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-list mr-2"></i> <?php echo __('Sales Transaction'); ?>
                </a>
                <a href="?action=invoice" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='invoice') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-file-invoice mr-2"></i> <?php echo __('Invoice'); ?>
                </a>
                <a href="?action=sales_report_full" class="block text-gray-200 px-4 py-3 rounded-lg hover:bg-indigo-700 transition-colors <?php echo ($currentAction=='sales_report_full') ? 'bg-indigo-700 text-white' : ''; ?>">
                    <i class="fas fa-file-alt mr-2"></i> <?php echo __('Combined Sales Report'); ?>
                </a>
            `;
        }
        popup.classList.remove('hidden');
        setTimeout(() => {
            popup.classList.remove('-translate-y-full');
        }, 10);
    }
    function closeMobileSubmenu() {
        const popup = document.getElementById('mobile-submenu-popup');
        popup.classList.add('-translate-y-full');
        setTimeout(() => {
            popup.classList.add('hidden');
        }, 300);
    }
    document.addEventListener('DOMContentLoaded', function() {
        const panel = document.getElementById('add-product-panel');
        if (panel) {
            const overlay = document.getElementById('panel-overlay');
            const openBtn = document.getElementById('add-product-panel-btn');
            const closeBtn = document.getElementById('close-panel-btn');
            const stockInput = document.getElementById('panel-stock');
            const currencyInput = document.getElementById('panel-currency-input');

            function openPanel() {
                if (panel.classList) {
                    panel.classList.remove('translate-x-full');
                }
                if (overlay && overlay.classList) {
                    overlay.classList.remove('hidden');
                }
            }

            function closePanel() {
                if (panel.classList) {
                    panel.classList.add('translate-x-full');
                }
                if (overlay && overlay.classList) {
                    overlay.classList.add('hidden');
                }
            }

            if (openBtn) {
                openBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    openPanel();
                });
            }
            // Mobile add product button
            const mobileAddBtn = document.getElementById('mobile-add-product-btn');
            if (mobileAddBtn) {
                mobileAddBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    closeMobileSubmenu();
                    openPanel();
                });
            }

            // Mobile actions dropdown
            document.addEventListener('click', function(e) {
                if (e.target.closest('.mobile-actions-btn')) {
                    e.preventDefault();
                    const btn = e.target.closest('.mobile-actions-btn');
                    const id = btn.dataset.id;
                    const menu = document.querySelector('.mobile-actions-menu[data-id="' + id + '"]');
                    if (menu) {
                        // Hide all other menus
                        document.querySelectorAll('.mobile-actions-menu').forEach(m => {
                            if (m !== menu) m.classList.add('hidden');
                        });
                        menu.classList.toggle('hidden');
                    }
                } else if (!e.target.closest('.mobile-actions-menu')) {
                    document.querySelectorAll('.mobile-actions-menu').forEach(m => m.classList.add('hidden'));
                }
            });
            if (closeBtn) {
                closeBtn.addEventListener('click', closePanel);
            }
            const editPanel = document.getElementById('edit-product-panel');
            const closeEditBtn = document.getElementById('close-edit-panel-btn');

            function closeEditPanel() {
                if (editPanel) editPanel.classList.add('translate-x-full');
                if (overlay) overlay.classList.add('hidden');
            }

            if (closeEditBtn) {
                closeEditBtn.addEventListener('click', closeEditPanel);
            }

            // Panel Stock buttons
            if (stockInput) {
                document.querySelectorAll('.panel-stock-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        document.querySelectorAll('.panel-stock-btn').forEach(b => {
                            if (b.classList) {
                                b.classList.remove('bg-blue-500', 'text-white');
                                b.classList.add('bg-gray-300', 'text-gray-700');
                            }
                        });
                        if (this.classList) {
                            this.classList.remove('bg-gray-300', 'text-gray-700');
                            this.classList.add('bg-blue-500', 'text-white');
                        }
                        stockInput.value = this.dataset.stock;
                    });
                });
            }

            // Panel Currency buttons
            if (currencyInput) {
                document.querySelectorAll('.panel-currency-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const newCurrency = this.dataset.currency;
                        const priceInput = document.getElementById('panel-price');
                        let currentCurrency = currencyInput.value;
                        if (newCurrency !== currentCurrency && priceInput) {
                            const currentPrice = parseFloat(priceInput.value) || 0;
                            if (currentCurrency === 'usd' && newCurrency === 'riel') {
                                priceInput.value = (currentPrice * window.EXCHANGE_RATE).toFixed(2);
                            } else if (currentCurrency === 'riel' && newCurrency === 'usd') {
                                priceInput.value = (currentPrice / window.EXCHANGE_RATE).toFixed(2);
                            }
                            currentCurrency = newCurrency;
                            currencyInput.value = newCurrency;
                        }
                        document.querySelectorAll('.panel-currency-btn').forEach(b => {
                            if (b.classList) {
                                b.classList.remove('bg-blue-500', 'text-white');
                                b.classList.add('bg-gray-300', 'text-gray-700');
                            }
                        });
                        if (this.classList) {
                            this.classList.remove('bg-gray-300', 'text-gray-700');
                            this.classList.add('bg-blue-500', 'text-white');
                        }
                        const symbol = document.getElementById('panel-currency-symbol');
                        if (symbol) {
                            symbol.textContent = newCurrency === 'usd' ? '$' : '៛';
                        }
                    });
                });
            }

            // Panel Image type radio buttons
            document.querySelectorAll('#add-product-panel input[name="image_type"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    const urlInput = document.querySelector('#add-product-panel input[name="image_url"]');
                    if (urlInput) {
                        if (this.value === 'url') {
                            urlInput.disabled = false;
                        } else {
                            urlInput.disabled = true;
                            urlInput.value = '';
                        }
                    }
                });
            });
        }
    });
    </script>
    <script>
    $(function() {
        $("#sortable-nav").sortable({
            items: ".sortable-item",
            placeholder: "sortable-placeholder",
            update: function(event, ui) {
                // Save order to localStorage
                var order = [];
                $("#sortable-nav .sortable-item").each(function() {
                    order.push($(this).data("action"));
                });
                localStorage.setItem("sidebarOrder", JSON.stringify(order));
            }
        });
        // Load order from localStorage
        var savedOrder = localStorage.getItem("sidebarOrder");
        if (savedOrder) {
            var order = JSON.parse(savedOrder);
            var $nav = $("#sortable-nav");
            var $items = $nav.children(".sortable-item");
            $items.sort(function(a, b) {
                var aIndex = order.indexOf($(a).data("action"));
                var bIndex = order.indexOf($(b).data("action"));
                return aIndex - bIndex;
            });
            $nav.append($items);
        }
    });
    </script>
    <main id="main-content" class="main-content ml-0 <?php echo $isDisplay ? '' : 'md:ml-72'; ?> <?php echo $isDisplay ? 'p-0' : 'p-6'; ?> min-h-screen <?php echo $isDisplay ? 'bg-white' : 'bg-gradient-to-br from-gray-50 to-gray-100'; ?>">
        <div class="container w-full mx-auto <?php echo $isDisplay ? '' : 'bg-white p-4 rounded-2xl shadow-2xl'; ?>">
            <?php if (!$isDisplay): ?>
            <div class="mb-4">
                <button type="button" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='?action=dashboard'; }" class="inline-flex items-center gap-2 rounded-lg bg-gray-100 px-4 py-2 text-gray-700 shadow-sm transition hover:bg-gray-200 hover:text-gray-900" aria-label="<?php echo __('ថយក្រោយ'); ?>">
                    <i class="fas fa-arrow-left"></i>
                    <span><?php echo __('ថយក្រោយ'); ?></span>
                </button>
            </div>
            <?php endif; ?>
