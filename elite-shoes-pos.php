<?php
/**
 * Plugin Name: Elite Shoes Wholesale & Retail POS System
 * Description: An industrial-grade, ultra-fast Desktop-like POS & ERP System explicitly engineered for Footwear Businesses. Handles Matrix Inventory, Carton Assortments, Customer Khata, running sale history (Prachal), and multi-user configurations.
 * Version: 5.3.0
 * Author: Sikandar Hayat Baba
 * Text Domain: shoe-pos-enterprise
 * 
 * Designed and Developed by Hafiz Hilal Ahmad
 */

if (!defined('ABSPATH'))
    exit; // Protect against direct access

// Define Constants
define('SHOE_POS_VERSION', '5.3.0');
define('SHOE_POS_DIR', plugin_dir_path(__FILE__));
define('SHOE_POS_URL', plugin_dir_url(__FILE__));
define('SHOE_POS_BRANDING', 'Designed and Developed by Hafiz Hilal Ahmad');

require_once SHOE_POS_DIR . 'includes/shoepos-complete.php';
require_once SHOE_POS_DIR . 'includes/shoepos-i18n.php';

/**
 * =====================================================================================
 * PHASE 1: SYSTEM TOPOLOGY & CUSTOM RELATIONAL DATABASE SCHEMA (MySQL)
 * =====================================================================================
 * Optimized relational structures using high-performance indexing bypassing slow EAV patterns.
 */
function shoepos_initialize_database_schema()
{
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    // 1. Articles Master
    $table_articles = $wpdb->prefix . 'shoepos_articles';
    $sql_articles = "CREATE TABLE $table_articles (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        article_code varchar(100) NOT NULL,
        title varchar(255) NOT NULL,
        category varchar(100) DEFAULT '',
        purchase_price decimal(10,2) NOT NULL DEFAULT '0.00',
        retail_price decimal(10,2) NOT NULL DEFAULT '0.00',
        wholesale_price decimal(10,2) NOT NULL DEFAULT '0.00',
        min_wholesale_qty int(11) NOT NULL DEFAULT '12',
        alert_level int(11) NOT NULL DEFAULT '10',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY article_code (article_code)
    ) $charset_collate;";
    dbDelta($sql_articles);

    // 2. Matrix Stock (Sizes 6 to 12 & Colors)
    $table_matrix = $wpdb->prefix . 'shoepos_matrix_stock';
    $sql_matrix = "CREATE TABLE $table_matrix (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        article_id bigint(20) NOT NULL,
        size varchar(20) NOT NULL,
        color varchar(100) NOT NULL,
        stock_pairs int(11) NOT NULL DEFAULT '0',
        stock_cartons int(11) NOT NULL DEFAULT '0',
        barcode varchar(150) NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY barcode (barcode),
        KEY article_id (article_id)
    ) $charset_collate;";
    dbDelta($sql_matrix);

    // 3. Carton Assortments Allocation Config
    $table_assortments = $wpdb->prefix . 'shoepos_carton_assortments';
    $sql_assortments = "CREATE TABLE $table_assortments (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        article_id bigint(20) NOT NULL,
        assortment_name varchar(255) NOT NULL,
        size_distribution text NOT NULL,
        total_pairs_per_carton int(11) NOT NULL,
        PRIMARY KEY  (id),
        KEY article_id (article_id)
    ) $charset_collate;";
    dbDelta($sql_assortments);

    // 4. Customers Master Ledger Profile
    $table_customers = $wpdb->prefix . 'shoepos_customers';
    $sql_customers = "CREATE TABLE $table_customers (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        phone varchar(50) NOT NULL,
        address text DEFAULT NULL,
        cnic varchar(30) DEFAULT NULL,
        credit_limit decimal(12,2) NOT NULL DEFAULT '50000.00',
        current_balance decimal(12,2) NOT NULL DEFAULT '0.00',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY phone (phone)
    ) $charset_collate;";
    dbDelta($sql_customers);

    // 5. Sales Master Record
    $table_sales = $wpdb->prefix . 'shoepos_sales';
    $sql_sales = "CREATE TABLE $table_sales (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        invoice_number varchar(100) NOT NULL,
        customer_id bigint(20) NOT NULL,
        user_id bigint(20) NOT NULL,
        branch_id varchar(50) NOT NULL DEFAULT 'Main_Counter',
        sale_date datetime DEFAULT CURRENT_TIMESTAMP,
        total_amount decimal(12,2) NOT NULL DEFAULT '0.00',
        discount_total decimal(12,2) NOT NULL DEFAULT '0.00',
        paid_amount decimal(12,2) NOT NULL DEFAULT '0.00',
        due_amount decimal(12,2) NOT NULL DEFAULT '0.00',
        payment_type varchar(50) NOT NULL, /* Cash, Credit, Partial */
        due_date date DEFAULT NULL,
        previous_outstanding decimal(12,2) NOT NULL DEFAULT '0.00',
        new_outstanding decimal(12,2) NOT NULL DEFAULT '0.00',
        sale_mode varchar(30) NOT NULL DEFAULT 'Retail', /* Retail / Wholesale */
        PRIMARY KEY  (id),
        UNIQUE KEY invoice_number (invoice_number),
        KEY customer_id (customer_id),
        KEY sale_date (sale_date)
    ) $charset_collate;";
    dbDelta($sql_sales);

    // 6. Sales Line Items Matrix Breakdown
    $table_sale_items = $wpdb->prefix . 'shoepos_sale_items';
    $sql_sale_items = "CREATE TABLE $table_sale_items (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        sale_id bigint(20) NOT NULL,
        product_id bigint(20) NOT NULL, /* References wp_shoepos_articles */
        color varchar(100) NOT NULL,
        size varchar(20) NOT NULL,
        quantity int(11) NOT NULL,
        unit_price decimal(10,2) NOT NULL,
        discount_percent decimal(5,2) NOT NULL DEFAULT '0.00',
        line_total decimal(12,2) NOT NULL,
        is_carton_sale tinyint(1) NOT NULL DEFAULT '0',
        PRIMARY KEY  (id),
        KEY sale_id (sale_id)
    ) $charset_collate;";
    dbDelta($sql_sale_items);

    // 7. Returns & Claims Tracking
    $table_returns = $wpdb->prefix . 'shoepos_returns';
    $sql_returns = "CREATE TABLE $table_returns (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        original_sale_id bigint(20) NOT NULL,
        customer_id bigint(20) NOT NULL,
        return_date datetime DEFAULT CURRENT_TIMESTAMP,
        article_id bigint(20) NOT NULL,
        size varchar(20) NOT NULL,
        color varchar(100) NOT NULL,
        quantity int(11) NOT NULL,
        refund_amount decimal(10,2) NOT NULL DEFAULT '0.00',
        replaced_article_code varchar(100) DEFAULT NULL,
        reason text,
        PRIMARY KEY  (id),
        KEY original_sale_id (original_sale_id),
        KEY customer_id (customer_id)
    ) $charset_collate;";
    dbDelta($sql_returns);

    $table_claims = $wpdb->prefix . 'shoepos_claims';
    $sql_claims = "CREATE TABLE $table_claims (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        customer_id bigint(20) NOT NULL,
        original_sale_id bigint(20) DEFAULT NULL,
        claim_date datetime DEFAULT CURRENT_TIMESTAMP,
        article_id bigint(20) NOT NULL,
        size varchar(20) NOT NULL,
        color varchar(100) NOT NULL,
        claim_type varchar(100) NOT NULL, /* Defective / Warranty / Size Issue */
        status varchar(50) NOT NULL DEFAULT 'Claim_Stock', /* Claim_Stock, Supplier_Pending, Settled */
        remarks text DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY customer_id (customer_id)
    ) $charset_collate;";
    dbDelta($sql_claims);

    // 8. Financial Running Khata Account Ledger Ledger
    $table_khata = $wpdb->prefix . 'shoepos_customer_khata';
    $sql_khata = "CREATE TABLE $table_khata (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        customer_id bigint(20) NOT NULL,
        transaction_type varchar(50) NOT NULL, /* Invoice, Recovery, Refund, Adjustment */
        reference_id varchar(100) NOT NULL, /* Invoice No or Payment Voucher No */
        debit decimal(12,2) NOT NULL DEFAULT '0.00',
        credit decimal(12,2) NOT NULL DEFAULT '0.00',
        running_balance decimal(12,2) NOT NULL DEFAULT '0.00',
        description text,
        date datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY customer_id (customer_id),
        KEY date (date)
    ) $charset_collate;";
    dbDelta($sql_khata);

    // 9. Operational Daily Expenses
    $table_expenses = $wpdb->prefix . 'shoepos_expenses';
    $sql_expenses = "CREATE TABLE $table_expenses (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        expense_title varchar(255) NOT NULL,
        amount decimal(10,2) NOT NULL,
        category varchar(100) NOT NULL,
        date date NOT NULL,
        logged_by bigint(20) NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    dbDelta($sql_expenses);

    // 10. Supplier Ledger & Sourcing Orders Master
    $table_suppliers = $wpdb->prefix . 'shoepos_suppliers_orders';
    $sql_suppliers = "CREATE TABLE $table_suppliers (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        supplier_name varchar(255) NOT NULL,
        invoice_ref varchar(100) NOT NULL,
        total_amount decimal(12,2) NOT NULL DEFAULT '0.00',
        paid_amount decimal(12,2) NOT NULL DEFAULT '0.00',
        status varchar(50) NOT NULL DEFAULT 'Pending', /* Pre-Order, Received, Partial */
        date datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    dbDelta($sql_suppliers);
}

/**
 * =====================================================================================
 * PHASE 2: AUTOMATIC ZERO-TOUCH PROGRAMMATIC SETUP
 * =====================================================================================
 */
register_activation_hook(__FILE__, 'shoepos_system_activation_routine');
function shoepos_system_activation_routine()
{
    shoepos_initialize_database_schema();

    // Programmatic verification & deployment of the App Shell container page
    $slug = 'shoepos-dashboard';
    $page_check = get_page_by_path($slug);

    if (!$page_check) {
        $pos_page = array(
            'post_type' => 'page',
            'post_title' => 'Shoe POS App Dashboard',
            'post_content' => '[shoepos_app_shell]',
            'post_status' => 'publish',
            'post_author' => 1,
            'post_name' => $slug
        );
        wp_insert_post($pos_page);
    }
}

// Shortcode execution bridge
add_shortcode('shoepos_app_shell', 'shoepos_render_app_shortcode_placeholder');
function shoepos_render_app_shortcode_placeholder()
{
    return '<div class="shoepos-critical-error">POS failed to load directly via standard shortcode pipeline. Template override engine must handle requests.</div>';
}

/**
 * =====================================================================================
 * PHASE 3: STANDALONE FRONTEND APP SHELL (THEME BYPASS MECHANISM)
 * =====================================================================================
 */
add_action('template_redirect', 'shoepos_frontend_app_shell_hijack');
function shoepos_frontend_app_shell_hijack()
{
    if (is_page('shoepos-dashboard')) {
        if (!is_user_logged_in() || !current_user_can('edit_posts')) {
            auth_redirect();
            exit;
        }

        ob_start();
        status_header(200);
        header('Content-Type: text/html; charset=utf-8');
        ?>
        <!DOCTYPE html>
        <html lang="ur" id="shoepos-html-root" <?php language_attributes(); ?>>

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Footwear POS Matrix Core - <?php echo esc_html(SHOE_POS_BRANDING); ?></title>
            <?php wp_print_scripts(array('jquery')); ?>

            <style>
                :root {
                    --bg-primary: #0f172a;
                    --bg-secondary: rgba(30, 41, 59, 0.75);
                    --accent-glow: #38bdf8;
                    --accent-success: #10b981;
                    --accent-danger: #ef4444;
                    --text-main: #f8fafc;
                    --text-muted: #94a3b8;
                    --glass-border: rgba(255, 255, 255, 0.08);
                    --font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                }

                .light-mode {
                    --bg-primary: #f1f5f9;
                    --bg-secondary: rgba(255, 255, 255, 0.85);
                    --accent-glow: #0284c7;
                    --accent-success: #059669;
                    --accent-danger: #dc2626;
                    --text-main: #0f172a;
                    --text-muted: #475569;
                    --glass-border: rgba(15, 23, 42, 0.08);
                }

                * {
                    box-sizing: border-box;
                    margin: 0;
                    padding: 0;
                    font-family: var(--font-family);
                }

                body {
                    background-color: var(--bg-primary);
                    color: var(--text-main);
                    height: 100vh;
                    overflow: hidden;
                    transition: all 0.25s ease;
                }

                /* Layout Grid Framework */
                #app-workspace {
                    display: grid;
                    grid-template-columns: 260px 1fr;
                    height: 100vh;
                    grid-template-rows: 50px 1fr 35px;
                }

                /* Hardware / Top Status Bar */
                #top-status-bar {
                    grid-column: 1 / 3;
                    background: var(--bg-secondary);
                    border-bottom: 1px solid var(--glass-border);
                    backdrop-filter: blur(12px);
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding: 0 20px;
                    font-size: 14px;
                }

                .status-block {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                }

                .badge {
                    padding: 4px 10px;
                    border-radius: 4px;
                    font-weight: bold;
                    font-size: 11px;
                    text-transform: uppercase;
                }

                .badge-retail {
                    background: var(--accent-glow);
                    color: #000;
                }

                .badge-wholesale {
                    background: var(--accent-success);
                    color: #000;
                }

                /* Glassmorphic Sidebar Navigation - Workflow Oriented */
                #sidebar-navigation {
                    background: var(--bg-secondary);
                    border-right: 1px solid var(--glass-border);
                    backdrop-filter: blur(15px);
                    padding: 15px;
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                    position: relative;
                }

                .workflow-header {
                    font-size: 11px;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                    color: var(--accent-glow);
                    margin-bottom: 5px;
                    padding-left: 5px;
                    font-weight: bold;
                    opacity: 0.8;
                }

                /* Vertical Connecting Line */
                #sidebar-navigation::before {
                    content: "";
                    position: absolute;
                    left: 26px;
                    /* Centered with nav-seq */
                    top: 60px;
                    bottom: 60px;
                    width: 2px;
                    background: linear-gradient(to bottom,
                            rgba(56, 189, 248, 0.3) 0%,
                            rgba(56, 189, 248, 0.1) 50%,
                            rgba(56, 189, 248, 0.3) 100%);
                    z-index: 0;
                }

                .nav-btn {
                    background: transparent;
                    border: 1px solid transparent;
                    color: var(--text-main);
                    padding: 12px 15px;
                    text-align: left;
                    border-radius: 8px;
                    cursor: pointer;
                    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                    font-size: 14px;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    gap: 12px;
                    position: relative;
                    z-index: 1;
                }

                .nav-btn:hover {
                    background: rgba(56, 189, 248, 0.05);
                    color: var(--accent-glow);
                    transform: translateX(3px);
                }

                .nav-btn.active {
                    background: rgba(56, 189, 248, 0.1);
                    border-color: rgba(56, 189, 248, 0.3);
                    color: var(--accent-glow);
                    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
                }

                .nav-label {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    flex: 1;
                    min-width: 0;
                }

                .nav-seq {
                    width: 24px;
                    height: 24px;
                    border-radius: 50%;
                    background: var(--bg-primary);
                    border: 2px solid rgba(56, 189, 248, 0.4);
                    color: var(--accent-glow);
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    flex: 0 0 24px;
                    font-size: 12px;
                    font-weight: 800;
                    transition: all 0.3s;
                    position: relative;
                }

                .nav-btn.active .nav-seq {
                    background: var(--accent-glow);
                    color: #000;
                    border-color: var(--accent-glow);
                    box-shadow: 0 0 10px rgba(56, 189, 248, 0.5);
                }

                .nav-title {
                    font-weight: 500;
                    letter-spacing: 0.3px;
                }

                .shortcut-hint {
                    font-size: 10px;
                    background: rgba(255, 255, 255, 0.1);
                    padding: 2px 5px;
                    border-radius: 3px;
                    color: var(--text-muted);
                    flex: 0 0 auto;
                    margin-top: 2px;
                }

                /* Primary Central Screen Core Workspace */
                #main-screen-container {
                    padding: 20px;
                    overflow-y: auto;
                    background: linear-gradient(135deg, rgba(15, 23, 42, 0.05) 0%, rgba(15, 23, 42, 0.4) 100%);
                    position: relative;
                }

                .pos-view-panel {
                    display: none;
                }

                .pos-view-panel.active-panel {
                    display: block;
                }

                /* UI Components: Billing Split View Layout */
                .billing-split-layout {
                    display: grid;
                    grid-template-columns: 1fr 380px;
                    gap: 20px;
                    height: calc(100vh - 145px);
                }

                .panel-card {
                    background: var(--bg-secondary);
                    border: 1px solid var(--glass-border);
                    border-radius: 10px;
                    padding: 20px;
                    backdrop-filter: blur(10px);
                    display: flex;
                    flex-direction: column;
                }

                /* Tables and Scrollers */
                .table-wrapper {
                    flex: 1;
                    overflow-y: auto;
                    margin-top: 15px;
                    border-radius: 6px;
                    border: 1px solid var(--glass-border);
                    background: rgba(0, 0, 0, 0.1);
                }

                table.pos-data-table {
                    width: 100%;
                    border-collapse: collapse;
                    text-align: left;
                    font-size: 13px;
                }

                table.pos-data-table th {
                    background: rgba(255, 255, 255, 0.03);
                    padding: 12px;
                    color: var(--text-muted);
                    border-bottom: 1px solid var(--glass-border);
                    font-weight: 600;
                }

                table.pos-data-table td {
                    padding: 12px;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.02);
                }

                /* Dynamic Interactive Elements & Input Overlays */
                .pos-field-row {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 15px;
                    margin-bottom: 12px;
                }

                .pos-input-group {
                    display: flex;
                    flex-direction: column;
                    gap: 5px;
                }

                .pos-input-group label {
                    font-size: 12px;
                    color: var(--text-muted);
                    font-weight: 500;
                }

                .pos-input {
                    background: rgba(0, 0, 0, 0.2);
                    border: 1px solid var(--glass-border);
                    padding: 10px;
                    border-radius: 6px;
                    color: var(--text-main);
                    font-size: 14px;
                    outline: none;
                    transition: border 0.2s;
                }

                .pos-input:focus {
                    border-color: var(--accent-glow);
                    box-shadow: 0 0 8px rgba(56, 189, 248, 0.2);
                }

                .lang-select {
                    width: 92px;
                    min-width: 92px;
                    padding: 4px 8px;
                    font-size: 11px;
                    height: 28px;
                    cursor: pointer;
                }

                /* Large Matrix-Grid System Styling */
                .matrix-allocation-container {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
                    gap: 10px;
                    margin-top: 15px;
                    background: rgba(0, 0, 0, 0.2);
                    padding: 15px;
                    border-radius: 8px;
                    border: 1px solid var(--glass-border);
                }

                .matrix-cell {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    background: rgba(255, 255, 255, 0.02);
                    border: 1px solid var(--glass-border);
                    padding: 8px;
                    border-radius: 6px;
                }

                .matrix-cell span {
                    font-size: 11px;
                    color: var(--text-muted);
                    margin-bottom: 5px;
                }

                .matrix-qty-input {
                    width: 100%;
                    text-align: center;
                    background: #000;
                    border: 1px solid var(--glass-border);
                    color: #fff;
                    padding: 5px;
                    border-radius: 4px;
                    font-weight: bold;
                }

                /* Financial Checkout Summary Blocks */
                .summary-block {
                    margin-top: auto;
                    border-top: 2px dashed var(--glass-border);
                    padding-top: 15px;
                }

                .summary-line {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 8px;
                    font-size: 14px;
                }

                .summary-total {
                    font-size: 24px;
                    font-weight: 700;
                    color: var(--accent-glow);
                    margin-top: 10px;
                    display: flex;
                    justify-content: space-between;
                    border-top: 1px solid var(--glass-border);
                    padding-top: 10px;
                }

                /* Modals & Screens Overlays */
                .pos-modal-overlay {
                    display: none;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100vw;
                    height: 100vh;
                    background: rgba(0, 0, 0, 0.65);
                    backdrop-filter: blur(4px);
                    z-index: 9999;
                    align-items: center;
                    justify-content: center;
                }

                .pos-modal-box {
                    background: var(--bg-primary);
                    border: 1px solid var(--accent-glow);
                    border-radius: 12px;
                    width: 650px;
                    max-width: 90%;
                    padding: 25px;
                    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
                }

                .pos-modal-header {
                    font-size: 18px;
                    font-weight: bold;
                    margin-bottom: 20px;
                    border-bottom: 1px solid var(--glass-border);
                    padding-bottom: 10px;
                    display: flex;
                    justify-content: space-between;
                }

                /* Action Button Elements */
                .pos-btn {
                    padding: 10px 20px;
                    border-radius: 6px;
                    border: none;
                    cursor: pointer;
                    font-weight: 600;
                    font-size: 14px;
                    transition: all 0.2s;
                    background: var(--accent-glow);
                    color: #000;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 8px;
                }

                .pos-btn-success {
                    background: var(--accent-success);
                    color: #000;
                }

                .pos-btn-danger {
                    background: var(--accent-danger);
                    color: #fff;
                }

                .pos-btn-secondary {
                    background: rgba(255, 255, 255, 0.1);
                    color: var(--text-main);
                    border: 1px solid var(--glass-border);
                }

                .pos-btn:hover {
                    opacity: 0.9;
                    transform: translateY(-1px);
                }

                /* Fixed Mandatory Footer Branding Strip */
                #mandatory-app-footer {
                    grid-column: 1 / 3;
                    background: #000;
                    border-top: 1px solid var(--glass-border);
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding: 0 20px;
                    font-size: 12px;
                    color: var(--text-muted);
                    font-weight: 500;
                    letter-spacing: 0.5px;
                }

                .branding-highlight {
                    color: var(--accent-glow);
                    font-weight: bold;
                }

                /* Drill down and helper styles */
                .nested-drilldown-row {
                    background: rgba(56, 189, 248, 0.03) !important;
                }

                .inner-history-table {
                    width: 100%;
                    margin: 10px 0;
                    border: 1px dashed rgba(56, 189, 248, 0.3);
                }

                .inner-history-table th {
                    font-size: 11px !important;
                    background: rgba(0, 0, 0, 0.3) !important;
                    padding: 6px !important;
                }

                .inner-history-table td {
                    font-size: 12px !important;
                    padding: 6px !important;
                }

                .pos-sub-tabs {
                    display: flex;
                    gap: 8px;
                    margin: 12px 0;
                    flex-wrap: wrap;
                }

                .pos-sub-tab {
                    padding: 8px 14px;
                    border-radius: 6px;
                    border: 1px solid var(--glass-border);
                    background: transparent;
                    color: var(--text-muted);
                    cursor: pointer;
                    font-size: 13px;
                }

                .pos-sub-tab.active {
                    color: var(--accent-glow);
                    border-color: var(--accent-glow);
                    background: rgba(56, 189, 248, 0.08);
                }

                .pos-sub-panel {
                    display: none;
                }

                .pos-sub-panel.active {
                    display: block;
                }

                @media print {
                    body * {
                        visibility: hidden;
                    }

                    #shoepos-print-root,
                    #shoepos-print-root * {
                        visibility: visible;
                    }

                    #shoepos-print-root {
                        position: absolute;
                        left: 0;
                        top: 0;
                        width: 100%;
                        background: #fff;
                        color: #000;
                        padding: 20px;
                    }
                }
            </style>
        </head>

        <body>

            <div id="app-workspace">

                <!-- TOP HARDWARE & HARDWARE INTERFACES LOG BLOCK -->
                <header id="top-status-bar">
                    <div class="status-block">
                        <strong style="letter-spacing: 1px;">SHOE-MATRIX POS v<?php echo esc_html(SHOE_POS_VERSION); ?></strong>
                        <span id="billing-mode-badge" class="badge badge-retail" data-i18n="retail_mode">Retail Mode (F1)</span>
                    </div>
                    <div class="status-block">
                        <span><span data-i18n="counter">کاؤنٹر:</span> <strong
                                id="app-branch-id">Main_Counter_01</strong></span>
                        <span><span data-i18n="user">صارف:</span>
                            <strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong></span>
                        <span id="cloud-sync-pulse" style="display:inline-flex; align-items:center; gap:6px;">
                            <span style="width:8px; height:8px; background:var(--accent-success); border-radius:50%;"></span>
                            <span data-i18n="db_active">MySQL لوکل ڈیٹا بیس فعال</span>
                        </span>
                        <select class="pos-input lang-select" id="lang-select-handler" title="Select language"
                            aria-label="Select language">
                            <option value="ur">اردو</option>
                            <option value="en">English</option>
                        </select>
                        <button class="pos-btn pos-btn-secondary" id="theme-toggle-handler" type="button"
                            style="padding: 4px 10px; font-size: 11px;" data-i18n="theme_toggle">تھیم بدلیں</button>
                    </div>
                </header>

                <!-- GLASSMORPHIC NAVIGATION SIDEBAR -->
                <aside id="sidebar-navigation">
                    <div class="workflow-header" data-i18n="workflow_title">Business Workflow</div>

                    <button class="nav-btn active" data-target="suppliers-module-panel">
                        <span class="nav-label">
                            <span class="nav-seq">1</span>
                            <span class="nav-title" data-i18n="nav_suppliers">🏭 سپلائر آرڈرز</span>
                        </span>
                        <span class="shortcut-hint">Alt+S</span>
                    </button>

                    <button class="nav-btn" data-target="inventory-module-panel">
                        <span class="nav-label">
                            <span class="nav-seq">2</span>
                            <span class="nav-title" data-i18n="nav_inventory">📦 اسٹاک و میٹرکس انوینٹری</span>
                        </span>
                        <span class="shortcut-hint">Alt+I</span>
                    </button>

                    <button class="nav-btn" data-target="billing-module-panel">
                        <span class="nav-label">
                            <span class="nav-seq">3</span>
                            <span class="nav-title" data-i18n="nav_billing">🛒 پوائنٹ آف سیل (بلنگ)</span>
                        </span>
                        <span class="shortcut-hint">F3</span>
                    </button>

                    <button class="nav-btn" data-target="khata-prachal-panel" id="sidebar-trigger-prachal">
                        <span class="nav-label">
                            <span class="nav-seq">4</span>
                            <span class="nav-title" data-i18n="nav_khata">📖 گاہک کھاتہ و پراچال سیل</span>
                        </span>
                        <span class="shortcut-hint">F4</span>
                    </button>

                    <button class="nav-btn" data-target="claims-module-panel">
                        <span class="nav-label">
                            <span class="nav-seq">5</span>
                            <span class="nav-title" data-i18n="nav_claims">🛠 کلیم و وارنٹی مینجمنٹ</span>
                        </span>
                        <span class="shortcut-hint">Ctrl+C</span>
                    </button>

                    <button class="nav-btn" data-target="profit-loss-panel">
                        <span class="nav-label">
                            <span class="nav-seq">6</span>
                            <span class="nav-title" data-i18n="nav_pl">📊 لائیو پرافٹ اور لاس</span>
                        </span>
                        <span class="shortcut-hint">Alt+P</span>
                    </button>

                    <button class="nav-btn" data-target="reports-center-panel">
                        <span class="nav-label">
                            <span class="nav-seq">7</span>
                            <span class="nav-title" data-i18n="nav_reports">📈 رپورٹس سینٹر کنٹرول</span>
                        </span>
                        <span class="shortcut-hint">Alt+R</span>
                    </button>
                </aside>

                <!-- MAIN SCREEN CONTENT CONTAINERS WORKSPACE -->
                <main id="main-screen-container">

                    <!-- MODULE 1: SUPPLIER ORDERS (PURCHASE) -->
                    <section id="suppliers-module-panel" class="pos-view-panel active-panel">
                        <div class="panel-card" style="height:calc(100vh - 145px);">
                            <h3 data-i18n="suppliers_title">سپلائر آرڈرز اور ادائیگی ٹریکنگ</h3>
                            <form id="form-supplier-order" class="pos-field-row"
                                style="grid-template-columns: repeat(5, 1fr); margin-top:15px; align-items:flex-end;">
                                <div class="pos-input-group"><label data-i18n="lbl_supplier">سپلائر نام</label><input
                                        type="text" id="sup-name" class="pos-input" required></div>
                                <div class="pos-input-group"><label data-i18n="lbl_sup_invoice">انوائس ریف</label><input
                                        type="text" id="sup-invoice-ref" class="pos-input" required></div>
                                <div class="pos-input-group"><label data-i18n="lbl_sup_total">کل رقم</label><input type="number"
                                        id="sup-total" class="pos-input" required></div>
                                <div class="pos-input-group"><label data-i18n="lbl_sup_paid">ادا شدہ</label><input type="number"
                                        id="sup-paid" class="pos-input" value="0"></div>
                                <div class="pos-input-group"><label data-i18n="th_status">اسٹیٹس</label>
                                    <select id="sup-status" class="pos-input">
                                        <option value="Pending">Pending</option>
                                        <option value="Pre-Order">Pre-Order</option>
                                        <option value="Received">Received</option>
                                        <option value="Partial">Partial</option>
                                    </select>
                                </div>
                                <button type="submit" class="pos-btn pos-btn-success" style="height:42px; grid-column:span 1;"
                                    data-i18n="btn_save_order">💾 آرڈر محفوظ</button>
                            </form>
                            <div class="table-wrapper" style="margin-top:20px;">
                                <table class="pos-data-table" id="supplier-orders-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th data-i18n="th_supplier">سپلائر</th>
                                            <th data-i18n="th_ref">ریف</th>
                                            <th data-i18n="th_total">کل</th>
                                            <th data-i18n="th_paid">ادا</th>
                                            <th data-i18n="th_balance">بقایا</th>
                                            <th data-i18n="th_status">اسٹیٹس</th>
                                            <th data-i18n="th_date">تاریخ</th>
                                            <th data-i18n="th_update">اپڈیٹ</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <!-- MODULE 2: STOCK & MATRIX INVENTORY (STORAGE) -->
                    <section id="inventory-module-panel" class="pos-view-panel">
                        <div class="panel-card" style="height:calc(100vh - 145px);">
                            <h3 data-i18n="inventory_title">پروڈکٹ انوینٹری اور بارکوڈ جنریٹر ہب</h3>

                            <!-- Mini Tab Switchers -->
                            <div style="display:flex; gap:10px; margin-top:10px; flex-wrap:wrap;">
                                <button class="pos-btn" id="btn-subtab-add-article" data-i18n="btn_add_article">نیا آرٹیکل داخل
                                    کریں</button>
                                <button class="pos-btn pos-btn-secondary" id="btn-subtab-view-stock"
                                    data-i18n="btn_view_stock">موجودہ اسٹاک پوزیشن گرڈ</button>
                                <button class="pos-btn pos-btn-secondary" id="btn-subtab-carton"
                                    data-i18n="btn_carton_tab">کارٹن اسارٹمنٹ</button>
                            </div>

                            <div id="inventory-creation-subview" style="margin-top:20px;">
                                <form id="form-create-new-shoe-article">
                                    <div class="pos-field-row" style="grid-template-columns: 1fr 2fr 1fr;">
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_article_code">آرٹیکل کوڈ (Unique Code)</label>
                                            <input type="text" name="article_code" class="pos-input" required
                                                placeholder="مثال: JOG-102">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_article_name">آرٹیکل کا نام / ڈسکرپشن</label>
                                            <input type="text" name="title" class="pos-input" required
                                                placeholder="مثال: Joggers Sport Air Cushion">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_category">کیٹیگری (Category)</label>
                                            <input type="text" name="category" class="pos-input"
                                                placeholder="Gents, Ladies, Kids">
                                        </div>
                                    </div>
                                    <div class="pos-field-row" style="grid-template-columns: repeat(4, 1fr);">
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_cost">خریداری قیمت (Cost Price)</label>
                                            <input type="number" name="purchase_price" class="pos-input" required value="0">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_retail_price">ریٹیل قیمت فروخت</label>
                                            <input type="number" name="retail_price" class="pos-input" required value="0">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_wholesale_price">ہول سیل قیمت فروخت</label>
                                            <input type="number" name="wholesale_price" class="pos-input" required value="0">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_min_wholesale">کم از کم ہول سیل مقدار (بلک)</label>
                                            <input type="number" name="min_wholesale_qty" class="pos-input" value="12">
                                        </div>
                                    </div>

                                    <div
                                        style="background:rgba(255,255,255,0.01); border:1px solid var(--glass-border); padding:15px; border-radius:6px; margin-top:15px;">
                                        <h4 style="font-size:14px; margin-bottom:10px; color:var(--accent-glow)"
                                            data-i18n="matrix_stock_title">میٹرکس سائز و رنگ اسٹاک ایلوکیشن</h4>
                                        <div class="pos-field-row" style="grid-template-columns: 150px 1fr;">
                                            <div class="pos-input-group">
                                                <label data-i18n="lbl_color">رنگ (Color)</label>
                                                <input type="text" id="inv-matrix-color" class="pos-input"
                                                    placeholder="BLK, WHT, BRN">
                                            </div>
                                            <div class="pos-input-group">
                                                <label data-i18n="lbl_size_pairs">سائز وائز ابتدائی پیئرز (Pairs quantity) داخل
                                                    کریں</label>
                                                <div
                                                    style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:5px;">
                                                    <?php for ($s = 6; $s <= 12; $s++): ?>
                                                        <div
                                                            style="display:flex; flex-direction:column; align-items:center; background:#000; padding:5px; border-radius:4px; border:1px solid var(--glass-border)">
                                                            <span style="font-size:11px; color:var(--text-muted)"><span
                                                                    data-i18n="size_label">سائز</span> <?php echo $s; ?></span>
                                                            <input type="number" class="inv-size-qty-allocator pos-input"
                                                                data-size="<?php echo $s; ?>" value="0"
                                                                style="width:55px; text-align:center; padding:3px; font-size:12px; margin-top:3px;">
                                                        </div>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" class="pos-btn pos-btn-success"
                                        style="margin-top:15px; height:45px; padding:0 30px;" data-i18n="btn_save_inventory">💾
                                        انوینٹری ماسٹر ڈیٹا محفوظ کریں</button>
                                </form>
                            </div>

                            <div id="inventory-carton-subview" style="display:none; margin-top:20px;">
                                <h4 style="color:var(--accent-glow); margin-bottom:10px;" data-i18n="carton_config_title">کارٹن
                                    سائز ڈسٹریبیوشن کنفیگ</h4>
                                <form id="form-save-carton-assortment">
                                    <div class="pos-field-row" style="grid-template-columns: 1fr 1fr 2fr;">
                                        <div class="pos-input-group">
                                            <label data-i18n="th_article">آرٹیکل کوڈ</label>
                                            <input type="text" id="carton-article-code" class="pos-input" required
                                                placeholder="JOG-102">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_assort_name">اسارٹمنٹ نام</label>
                                            <input type="text" id="carton-assortment-name" class="pos-input" required
                                                placeholder="Standard Mix A">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_carton_sizes">سائز 6–12 (فی کارٹن جوڑے)</label>
                                            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:5px;">
                                                <?php for ($s = 6; $s <= 12; $s++): ?>
                                                    <div style="text-align:center;"><span
                                                            style="font-size:10px;color:var(--text-muted)"><?php echo $s; ?></span>
                                                        <input type="number" class="carton-size-dist pos-input"
                                                            data-size="<?php echo $s; ?>" value="0" min="0"
                                                            style="width:48px;padding:4px;text-align:center;">
                                                    </div>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="pos-btn pos-btn-success" style="margin-top:12px;"
                                        data-i18n="btn_save_carton">💾 کارٹن اسارٹمنٹ محفوظ کریں</button>
                                </form>
                                <div class="table-wrapper" style="margin-top:15px; max-height:220px;">
                                    <table class="pos-data-table" id="carton-assortments-table">
                                        <thead>
                                            <tr>
                                                <th data-i18n="th_article">آرٹیکل</th>
                                                <th data-i18n="th_assort_name">نام</th>
                                                <th data-i18n="th_pairs_carton">کل جوڑے/کارٹن</th>
                                                <th data-i18n="th_distribution">ڈسٹریبیوشن</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- View Stock Sub Panel Dynamic -->
                            <div id="inventory-view-stock-subview"
                                style="display:none; flex:1; overflow:hidden; flex-direction:column; margin-top:15px;">
                                <div class="table-wrapper">
                                    <table class="pos-data-table" id="inventory-global-stock-table">
                                        <thead>
                                            <tr>
                                                <th data-i18n="th_article">آرٹیکل کوڈ</th>
                                                <th data-i18n="th_description_col">آرٹیکل ڈسکرپشن</th>
                                                <th data-i18n="th_color">رنگ</th>
                                                <th data-i18n="th_size">سائز</th>
                                                <th data-i18n="th_stock_pairs">موجودہ اسٹاک (جوڑے)</th>
                                                <th data-i18n="th_barcode">جنریٹڈ بارکوڈ اسٹرنگ</th>
                                                <th data-i18n="th_action_hub">ایکشن ہب</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Fetched dynamically -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </section>



                    <!-- MODULE 3: EXHAUSTIVE CORE BILLING INTERFACE PANEL -->
                    <section id="billing-module-panel" class="pos-view-panel">
                        <div class="billing-split-layout">
                            <!-- Left Item Builder and Grid Bucket -->
                            <div class="panel-card">
                                <div class="pos-field-row" style="grid-template-columns: 140px 1fr 150px;">
                                    <div class="pos-input-group" style="position:relative;">
                                        <label data-i18n="lbl_barcode">بارکوڈ / آرٹیکل کوڈ (F3)</label>
                                        <div style="display:flex; gap:5px;">
                                            <input type="text" id="billing-sku-search" class="pos-input"
                                                data-i18n-placeholder="ph_barcode" placeholder="مثال: JOG101" autocomplete="off"
                                                style="flex:1;">
                                            <button type="button" id="btn-sku-search-trigger" class="pos-btn"
                                                style="padding:0 12px; height:42px;">🔍</button>
                                        </div>
                                        <div id="billing-search-preview-area"
                                            style="display:none; margin-top:5px; font-size:12px; color:var(--accent-glow); padding:5px; background:rgba(255,255,255,0.05); border-radius:4px;">
                                            <span id="preview-art-title" style="font-weight:bold;"></span> —
                                            <span data-i18n="lbl_price_preview">قیمت:</span> <span id="preview-art-price"
                                                class="branding-highlight"></span>
                                        </div>
                                    </div>
                                    <div class="pos-input-group">
                                        <label data-i18n="lbl_customer_search">گاہک تلاش کریں (نام یا فون نمبر) (F2)</label>
                                        <input type="text" id="billing-customer-search" class="pos-input"
                                            data-i18n-placeholder="ph_customer_search"
                                            placeholder="ٹائپ کریں اور گاہک منتخب کریں..." autocomplete="off">
                                        <div id="customer-search-results-box"
                                            style="position:absolute; background:#1e293b; border:1px solid var(--glass-border); width:95%; max-height:200px; overflow-y:auto; z-index:999; display:none; top:65px; border-radius:6px;">
                                        </div>
                                    </div>
                                    <div class="pos-input-group" style="justify-content: flex-end;">
                                        <button class="pos-btn pos-btn-success" id="btn-quick-add-cust-modal" type="button"
                                            style="height:42px;" data-i18n="btn_new_customer">+ نیا گاہک (F2)</button>
                                    </div>
                                </div>

                                <!-- Realtime Injected Matrix Entry Area -->
                                <div id="billing-matrix-injection-zone"
                                    style="display:none; margin-bottom:15px; background:rgba(56, 189, 248, 0.05); padding:12px; border-radius:8px; border:1px solid rgba(56,189,248,0.2);">
                                    <h4 style="font-size:13px; color:var(--accent-glow); margin-bottom:5px;"><span
                                            data-i18n="matrix_grid_title">سائز میٹرکس کوانٹٹی ایلوکیشن گرڈ:</span> <span
                                            id="matrix-active-title"></span></h4>
                                    <div class="matrix-allocation-container" id="matrix-grid-fields"></div>
                                    <div
                                        style="margin-top:10px; display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; justify-content:space-between;">
                                        <div class="pos-input-group" style="flex:1; min-width:200px;">
                                            <label data-i18n="lbl_carton_assort">کارٹن اسارٹمنٹ (ہول سیل)</label>
                                            <select id="billing-carton-assortment-select" class="pos-input">
                                                <option value="" data-i18n="opt_no_carton">— کارٹن نہیں —</option>
                                            </select>
                                        </div>
                                        <div class="pos-input-group" style="width:120px;">
                                            <label data-i18n="lbl_carton_qty">کارٹن تعداد</label>
                                            <input type="number" id="billing-carton-qty" class="pos-input" value="1" min="1">
                                        </div>
                                        <button type="button" class="pos-btn pos-btn-secondary" id="btn-append-carton-to-bucket"
                                            style="padding:6px 15px; font-size:12px;" data-i18n="btn_add_carton">📦 کارٹن شامل
                                            کریں</button>
                                        <button type="button" class="pos-btn" id="btn-append-matrix-to-bucket"
                                            style="padding:6px 15px; font-size:12px;" data-i18n="btn_add_grid">گرڈ کو بل میں
                                            شامل کریں (Enter)</button>
                                    </div>
                                </div>

                                <!-- Invoice Cart Item Bucket Table -->
                                <div class="table-wrapper">
                                    <table class="pos-data-table" id="billing-bucket-table">
                                        <thead>
                                            <tr>
                                                <th data-i18n="th_article">آرٹیکل کوڈ</th>
                                                <th data-i18n="th_color">رنگ (Color)</th>
                                                <th data-i18n="th_size">سائز (Size)</th>
                                                <th data-i18n="th_mode">موڈ</th>
                                                <th data-i18n="th_qty">مقدار (Qty)</th>
                                                <th data-i18n="th_unit_price">قیمت فی جوڑا</th>
                                                <th data-i18n="th_discount">ڈسکاؤنٹ %</th>
                                                <th data-i18n="th_total">کل رقم</th>
                                                <th data-i18n="th_action">ایکشن</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Dynamically populated via script -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Right Checkout Meta Calculations Card -->
                            <div class="panel-card">
                                <h3 style="font-size:16px; margin-bottom:15px; border-bottom:1px solid var(--glass-border); padding-bottom:8px;"
                                    data-i18n="checkout_title">بلنگ اینڈ فائنل پیمنٹ چیک آؤٹ</h3>

                                <!-- Loaded Active Customer Profile Summary -->
                                <div id="active-customer-card"
                                    style="background:rgba(255,255,255,0.02); padding:12px; border-radius:6px; border:1px solid var(--glass-border); margin-bottom:15px;">
                                    <input type="hidden" id="selected-customer-id" value="0">
                                    <p style="font-size:13px;"><span data-i18n="lbl_customer">گاہک:</span> <strong
                                            id="lbl-cust-name" class="branding-highlight">عام گاہک (Walk-in)</strong></p>
                                    <p style="font-size:12px; color:var(--text-muted); margin-top:3px;"><span
                                            data-i18n="lbl_old_balance">موجودہ سابقہ ادھار کھاتہ بقایا:</span> <span
                                            id="lbl-cust-balance">0.00</span> PKR</p>
                                    <p style="font-size:12px; color:var(--text-muted);"><span data-i18n="lbl_credit_limit">کریڈٹ
                                            لمٹ حد:</span> <span id="lbl-cust-limit">0.00</span> PKR</p>
                                </div>

                                <div class="pos-input-group" style="margin-bottom:12px;">
                                    <label data-i18n="lbl_payment_type">ادائیگی کی قسم (Payment Type)</label>
                                    <select id="checkout-payment-type" class="pos-input">
                                        <option value="Cash" data-i18n="pay_cash">نقد رقم (Pure Cash)</option>
                                        <option value="Credit" data-i18n="pay_credit">مکمل ادھار کھاتہ (Pure Credit)</option>
                                        <option value="Partial" data-i18n="pay_partial">مکس ادائیگی (Partial Payment)</option>
                                    </select>
                                </div>

                                <div class="pos-field-row">
                                    <div class="pos-input-group">
                                        <label data-i18n="lbl_cash_paid">وصول شدہ نقد (Cash Paid)</label>
                                        <input type="number" id="checkout-cash-paid" class="pos-input" value="0" min="0"
                                            step="0.01">
                                    </div>
                                    <div class="pos-input-group">
                                        <label data-i18n="lbl_due">ادھار بقایا رقم</label>
                                        <input type="number" id="checkout-due-amount" class="pos-input" value="0" readonly
                                            style="background:rgba(0,0,0,0.4); color:var(--accent-danger);">
                                    </div>
                                </div>

                                <div class="pos-input-group" id="due-date-wrapper" style="display:none; margin-bottom:15px;">
                                    <label data-i18n="lbl_due_date">ادھار واپسی کی مقررہ تاریخ (Due Date)</label>
                                    <input type="date" id="checkout-due-date" class="pos-input">
                                </div>

                                <div class="pos-input-group" style="margin-bottom:15px;">
                                    <label data-i18n="lbl_flat_discount">اضافی فلیٹ بل ڈسکاؤنٹ (PKR)</label>
                                    <input type="number" id="checkout-flat-discount" class="pos-input" value="0">
                                </div>

                                <!-- Financial Accumulations Block -->
                                <div class="summary-block">
                                    <div class="summary-line"><span data-i18n="sum_total_qty">آئٹمز کی کل تعداد:</span><strong
                                            id="summary-total-qty">0</strong></div>
                                    <div class="summary-line"><span data-i18n="sum_gross">مجموعی رقم (Gross):</span><strong
                                            id="summary-gross-amount">0.00</strong></div>
                                    <div class="summary-line"><span data-i18n="sum_old_out">سابقہ پرانا بقایا:</span><strong
                                            id="summary-old-outstanding">0.00</strong></div>
                                    <div class="summary-total"><span data-i18n="sum_net">کل قابلِ ادا (Net):</span><span
                                            id="summary-net-payable">0.00</span></div>
                                    <div class="summary-line" style="margin-top:10px; color:var(--accent-success);"><span
                                            data-i18n="sum_new_khata">نیا فائنل بقایا (New Khata):</span><strong
                                            id="summary-new-outstanding">0.00</strong></div>
                                </div>

                                <button class="pos-btn pos-btn-success" id="btn-finalize-invoice-execution"
                                    style="width:100%; height:50px; font-size:16px; margin-top:15px;">
                                    <span data-i18n="btn_finalize">💾 بل فائنل اور پرنٹ کریں (Enter)</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- MODULE 4 & 4.5: CUSTOMER KHATA AND RUNNING ACCOUNT (PRACHAL) -->
                    <section id="khata-prachal-panel" class="pos-view-panel">
                        <div class="panel-card" style="height:calc(100vh - 145px);">
                            <h3 data-i18n="prachal_title">روایتی کسٹمر پراچال سیل اور کھاتہ لیجر مینجمنٹ</h3>

                            <div class="pos-field-row"
                                style="grid-template-columns: 2fr 1fr 1fr 1fr; margin-top:15px; align-items: flex-end;">
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_filter_customer">فلٹر برائے مخصوص گاہک تلاش کریں</label>
                                    <input type="text" id="prachal-customer-search-input" class="pos-input"
                                        data-i18n-placeholder="ph_prachal_customer"
                                        placeholder="گاہک کا نام یا فون درج کریں...">
                                    <input type="hidden" id="prachal-active-customer-id" value="0">
                                </div>
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_sale_mode">فلٹر قسم (Sale Mode)</label>
                                    <select id="prachal-filter-mode" class="pos-input">
                                        <option value="all" data-i18n="opt_all_bills">تمام بلز (Retail + Wholesale)</option>
                                        <option value="Retail" data-i18n="opt_retail_only">صرف ریٹیل سیلز</option>
                                        <option value="Wholesale" data-i18n="opt_wholesale_only">صرف ہول سیل ڈسٹری بیوشن
                                        </option>
                                    </select>
                                </div>
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_credit_filter">صرف ادھار فلٹر</label>
                                    <select id="prachal-filter-credit" class="pos-input">
                                        <option value="all" data-i18n="opt_all_payments">تمام ادائیگی اقسام</option>
                                        <option value="credit_only" data-i18n="opt_credit_only">صرف ادھار کھاتہ بلز</option>
                                    </select>
                                </div>
                                <div>
                                    <button type="button" class="pos-btn" id="btn-fetch-prachal-ledger"
                                        style="width:100%; height:42px;" data-i18n="btn_load_prachal">پراچال ڈیٹا لوڈ
                                        کریں</button>
                                </div>
                            </div>

                            <div id="prachal-profile-meta-header"
                                style="margin-top:15px; padding:12px; background:rgba(255,255,255,0.02); border-radius:6px; display:none; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                                <span><span data-i18n="meta_selected">سلیکٹڈ کسٹمر:</span> <strong id="prachal-meta-name"
                                        class="branding-highlight">-</strong></span>
                                <span><span data-i18n="meta_phone">فون:</span> <strong id="prachal-meta-phone">-</strong></span>
                                <span><span data-i18n="meta_cnic">شناختی کارڈ:</span> <strong
                                        id="prachal-meta-cnic">-</strong></span>
                                <span><span data-i18n="meta_balance">کل کرنٹ کھاتہ بیلنس:</span> <strong
                                        id="prachal-meta-balance" style="color:var(--accent-danger)">0.00</strong></span>
                            </div>

                            <div id="khata-recovery-box"
                                style="margin-top:15px; padding:15px; border:1px dashed var(--accent-success); border-radius:8px; display:none;">
                                <h4 style="font-size:14px; color:var(--accent-success); margin-bottom:10px;"
                                    data-i18n="recovery_title">💵 ادھار وصولی (Recovery)</h4>
                                <form id="form-khata-recovery" class="pos-field-row"
                                    style="grid-template-columns: 1fr 2fr auto; align-items:flex-end;">
                                    <div class="pos-input-group">
                                        <label data-i18n="lbl_recovery_amount">وصول شدہ رقم (PKR)</label>
                                        <input type="number" id="recovery-amount" class="pos-input" min="1" required>
                                    </div>
                                    <div class="pos-input-group">
                                        <label data-i18n="lbl_recovery_note">نوٹ / تفصیل</label>
                                        <input type="text" id="recovery-note" class="pos-input"
                                            data-i18n-placeholder="ph_recovery_note" placeholder="نقد وصولی، بینک ٹرانسفر...">
                                    </div>
                                    <button type="submit" class="pos-btn pos-btn-success" style="height:42px;"
                                        data-i18n="btn_post_recovery">وصولی پوسٹ کریں</button>
                                </form>
                            </div>

                            <div class="table-wrapper">
                                <table class="pos-data-table" id="prachal-main-ledger-table">
                                    <thead>
                                        <tr>
                                            <th data-i18n="th_date">تاریخ / وقت</th>
                                            <th data-i18n="th_invoice">بل / واؤچر نمبر</th>
                                            <th data-i18n="th_description">تفصیل ٹرانزیکشن</th>
                                            <th data-i18n="th_type">ٹائپ</th>
                                            <th data-i18n="th_debit">نام ڈیبٹ (نام)</th>
                                            <th data-i18n="th_credit">جمع کریڈٹ (وصولی)</th>
                                            <th data-i18n="th_running">رننگ بیلنس (پراچال بقایا)</th>
                                            <th data-i18n="th_view">تفصیل دیکھیں</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="8" style="text-align:center; color:var(--text-muted);"
                                                data-i18n="prachal_empty">براہ کرم اوپر گاہک منتخب کر کے کھاتہ یا پراچال ہسٹری
                                                لوڈ کریں۔</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>



                    <!-- MODULE 5: CLAIMS & RETURNS -->
                    <section id="claims-module-panel" class="pos-view-panel">
                        <div class="panel-card" style="height:calc(100vh - 145px);">
                            <h3 data-i18n="claims_title">کلیم، واپسی اور کلیم اسٹاک (Ctrl+C)</h3>
                            <div class="pos-sub-tabs">
                                <button type="button" class="pos-sub-tab active" data-sub="claims-sub"
                                    data-i18n="tab_claims">کلیمز</button>
                                <button type="button" class="pos-sub-tab" data-sub="returns-sub" data-i18n="tab_returns">سیل
                                    واپسی</button>
                            </div>
                            <div id="claims-sub" class="pos-sub-panel active">
                                <form id="form-submit-customer-claim">
                                    <div class="pos-field-row" style="grid-template-columns: repeat(3, 1fr);">
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_orig_invoice">اصل سیل بل نمبر (Invoice Ref)</label>
                                            <input type="text" id="claim-invoice-number" class="pos-input" required
                                                placeholder="مثال: INV-10001">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_affected_article">متاثرہ آرٹیکل کوڈ</label>
                                            <input type="text" id="claim-article-code" class="pos-input" required
                                                placeholder="JOG101">
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_size_color">سائز / رنگ</label>
                                            <div style="display:flex; gap:5px;">
                                                <input type="text" id="claim-size" class="pos-input" placeholder="08" required
                                                    style="width:40%;">
                                                <input type="text" id="claim-color" class="pos-input" placeholder="BLK" required
                                                    style="width:60%;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="pos-field-row" style="grid-template-columns: 1fr 2fr; margin-top:10px;">
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_claim_type">کلیم کی لاجک قسم</label>
                                            <select id="claim-type-select" class="pos-input">
                                                <option value="Defective_Soling" data-i18n="claim_sole">سول اکھڑ جانا
                                                    (Defective)</option>
                                                <option value="Stitching_Issue" data-i18n="claim_stitch">سلائی خرابی</option>
                                                <option value="Size_Replacement" data-i18n="claim_size">سائز تبدیل گاہک پسند
                                                </option>
                                            </select>
                                        </div>
                                        <div class="pos-input-group">
                                            <label data-i18n="lbl_remarks">ریمارکس / ڈسکرپشن اور تصفیہ ایکشن</label>
                                            <input type="text" id="claim-remarks" class="pos-input"
                                                placeholder="مال فیکٹری واپس بھیجا جائے گا یا موقع پر نیا پیئر دیا گیا...">
                                        </div>
                                    </div>
                                    <button type="submit" class="pos-btn pos-btn-danger" style="margin-top:12px;"
                                        data-i18n="btn_submit_claim">🛠 کلیم انٹری درج کر کے کلیم اسٹاک میں منتقل کریں</button>
                                </form>

                                <div class="table-wrapper" style="margin-top:20px;">
                                    <table class="pos-data-table" id="global-claims-log-table">
                                        <thead>
                                            <tr>
                                                <th data-i18n="th_claim_id">کلیم ID</th>
                                                <th data-i18n="th_customer">گاہک</th>
                                                <th data-i18n="th_article">آرٹیکل</th>
                                                <th data-i18n="th_issue">مسئلہ لاجک</th>
                                                <th data-i18n="th_status">اسٹیٹس</th>
                                                <th data-i18n="th_date">تاریخ</th>
                                                <th data-i18n="th_action">ایکشن</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                            <div id="returns-sub" class="pos-sub-panel">
                                <form id="form-process-sale-return" style="margin-top:10px;">
                                    <div class="pos-field-row" style="grid-template-columns: repeat(4, 1fr);">
                                        <div class="pos-input-group"><label data-i18n="lbl_invoice">بل نمبر</label><input
                                                type="text" id="ret-invoice" class="pos-input" required></div>
                                        <div class="pos-input-group"><label data-i18n="th_article">آرٹیکل</label><input
                                                type="text" id="ret-article" class="pos-input" required></div>
                                        <div class="pos-input-group"><label data-i18n="th_size">سائز</label><input type="text"
                                                id="ret-size" class="pos-input" required></div>
                                        <div class="pos-input-group"><label data-i18n="th_color">رنگ</label><input type="text"
                                                id="ret-color" class="pos-input" required></div>
                                    </div>
                                    <div class="pos-field-row" style="grid-template-columns: 1fr 1fr 2fr; margin-top:10px;">
                                        <div class="pos-input-group"><label data-i18n="th_qty">مقدار</label><input type="number"
                                                id="ret-qty" class="pos-input" value="1" min="1"></div>
                                        <div class="pos-input-group"><label data-i18n="lbl_refund">ریفنڈ (PKR)</label><input
                                                type="number" id="ret-refund" class="pos-input" value="0"></div>
                                        <div class="pos-input-group"><label data-i18n="lbl_reason">وجہ</label><input type="text"
                                                id="ret-reason" class="pos-input" data-i18n-placeholder="ph_return_reason"
                                                placeholder="سائز تبدیلی، خرابی..."></div>
                                    </div>
                                    <button type="submit" class="pos-btn pos-btn-danger" style="margin-top:10px;"
                                        data-i18n="btn_return">↩ واپسی + اسٹاک بحالی</button>
                                </form>
                                <div class="table-wrapper" style="margin-top:15px;">
                                    <table class="pos-data-table" id="returns-log-table">
                                        <thead>
                                            <tr>
                                                <th data-i18n="th_date">تاریخ</th>
                                                <th data-i18n="lbl_invoice">بل</th>
                                                <th data-i18n="th_article">آرٹیکل</th>
                                                <th data-i18n="lbl_size_color">سائز/رنگ</th>
                                                <th data-i18n="th_qty">Qty</th>
                                                <th data-i18n="lbl_refund">ریفنڈ</th>
                                                <th data-i18n="th_customer">گاہک</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </section>


                    <!-- MODULE 6: PROFIT AND LOSS TRACKER -->
                    <section id="profit-loss-panel" class="pos-view-panel">
                        <div class="panel-card" style="height:calc(100vh - 145px);">
                            <h3 data-i18n="pl_title">لائیو نیٹ پرافٹ اور لاس سٹیٹمنٹ (FIFO باقاعدہ فریم ورک)</h3>

                            <div class="pos-field-row" style="grid-template-columns: repeat(4, 1fr); margin-top:15px;">
                                <div
                                    style="background:rgba(16, 185, 129, 0.1); border:1px solid var(--accent-success); padding:15px; border-radius:8px; text-align:center;">
                                    <h5 style="color:var(--text-muted); font-size:12px;" data-i18n="pl_gross">مجموعی آمدن فروخت
                                        (Gross Sales)</h5>
                                    <h2 id="pl-lbl-gross-sales" style="margin-top:5px; color:var(--accent-success)">0.00</h2>
                                </div>
                                <div
                                    style="background:rgba(255, 255, 255, 0.02); border:1px solid var(--glass-border); padding:15px; border-radius:8px; text-align:center;">
                                    <h5 style="color:var(--text-muted); font-size:12px;" data-i18n="pl_cogs">لاگتِ فروخت مال
                                        (COGS - FIFO)</h5>
                                    <h2 id="pl-lbl-cogs" style="margin-top:5px;">0.00</h2>
                                </div>
                                <div
                                    style="background:rgba(239, 68, 68, 0.1); border:1px solid var(--accent-danger); padding:15px; border-radius:8px; text-align:center;">
                                    <h5 style="color:var(--text-muted); font-size:12px;" data-i18n="pl_expenses">مجموعی کاروباری
                                        اخراجات (Expenses)</h5>
                                    <h2 id="pl-lbl-expenses" style="margin-top:5px; color:var(--accent-danger)">0.00</h2>
                                </div>
                                <div
                                    style="background:rgba(56, 189, 248, 0.15); border:1px solid var(--accent-glow); padding:15px; border-radius:8px; text-align:center;">
                                    <h5 style="color:var(--text-muted); font-size:12px;" data-i18n="pl_net">خالص منافع (Net Live
                                        Profit)</h5>
                                    <h2 id="pl-lbl-net-profit" style="margin-top:5px; color:var(--accent-glow)">0.00</h2>
                                </div>
                            </div>

                            <div class="billing-split-layout" style="margin-top:20px; flex:1;">
                                <div class="panel-card" style="padding:10px; background:transparent; border:none;">
                                    <h4 data-i18n="expense_form_title">روزانہ متفرق اخراجات کی انٹری فارم</h4>
                                    <form id="form-pos-log-expense" style="margin-top:10px;">
                                        <div class="pos-input-group" style="margin-bottom:10px;">
                                            <label data-i18n="lbl_exp_title">تفصیل خرچہ (Expense Title)</label>
                                            <input type="text" id="exp-title" class="pos-input" required
                                                data-i18n-placeholder="ph_exp_title"
                                                placeholder="مثال: دکان کا کرایہ، بجلی بل، چائے چارجز">
                                        </div>
                                        <div class="pos-field-row">
                                            <div class="pos-input-group">
                                                <label data-i18n="lbl_amount">رقم (PKR)</label>
                                                <input type="number" id="exp-amount" class="pos-input" required>
                                            </div>
                                            <div class="pos-input-group">
                                                <label data-i18n="lbl_exp_category">خرچے کی کیٹیگری</label>
                                                <select id="exp-category" class="pos-input">
                                                    <option value="Utilities" data-i18n="cat_utilities">بجلی / افادیت</option>
                                                    <option value="Rent" data-i18n="cat_rent">دکان کرایہ</option>
                                                    <option value="Staff_Wages" data-i18n="cat_wages">ملازمین تنخواہ</option>
                                                    <option value="Refreshment" data-i18n="cat_refreshment">چائے پانی و متفرق
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                        <button type="submit" class="pos-btn pos-btn-danger" style="margin-top:10px;"
                                            data-i18n="btn_save_expense">💾 خرچہ رجسٹر کریں</button>
                                    </form>
                                </div>

                                <div class="panel-card" style="padding:10px; background:transparent; border:none;">
                                    <h4 data-i18n="dead_stock_title">ڈیڈ اسٹاک الرٹ مانیٹر (30/60/90 دنوں سے غیر متحرک مال)</h4>
                                    <div class="table-wrapper" style="margin-top:10px;">
                                        <table class="pos-data-table" id="pl-dead-stock-table">
                                            <thead>
                                                <tr>
                                                    <th data-i18n="th_article">آرٹیکل</th>
                                                    <th data-i18n="lbl_size_color">رنگ / سائز</th>
                                                    <th data-i18n="th_remaining">باقیماندہ مقدار</th>
                                                    <th data-i18n="th_days_idle">دنوں سے غیر متحرک</th>
                                                    <th data-i18n="th_advice">مشورہ ایکشن</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <!-- Dynamically generated dead inventory recommendations -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>




                    <!-- MODULE 9: REPORTS CENTER CONTROLLER -->
                    <section id="reports-center-panel" class="pos-view-panel">
                        <div class="panel-card" style="height:calc(100vh - 145px);">
                            <h3 data-i18n="reports_title">سنٹرلائزڈ بزنس انٹیلیجنس رپورٹس سینٹر</h3>
                            <div
                                style="display:grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap:15px; margin-top:15px;">
                                <div
                                    style="background:rgba(255,255,255,0.02); padding:20px; border:1px solid var(--glass-border); border-radius:8px; text-align:center;">
                                    <h4 data-i18n="report_sales">آرٹیکل وائز سیلز سمری</h4>
                                    <button class="pos-btn pos-btn-secondary id-trigger-report" data-type="sales_article"
                                        style="margin-top:10px; width:100%;" data-i18n="btn_generate_report">رپورٹ جنریٹ
                                        کریں</button>
                                </div>
                                <div
                                    style="background:rgba(255,255,255,0.02); padding:20px; border:1px solid var(--glass-border); border-radius:8px; text-align:center;">
                                    <h4 data-i18n="report_khata">کل بقایا ادھار کھاتہ لسٹ</h4>
                                    <button class="pos-btn pos-btn-secondary id-trigger-report" data-type="khata_outstanding"
                                        style="margin-top:10px; width:100%;" data-i18n="btn_generate_report">رپورٹ جنریٹ
                                        کریں</button>
                                </div>
                                <div
                                    style="background:rgba(255,255,255,0.02); padding:20px; border:1px solid var(--glass-border); border-radius:8px; text-align:center;">
                                    <h4 data-i18n="report_stock">اسٹاک پوزیشن (کارٹن/پیئرز)</h4>
                                    <button class="pos-btn pos-btn-secondary id-trigger-report" data-type="stock_status"
                                        style="margin-top:10px; width:100%;" data-i18n="btn_generate_report">رپورٹ جنریٹ
                                        کریں</button>
                                </div>
                                <div
                                    style="background:rgba(255,255,255,0.02); padding:20px; border:1px solid var(--glass-border); border-radius:8px; text-align:center;">
                                    <h4 data-i18n="report_claims">کلیمز سمری</h4>
                                    <button class="pos-btn pos-btn-secondary id-trigger-report" data-type="claims_summary"
                                        style="margin-top:10px; width:100%;" data-i18n="btn_generate_report">رپورٹ جنریٹ
                                        کریں</button>
                                </div>
                                <div
                                    style="background:rgba(255,255,255,0.02); padding:20px; border:1px solid var(--glass-border); border-radius:8px; text-align:center;">
                                    <h4 data-i18n="report_returns">سیل واپسی رپورٹ</h4>
                                    <button class="pos-btn pos-btn-secondary id-trigger-report" data-type="returns_summary"
                                        style="margin-top:10px; width:100%;" data-i18n="btn_generate_report">رپورٹ جنریٹ
                                        کریں</button>
                                </div>
                                <div
                                    style="background:rgba(255,255,255,0.02); padding:20px; border:1px solid var(--glass-border); border-radius:8px; text-align:center;">
                                    <h4 data-i18n="report_supplier">سپلائر لیجر</h4>
                                    <button class="pos-btn pos-btn-secondary id-trigger-report" data-type="supplier_ledger"
                                        style="margin-top:10px; width:100%;" data-i18n="btn_generate_report">رپورٹ جنریٹ
                                        کریں</button>
                                </div>
                            </div>
                            <div class="table-wrapper" style="margin-top:20px;">
                                <table class="pos-data-table" id="reports-output-table">
                                    <thead>
                                        <tr>
                                            <th data-i18n="th_report_cols">تفصیل کالمز ڈیٹا</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td style="color:var(--text-muted)" data-i18n="reports_hint">کسی بھی آپشن پر کلک کر
                                                کے فوری لائیو ایگزیکٹو ڈیٹا حاصل کریں۔</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                </main>

                <!-- INTERACTIVE MODAL FOR QUICK NEW CUSTOMER ACQUISITION (F2) -->
                <div class="pos-modal-overlay" id="modal-quick-customer-add">
                    <div class="pos-modal-box">
                        <div class="pos-modal-header">
                            <span data-i18n="modal_customer_title">➕ نئے مستقل گاہک کا کھاتہ اکاؤنٹ بنائیں</span>
                            <span style="cursor:pointer;" class="btn-close-modal-handler">&times;</span>
                        </div>
                        <form id="form-modal-execute-add-customer">
                            <div class="pos-field-row">
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_cust_name">گاہک کا پورا نام (لازمی)</label>
                                    <input type="text" id="m-cust-name" class="pos-input" required
                                        placeholder="مثال: حاجی محمد خان">
                                </div>
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_cust_phone">موبائل نمبر (واٹس ایپ الرٹس کے لیے لازمی)</label>
                                    <input type="text" id="m-cust-phone" class="pos-input" required
                                        placeholder="مثال: 03199648081">
                                </div>
                            </div>
                            <div class="pos-field-row">
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_cust_cnic">قومی شناختی کارڈ نمبر (CNIC - اختیاری)</label>
                                    <input type="text" id="m-cust-cnic" class="pos-input" placeholder="17301-XXXXXXX-X">
                                </div>
                                <div class="pos-input-group">
                                    <label data-i18n="lbl_cust_limit">ادھار کی حد فکس کریں (Credit Limit)</label>
                                    <input type="number" id="m-cust-limit" class="pos-input" value="100000">
                                </div>
                            </div>
                            <div class="pos-input-group" style="margin-bottom:20px;">
                                <label data-i18n="lbl_cust_address">مکمل تجارتی پتہ / مارکیٹ لوکیشن</label>
                                <input type="text" id="m-cust-address" class="pos-input" placeholder="منڈئ بازار، پشاور">
                            </div>
                            <div style="text-align:right; display:flex; gap:10px; justify-content:flex-end;">
                                <button type="button" class="pos-btn pos-btn-secondary btn-close-modal-handler"
                                    data-i18n="btn_cancel">کینسل کریں</button>
                                <button type="submit" class="pos-btn pos-btn-success" data-i18n="btn_register_customer">💾 کسٹمر
                                    رجسٹر کر کے منسلک کریں</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- MANDATORY SECURITY & BRANDING PERSISTENT FOOTER STRIP -->
                <footer id="mandatory-app-footer">
                    <div><span data-i18n="footer_status">اسٹیٹس:</span> <strong style="color:var(--accent-success)"
                            data-i18n="footer_secure">● سیکیور لوکل انجن</strong> | <span data-i18n="footer_db">ڈیٹا بیس:
                            WordPress MySQL</span></div>
                    <div>Enterprise Footwear POS Solution | <span
                            class="branding-highlight"><?php echo esc_html(SHOE_POS_BRANDING); ?></span></div>
                </footer>

            </div>
            <div id="shoepos-print-root" style="display:none;"></div>

            <!-- =====================================================================================
             PHASE 4: THE NO-MOUSE KEYBOARD DICTATORSHIP ENGINE & AJAX RUNTIMES
             ===================================================================================== -->
            <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
            <script>window.SHOEPOS_I18N = <?php echo wp_json_encode(shoepos_i18n_export_for_js()); ?>;</script>
            <script src="<?php echo esc_url(SHOE_POS_URL . 'assets/shoepos-i18n.js'); ?>"></script>
            <script>
                jQuery(document).ready(function ($) {
                    // AJAX + state must exist before i18n init (avoids ReferenceError that breaks all handlers)
                    const ajaxUrl = '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';
                    const posSecurityNonce = '<?php echo esc_js(wp_create_nonce('shoepos_security_validation')); ?>';

                    let activeBillingMode = 'Retail';
                    let posInvoiceCartBucket = [];
                    let currentFetchedMatrixRows = [];
                    let currentArticleMeta = { min_wholesale_qty: 12, article_code: '' };
                    let cartonAssortmentsList = [];
                    let cashReceivedWasEdited = false;
                    let lastAutoCashPaid = '0.00';

                    window.shoeposGetBillingMode = function () { return activeBillingMode; };

                    function shoeposAjax(extra) {
                        return Object.assign({ lang: getShoeposLang(), security: posSecurityNonce }, extra || {});
                    }

                    function shoeposPost(url, data, callback) {
                        return $.ajax({
                            url: url,
                            type: 'POST',
                            data: shoeposAjax(data),
                            success: callback
                        });
                    }

                    function setWalkinCustomerLabel() {
                        if (($('#selected-customer-id').val() || '0') === '0') {
                            $('#lbl-cust-name').text(shoeposT('walkin_customer'));
                        }
                    }

                    function formatMoney(amount) {
                        amount = parseFloat(amount);
                        if (!isFinite(amount) || amount < 0) amount = 0;
                        return amount.toFixed(2);
                    }

                    function setAutoCashPaid(amount) {
                        lastAutoCashPaid = formatMoney(amount);
                        $('#checkout-cash-paid').val(lastAutoCashPaid);
                    }

                    function readCashPaid() {
                        let cashPaid = parseFloat($('#checkout-cash-paid').val());
                        if (!isFinite(cashPaid) || cashPaid < 0) cashPaid = 0;
                        return cashPaid;
                    }

                    function recalculateCompleteCartSummary() {
                        let totalQty = 0;
                        let grossAmount = 0;

                        posInvoiceCartBucket.forEach(item => {
                            totalQty += item.quantity;
                            grossAmount += item.line_total;
                        });

                        let oldOutstanding = parseFloat($('#summary-old-outstanding').text()) || 0;
                        let flatDiscount = parseFloat($('#checkout-flat-discount').val()) || 0;
                        let netPayable = Math.max(0, grossAmount - flatDiscount);

                        $('#summary-total-qty').text(totalQty);
                        $('#summary-gross-amount').text(grossAmount.toFixed(2));
                        $('#summary-net-payable').text(netPayable.toFixed(2));

                        let payType = $('#checkout-payment-type').val();
                        if (payType === 'Cash') {
                            $('#checkout-cash-paid').prop('readonly', false);
                            if (!cashReceivedWasEdited || $('#checkout-cash-paid').val() === lastAutoCashPaid) {
                                setAutoCashPaid(netPayable);
                            }
                            let cashPaid = readCashPaid();
                            let dueAmt = Math.max(0, netPayable - cashPaid);
                            $('#checkout-due-amount').val(dueAmt.toFixed(2));
                            $('#summary-new-outstanding').text((oldOutstanding + dueAmt).toFixed(2));
                            $('#due-date-wrapper').toggle(dueAmt > 0);
                        } else if (payType === 'Credit') {
                            cashReceivedWasEdited = false;
                            setAutoCashPaid(0);
                            $('#checkout-cash-paid').prop('readonly', true);
                            $('#checkout-due-amount').val(netPayable.toFixed(2));
                            $('#summary-new-outstanding').text((oldOutstanding + netPayable).toFixed(2));
                            $('#due-date-wrapper').show();
                        } else if (payType === 'Partial') {
                            $('#checkout-cash-paid').prop('readonly', false);
                            if (!cashReceivedWasEdited && $('#checkout-cash-paid').val() === lastAutoCashPaid) {
                                setAutoCashPaid(0);
                            }
                            let cashPaid = readCashPaid();
                            let dueAmt = Math.max(0, netPayable - cashPaid);
                            $('#checkout-due-amount').val(dueAmt.toFixed(2));
                            $('#summary-new-outstanding').text((oldOutstanding + dueAmt).toFixed(2));
                            $('#due-date-wrapper').show();
                        }
                    }

                    initShoeposLanguage();
                    setWalkinCustomerLabel();

                    function shoeposPrintInvoice(invoiceNumber) {
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_get_invoice_print',
                            invoice_number: invoiceNumber
                        }), function (res) {
                            if (!res.success) return;
                            const s = res.data.sale;
                            const items = res.data.items;
                            let rows = '';
                            items.forEach(it => {
                                rows += `<tr><td>${it.article_code}</td><td>${it.color}</td><td>${it.size}</td><td>${it.quantity}</td><td>${parseFloat(it.unit_price).toFixed(2)}</td><td>${parseFloat(it.line_total).toFixed(2)}</td></tr>`;
                            });
                            const html = `<div style="font-family:Segoe UI,sans-serif;max-width:800px;margin:0 auto;color:#000;">
                            <h2 style="text-align:center;">SHOE-MATRIX POS</h2>
                            <p style="text-align:center;font-size:12px;">${res.data.branding}</p>
                            <hr>
                            <p><strong>${shoeposT('print_invoice')}</strong> ${s.invoice_number} &nbsp; <strong>${shoeposT('print_date')}</strong> ${s.sale_date}</p>
                            <p><strong>${shoeposT('print_customer')}</strong> ${res.data.customer_name} &nbsp; <strong>${shoeposT('print_mode')}</strong> ${s.sale_mode}</p>
                            <table border="1" cellpadding="6" cellspacing="0" width="100%" style="border-collapse:collapse;font-size:13px;">
                            <thead><tr><th>${shoeposT('th_article')}</th><th>${shoeposT('th_color')}</th><th>${shoeposT('th_size')}</th><th>Qty</th><th>${shoeposT('th_unit_price')}</th><th>${shoeposT('th_total')}</th></tr></thead>
                            <tbody>${rows}</tbody></table>
                            <p style="margin-top:12px;"><strong>${shoeposT('print_total')}</strong> ${parseFloat(s.total_amount).toFixed(2)} PKR |
                            <strong>${shoeposT('print_discount')}</strong> ${parseFloat(s.discount_total).toFixed(2)} |
                            <strong>${shoeposT('print_paid')}</strong> ${parseFloat(s.paid_amount).toFixed(2)} |
                            <strong>${shoeposT('print_due')}</strong> ${parseFloat(s.due_amount).toFixed(2)}</p>
                        </div>`;
                            const w = window.open('', '_blank', 'width=900,height=700');
                            w.document.write(html + '<script>window.onload=function(){window.print();}<\/script>');
                            w.document.close();
                        });
                    }

                    function shoeposPrintBarcode(barcode, label) {
                        const w = window.open('', '_blank', 'width=320,height=200');
                        w.document.write(`<html><body style="text-align:center;font-family:monospace;padding:10px;">
                        <div>${label || barcode}</div>
                        <svg id="bc"></svg>
                        <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"><\/script>
                        <script>JsBarcode("#bc","${barcode}",{format:"CODE128",width:2,height:60,displayValue:true});setTimeout(function(){window.print();},400);<\/script>
                    </body></html>`);
                        w.document.close();
                    }

                    function loadCartonAssortmentSelect(articleCode) {
                        $.post(ajaxUrl, shoeposAjax({ action: 'shoepos_fetch_carton_assortments', article_code: articleCode }), function (res) {
                            cartonAssortmentsList = res.success ? res.data : [];
                            let opts = '<option value="">' + shoeposT('opt_no_carton') + '</option>';
                            cartonAssortmentsList.forEach((a, i) => {
                                opts += `<option value="${i}">${a.assortment_name} (${a.total_pairs_per_carton} pairs)</option>`;
                            });
                            $('#billing-carton-assortment-select').html(opts);
                        });
                    }

                    // Core Navigation Engine Handler
                    $('.nav-btn').on('click', function () {
                        $('.nav-btn').removeClass('active');
                        $(this).addClass('active');
                        const targetPanel = $(this).data('target');
                        $('.pos-view-panel').removeClass('active-panel');
                        $('#' + targetPanel).addClass('active-panel');

                        // Focus routing definitions
                        if (targetPanel === 'billing-module-panel') {
                            $('#billing-sku-search').focus();
                        }
                    });

                    // Theme Switcher Architecture Implementation
                    $('#theme-toggle-handler').on('click', function () {
                        $('body').toggleClass('light-mode');
                    });

                    /**
                     * KEYBOARD SHORTCUTS CONTROLLER - TOTAL DECOUPLING FROM MOUSE
                     */
                    $(window).on('keydown', function (e) {
                        // F1: Toggle Pricing Matrix Mode (Retail vs Wholesale)
                        if (e.key === 'F1') {
                            e.preventDefault();
                            if (activeBillingMode === 'Retail') {
                                activeBillingMode = 'Wholesale';
                                $('#billing-mode-badge').text(shoeposT('wholesale_mode')).removeClass('badge-retail').addClass('badge-wholesale');
                            } else {
                                activeBillingMode = 'Retail';
                                $('#billing-mode-badge').text(shoeposT('retail_mode')).removeClass('badge-wholesale').addClass('badge-retail');
                            }
                            recalculateCompleteCartSummary();
                        }

                        // F2: Focus Customer Search / Quick Creation Dialog Access
                        if (e.key === 'F2') {
                            e.preventDefault();
                            $('.nav-btn[data-target="billing-module-panel"]').click();
                            $('#billing-customer-search').focus().select();
                        }

                        // F3: Primary Focus into SKU / Barcode Scan Target Field
                        if (e.key === 'F3') {
                            e.preventDefault();
                            $('.nav-btn[data-target="billing-module-panel"]').click();
                            $('#billing-sku-search').focus().select();
                        }

                        // F4: Immediate Route Switch into Customer Khata Running Account Overview
                        if (e.key === 'F4') {
                            e.preventDefault();
                            $('.nav-btn[data-target="khata-prachal-panel"]').click();
                            $('#prachal-customer-search-input').focus();
                        }

                        if (e.altKey && e.key.toLowerCase() === 's') {
                            e.preventDefault();
                            $('.nav-btn[data-target="suppliers-module-panel"]').click();
                        }
                        if (e.altKey && e.key.toLowerCase() === 'i') {
                            e.preventDefault();
                            $('.nav-btn[data-target="inventory-module-panel"]').click();
                        }
                        if (e.altKey && e.key.toLowerCase() === 'r') {
                            e.preventDefault();
                            $('.nav-btn[data-target="reports-center-panel"]').click();
                        }
                        if (e.altKey && e.key.toLowerCase() === 'p') {
                            e.preventDefault();
                            $('.nav-btn[data-target="profit-loss-panel"]').click();
                        }

                        // Enter Key Global Interceptor for Checkouts inside Main billing view
                        if (e.key === 'Enter' && !$(e.target).hasClass('pos-input') && !$(e.target).hasClass('matrix-qty-input')) {
                            if ($('#billing-module-panel').hasClass('active-panel') && posInvoiceCartBucket.length > 0) {
                                e.preventDefault();
                                $('#btn-finalize-invoice-execution').click();
                            }
                        }

                        // Escape key dismisses modals and wipes overlay screens cleanly
                        if (e.key === 'Escape') {
                            $('.pos-modal-overlay').hide();
                            $('#billing-sku-search').focus();
                        }
                    });

                    // Customer Add Modal Control Routines
                    $('#btn-quick-add-cust-modal').on('click', function () { $('#modal-quick-customer-add').css('display', 'flex'); $('#m-cust-name').focus(); });
                    $('.btn-close-modal-handler').on('click', function () { $('.pos-modal-overlay').hide(); });

                    /**
                     * DYNAMIC AUTOCOMPLETE CLIENT MATCHING DATA STREAMING (MODULE 3.1)
                     */
                    $('#billing-customer-search').on('keyup', function () {
                        let searchStr = $(this).val();
                        if (searchStr.length < 2) { $('#customer-search-results-box').hide(); return; }

                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_search_customers_stream',
                                term: searchStr
                            }),
                            success: function (response) {
                                if (response.success && response.data.length > 0) {
                                    let html = '';
                                    response.data.forEach(cust => {
                                        html += `<div class="select-cust-search-row" data-json='${JSON.stringify(cust)}' style="padding:10px; cursor:pointer; border-bottom:1px solid #334155; transition:background 0.2s;">${cust.name} (${cust.phone}) - ${shoeposT('outstanding_suffix')} ${cust.current_balance}</div>`;
                                    });
                                    $('#customer-search-results-box').html(html).show();
                                }
                            }
                        });
                    });

                    $(document).on('click', '.select-cust-search-row', function () {
                        let data = $(this).data('json');
                        if (typeof data === 'string') { try { data = JSON.parse(data); } catch (e) { return; } }
                        $('#selected-customer-id').val(data.id);
                        $('#lbl-cust-name').text(data.name);
                        $('#lbl-cust-balance').text(data.current_balance);
                        $('#lbl-cust-limit').text(data.credit_limit);
                        $('#summary-old-outstanding').text(data.current_balance);
                        $('#billing-customer-search').val(data.name);
                        $('#customer-search-results-box').hide();
                        recalculateCompleteCartSummary();
                        $('#billing-sku-search').focus();
                    });

                    /**
                     * AUTOMATIC ZERO-REFRESH MODAL REGISTRATION FOR NEW CLIENTS
                     */
                    $('#form-modal-execute-add-customer').on('submit', function (e) {
                        e.preventDefault();
                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_create_customer_endpoint',
                                name: $('#m-cust-name').val(),
                                phone: $('#m-cust-phone').val(),
                                cnic: $('#m-cust-cnic').val(),
                                limit: $('#m-cust-limit').val(),
                                address: $('#m-cust-address').val()
                            }),
                            success: function (response) {
                                if (response.success) {
                                    let newCust = response.data;
                                    $('#selected-customer-id').val(newCust.id);
                                    $('#lbl-cust-name').text(newCust.name);
                                    $('#lbl-cust-balance').text('0.00');
                                    $('#lbl-cust-limit').text(newCust.credit_limit);
                                    $('#summary-old-outstanding').text('0.00');
                                    $('#billing-customer-search').val(newCust.name);
                                    $('.pos-modal-overlay').hide();
                                    recalculateCompleteCartSummary();
                                    $('#billing-sku-search').focus();
                                } else {
                                    alert(shoeposT('msg_reg_fail') + ' ' + response.data);
                                }
                            }
                        });
                    });

                    /**
                     * MATRIX INVENTORY SYSTEM GRID ALLOCATION STREAM (MODULE 2.1)
                     */
                    function performArticleLookup(skuStr) {
                        skuStr = skuStr.trim();
                        if (!skuStr) return;

                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_get_article_matrix_grid',
                                article_code: skuStr
                            }),
                            success: function (response) {
                                if (response.success && response.data.length > 0) {
                                    // Update Preview area (Automatically show retail/wholesale price as requested)
                                    const first = response.data[0];
                                    const price = activeBillingMode === 'Retail' ? first.retail_price : first.wholesale_price;
                                    $('#preview-art-title').text(first.title);
                                    $('#preview-art-price').text(parseFloat(price).toFixed(2));
                                    $('#billing-search-preview-area').show();

                                    // AUTO-ADD LOGIC: If it's a direct barcode match and only 1 item found
                                    if (response.data.length === 1 && response.data[0].barcode.toUpperCase() === skuStr.toUpperCase()) {
                                        shoeposAddToCartItem(response.data[0], 1);
                                        $('#billing-sku-search').val('').focus();
                                        $('#billing-search-preview-area').hide();
                                        return;
                                    }

                                    currentFetchedMatrixRows = response.data;
                                    currentArticleMeta = {
                                        article_code: response.data[0].article_code,
                                        min_wholesale_qty: parseInt(response.data[0].min_wholesale_qty, 10) || 12
                                    };
                                    loadCartonAssortmentSelect(skuStr);
                                    $('#matrix-active-title').text(skuStr + " [" + response.data[0].title + "]");

                                    let gridHtml = '';
                                    response.data.forEach((item, index) => {
                                        gridHtml += `
                                        <div class="matrix-cell">
                                            <span>${shoeposT('matrix_size')} ${item.size}</span>
                                            <span style="font-size:9px; color:var(--accent-glow)">(${item.color})</span>
                                            <input type="number" class="matrix-qty-input" data-index="${index}" value="0" min="0">
                                            <small style="font-size:9px; color:var(--text-muted); margin-top:2px;">${shoeposT('matrix_stock')}${item.stock_pairs}</small>
                                        </div>
                                    `;
                                    });
                                    $('#matrix-grid-fields').html(gridHtml);
                                    $('#billing-matrix-injection-zone').show();
                                    $('.matrix-qty-input').first().focus().select();
                                } else {
                                    $('#billing-search-preview-area').hide();
                                    alert(shoeposT('msg_article_not_found'));
                                    $('#billing-sku-search').focus().select();
                                }
                            },
                            error: function () {
                                alert(shoeposT('err_ajax_fail'));
                            }
                        });
                    }

                    $('#billing-sku-search').on('keypress', function (e) {
                        if (e.which === 13) {
                            performArticleLookup($(this).val());
                        }
                    });

                    $('#btn-sku-search-trigger').on('click', function () {
                        performArticleLookup($('#billing-sku-search').val());
                    });

                    $('#btn-append-carton-to-bucket').on('click', function () {
                        const idx = $('#billing-carton-assortment-select').val();
                        const cartons = parseInt($('#billing-carton-qty').val(), 10) || 0;
                        if (idx === '' || cartons < 1 || !cartonAssortmentsList.length) {
                            alert(shoeposT('msg_select_carton'));
                            return;
                        }
                        const assort = cartonAssortmentsList[parseInt(idx, 10)];
                        const dist = assort.size_distribution;
                        const priceMode = activeBillingMode === 'Retail' ? 'retail_price' : 'wholesale_price';
                        let totalPairs = 0;
                        const pendingLines = [];
                        Object.keys(dist).forEach(size => {
                            const perCarton = parseInt(dist[size], 10) || 0;
                            const qty = perCarton * cartons;
                            if (qty <= 0) return;
                            totalPairs += qty;
                            const baseItem = currentFetchedMatrixRows.find(x => String(x.size) === String(size));
                            if (!baseItem) return;
                            pendingLines.push({ baseItem, qty, targetPrice: parseFloat(baseItem[priceMode]) });
                        });
                        const cartQty = posInvoiceCartBucket.reduce((s, x) => s + x.quantity, 0);
                        if (activeBillingMode === 'Wholesale' && (totalPairs + cartQty) < currentArticleMeta.min_wholesale_qty) {
                            alert(shoeposT('msg_wholesale_min', { n: currentArticleMeta.min_wholesale_qty }));
                            return;
                        }
                        pendingLines.forEach(({ baseItem, qty, targetPrice }) => {
                            let row = posInvoiceCartBucket.find(x => x.barcode === baseItem.barcode);
                            if (row) {
                                row.quantity += qty;
                                row.is_carton_sale = 1;
                                row.line_total = row.quantity * row.unit_price * (1 - row.discount_percent / 100);
                            } else {
                                posInvoiceCartBucket.push({
                                    product_id: baseItem.article_id,
                                    article_code: baseItem.article_code,
                                    color: baseItem.color,
                                    size: baseItem.size,
                                    barcode: baseItem.barcode,
                                    quantity: qty,
                                    unit_price: targetPrice,
                                    discount_percent: 0,
                                    line_total: qty * targetPrice,
                                    is_carton_sale: 1
                                });
                            }
                        });
                        $('#billing-matrix-injection-zone').hide();
                        $('#billing-sku-search').val('').focus();
                        renderCartItemsTableUI();
                    });

                    // Dynamic Append matrix grid input targets to the cart bucket array
                    function shoeposAddToCartItem(baseItem, qty) {
                        if (qty <= 0) return;
                        let targetPrice = (activeBillingMode === 'Retail') ? baseItem.retail_price : baseItem.wholesale_price;
                        let existingCartRow = posInvoiceCartBucket.find(x => x.barcode === baseItem.barcode);
                        if (existingCartRow) {
                            existingCartRow.quantity += qty;
                            existingCartRow.line_total = existingCartRow.quantity * parseFloat(targetPrice);
                        } else {
                            posInvoiceCartBucket.push({
                                product_id: baseItem.article_id,
                                article_code: baseItem.article_code,
                                color: baseItem.color,
                                size: baseItem.size,
                                barcode: baseItem.barcode,
                                quantity: qty,
                                unit_price: parseFloat(targetPrice),
                                discount_percent: 0,
                                line_total: qty * parseFloat(targetPrice),
                                is_carton_sale: 0
                            });
                        }
                        renderCartItemsTableUI();
                    }

                    $('#btn-append-matrix-to-bucket').on('click', function () {
                        if (activeBillingMode === 'Wholesale') {
                            let addQty = 0;
                            $('.matrix-qty-input').each(function () { addQty += parseInt($(this).val(), 10) || 0; });
                            let cartQty = posInvoiceCartBucket.reduce((s, x) => s + x.quantity, 0);
                            if (addQty + cartQty < currentArticleMeta.min_wholesale_qty) {
                                alert(shoeposT('msg_wholesale_min_short', { n: currentArticleMeta.min_wholesale_qty }));
                                return;
                            }
                        }
                        $('.matrix-qty-input').each(function () {
                            let qty = parseInt($(this).val());
                            if (qty > 0) {
                                let itemIndex = $(this).data('index');
                                shoeposAddToCartItem(currentFetchedMatrixRows[itemIndex], qty);
                            }
                        });

                        $('#billing-matrix-injection-zone').hide();
                        $('#billing-sku-search').val('').focus();
                        renderCartItemsTableUI();
                    });

                    // Render transactional bucket arrays visually
                    function renderCartItemsTableUI() {
                        let tbody = $('#billing-bucket-table tbody');
                        tbody.empty();

                        if (posInvoiceCartBucket.length === 0) {
                            tbody.html('<tr><td colspan="9" style="text-align:center; color:var(--text-muted);">' + shoeposT('cart_empty') + '</td></tr>');
                            recalculateCompleteCartSummary();
                            return;
                        }

                        posInvoiceCartBucket.forEach((item, index) => {
                            tbody.append(`
                            <tr>
                                <td><strong>${item.article_code}</strong></td>
                                <td>${item.color}</td>
                                <td>${item.size}</td>
                                <td>${activeBillingMode}${item.is_carton_sale ? ' 📦' : ''}</td>
                                <td><input type="number" class="pos-input cart-row-qty-editor" data-index="${index}" value="${item.quantity}" style="width:70px; padding:4px;"></td>
                                <td><input type="number" class="pos-input cart-row-price-editor" data-index="${index}" value="${item.unit_price}" style="width:90px; padding:4px;"></td>
                                <td><input type="number" class="pos-input cart-row-disc-editor" data-index="${index}" value="${item.discount_percent}" style="width:60px; padding:4px;"></td>
                                <td><strong style="color:var(--accent-glow)">${item.line_total.toFixed(2)}</strong></td>
                                <td><button class="pos-btn pos-btn-danger btn-delete-cart-row" data-index="${index}" style="padding:4px 8px; font-size:11px;">&times;</button></td>
                            </tr>
                        `);
                        });
                        recalculateCompleteCartSummary();
                    }

                    // Inline row state adjustments
                    $(document).on('change', '.cart-row-qty-editor', function () {
                        let idx = $(this).data('index');
                        posInvoiceCartBucket[idx].quantity = parseInt($(this).val()) || 1;
                        posInvoiceCartBucket[idx].line_total = (posInvoiceCartBucket[idx].quantity * posInvoiceCartBucket[idx].unit_price) * (1 - (posInvoiceCartBucket[idx].discount_percent / 100));
                        renderCartItemsTableUI();
                    });

                    $(document).on('change', '.cart-row-price-editor', function () {
                        let idx = $(this).data('index');
                        posInvoiceCartBucket[idx].unit_price = parseFloat($(this).val()) || 0;
                        posInvoiceCartBucket[idx].line_total = (posInvoiceCartBucket[idx].quantity * posInvoiceCartBucket[idx].unit_price) * (1 - (posInvoiceCartBucket[idx].discount_percent / 100));
                        renderCartItemsTableUI();
                    });

                    $(document).on('change', '.cart-row-disc-editor', function () {
                        let idx = $(this).data('index');
                        posInvoiceCartBucket[idx].discount_percent = parseFloat($(this).val()) || 0;
                        posInvoiceCartBucket[idx].line_total = (posInvoiceCartBucket[idx].quantity * posInvoiceCartBucket[idx].unit_price) * (1 - (posInvoiceCartBucket[idx].discount_percent / 100));
                        renderCartItemsTableUI();
                    });

                    $(document).on('click', '.btn-delete-cart-row', function () {
                        let idx = $(this).data('index');
                        posInvoiceCartBucket.splice(idx, 1);
                        renderCartItemsTableUI();
                    });

                    document.addEventListener('shoepos:langchange', function () {
                        setWalkinCustomerLabel();
                        recalculateCompleteCartSummary();
                        if ($('#suppliers-module-panel').hasClass('active-panel')) {
                            loadSupplierOrders();
                        }
                        if ($('#inventory-view-stock-subview').is(':visible')) {
                            $('#btn-subtab-view-stock').click();
                        }
                        if ($('#profit-loss-panel').hasClass('active-panel')) {
                            loadRealtimeProfitAndLossMetrics();
                        }
                    });

                    $('#checkout-payment-type').on('change', function () {
                        cashReceivedWasEdited = false;
                        if ($(this).val() === 'Partial') {
                            setAutoCashPaid(0);
                        }
                        recalculateCompleteCartSummary();
                    });

                    $('#checkout-cash-paid').on('change keyup input', function () {
                        cashReceivedWasEdited = true;
                        recalculateCompleteCartSummary();
                    });

                    $('#checkout-flat-discount').on('change keyup input', function () {
                        recalculateCompleteCartSummary();
                    });

                    recalculateCompleteCartSummary();

                    /**
                     * TRANSACTION PROCESSING ENGINE FINALIZE AND INVOICE (MODULE 3.2 - 3.4)
                     */
                    $('#btn-finalize-invoice-execution').on('click', function () {
                        if (posInvoiceCartBucket.length === 0) {
                            alert(shoeposT('msg_empty_invoice'));
                            $('#billing-sku-search').focus().select();
                            return;
                        }

                        if (activeBillingMode === 'Wholesale') {
                            const totalQ = posInvoiceCartBucket.reduce((s, x) => s + x.quantity, 0);
                            const minQ = currentArticleMeta.min_wholesale_qty || 12;
                            if (totalQ < minQ) {
                                alert(shoeposT('msg_wholesale_bill_min', { n: minQ }));
                                return;
                            }
                        }

                        let custId = $('#selected-customer-id').val() || 0;
                        let creditLimit = parseFloat($('#lbl-cust-limit').text()) || 0;
                        let newOutstanding = parseFloat($('#summary-new-outstanding').text()) || 0;

                        // Credit cap validation algorithms execution
                        if (newOutstanding > creditLimit && custId != 0) {
                            alert(shoeposT('msg_credit_limit'));
                            return;
                        }

                        if (confirm(shoeposT('confirm_finalize'))) {
                            const netPayableForPost = parseFloat($('#summary-net-payable').text()) || 0;
                            const paidAmountForPost = Math.min(parseFloat($('#checkout-cash-paid').val()) || 0, netPayableForPost);
                            const dueAmountForPost = parseFloat($('#checkout-due-amount').val()) || 0;
                            let paymentTypeForPost = $('#checkout-payment-type').val();
                            if (paymentTypeForPost === 'Cash' && dueAmountForPost > 0) {
                                paymentTypeForPost = paidAmountForPost > 0 ? 'Partial' : 'Credit';
                            }

                            shoeposPost(ajaxUrl, {
                                action: 'shoepos_submit_sale_transaction',
                                customer_id: custId,
                                total_amount: $('#summary-gross-amount').text(),
                                discount_total: $('#checkout-flat-discount').val(),
                                paid_amount: paidAmountForPost.toFixed(2),
                                due_amount: dueAmountForPost.toFixed(2),
                                payment_type: paymentTypeForPost,
                                due_date: $('#checkout-due-date').val(),
                                sale_mode: activeBillingMode,
                                items: posInvoiceCartBucket
                            }, function (response) {
                                if (response.success) {
                                    const invNo = response.data.invoice_number;
                                    alert(shoeposT('msg_invoice_ok') + ' ' + invNo);
                                    shoeposPrintInvoice(invNo);
                                    // Reset pipeline values entirely
                                    posInvoiceCartBucket = [];
                                    $('#selected-customer-id').val('0');
                                    setWalkinCustomerLabel();
                                    $('#lbl-cust-balance, #lbl-cust-limit, #summary-old-outstanding').text('0.00');
                                    $('#billing-customer-search').val('');
                                    $('#checkout-flat-discount').val(0);
                                    $('#checkout-cash-paid').val(0);
                                    cashReceivedWasEdited = false;
                                    lastAutoCashPaid = '0.00';
                                    $('#checkout-payment-type').val('Cash').trigger('change');
                                    renderCartItemsTableUI();
                                } else {
                                    alert(shoeposT('msg_tx_error') + ' ' + response.data);
                                }
                            });
                        }
                    });

                    /**
                     * CUSTOMER SALE HISTORY / RUNNING ACCOUNT (PRACHAL MODULE 4.5)
                     */
                    $('#prachal-customer-search-input').on('keyup', function () {
                        let searchStr = $(this).val();
                        if (searchStr.length < 2) return;
                        $.ajax({
                            url: ajaxUrl, type: 'POST',
                            data: shoeposAjax({ action: 'shoepos_search_customers_stream', term: searchStr }),
                            success: function (response) {
                                if (response.success && response.data.length > 0) {
                                    let html = '';
                                    response.data.forEach(cust => {
                                        html += `<div class="select-prachal-cust-row" data-id="${cust.id}" data-name="${cust.name}" data-phone="${cust.phone}" data-cnic="${cust.cnic}" data-bal="${cust.current_balance}" style="padding:10px; background:#1e293b; cursor:pointer; border-bottom:1px solid #334155;">${cust.name} (${cust.phone})</div>`;
                                    });
                                    // Injection strategy
                                    $('#prachal-main-ledger-table tbody').html(`<tr><td colspan="8">${html}</td></tr>`);
                                }
                            }
                        });
                    });

                    $(document).on('click', '.select-prachal-cust-row', function () {
                        let id = $(this).data('id');
                        $('#prachal-active-customer-id').val(id);
                        $('#prachal-meta-name').text($(this).data('name'));
                        $('#prachal-meta-phone').text($(this).data('phone'));
                        $('#prachal-meta-cnic').text($(this).data('cnic') || 'N/A');
                        $('#prachal-meta-balance').text($(this).data('bal'));
                        $('#prachal-profile-meta-header').css('display', 'flex');
                        $('#khata-recovery-box').show();
                        $('#btn-fetch-prachal-ledger').click();
                    });

                    $('#form-khata-recovery').on('submit', function (e) {
                        e.preventDefault();
                        const custId = $('#prachal-active-customer-id').val();
                        if (custId == 0) { alert(shoeposT('msg_select_customer')); return; }
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_post_khata_recovery',
                            customer_id: custId,
                            amount: $('#recovery-amount').val(),
                            note: $('#recovery-note').val()
                        }), function (res) {
                            if (res.success) {
                                alert(shoeposT('msg_recovery_ok') + ' ' + parseFloat(res.data.running_balance).toFixed(2));
                                $('#recovery-amount, #recovery-note').val('');
                                $('#prachal-meta-balance').text(res.data.running_balance);
                                $('#btn-fetch-prachal-ledger').click();
                            } else alert(res.data || shoeposT('msg_error'));
                        });
                    });

                    $('#btn-fetch-prachal-ledger').on('click', function () {
                        let custId = $('#prachal-active-customer-id').val();
                        if (custId == 0) { alert(shoeposT('msg_select_customer_prachal')); return; }

                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_fetch_prachal_ledger_data',
                                customer_id: custId,
                                sale_mode: $('#prachal-filter-mode').val(),
                                credit_only: $('#prachal-filter-credit').val()
                            }),
                            success: function (response) {
                                let tbody = $('#prachal-main-ledger-table tbody');
                                tbody.empty();
                                if (response.success && response.data.length > 0) {
                                    response.data.forEach(row => {
                                        let actionBtn = row.invoice_id ? `<button class="pos-btn btn-drilldown-invoice" data-saleid="${row.invoice_id}" style="padding:3px 8px; font-size:11px;">${shoeposT('btn_item_details')}</button>` : '-';
                                        tbody.append(`
                                        <tr>
                                            <td>${row.date}</td>
                                            <td><strong>${row.reference_id}</strong></td>
                                            <td>${row.description}</td>
                                            <td>${row.transaction_type}</td>
                                            <td style="color:var(--accent-danger)">${row.debit}</td>
                                            <td style="color:var(--accent-success)">${row.credit}</td>
                                            <td><strong class="branding-highlight">${row.running_balance}</strong></td>
                                            <td>${actionBtn}</td>
                                        </tr>
                                    `);
                                    });
                                } else {
                                    tbody.html('<tr><td colspan="8" style="text-align:center;">' + shoeposT('msg_no_khata') + '</td></tr>');
                                }
                            }
                        });
                    });

                    // Deep Nested Invoice Drill-downs Execution (Module 4.5.2)
                    $(document).on('click', '.btn-drilldown-invoice', function () {
                        let btn = $(this);
                        let saleId = btn.data('saleid');
                        let currentRow = btn.closest('tr');

                        if (currentRow.next().hasClass('nested-drilldown-row')) {
                            currentRow.next().remove();
                            return;
                        }

                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_drilldown_invoice_items',
                                sale_id: saleId
                            }),
                            success: function (response) {
                                if (response.success && response.data.length > 0) {
                                    let innerRows = '';
                                    response.data.forEach(item => {
                                        innerRows += `<tr><td>${item.article_code}</td><td>${item.color}</td><td>${item.size}</td><td>${item.quantity}</td><td>${item.unit_price}</td><td>${item.line_total}</td></tr>`;
                                    });

                                    let wrapperHtml = `
                                    <tr class="nested-drilldown-row">
                                        <td colspan="8">
                                            <div style="padding:10px; background:rgba(0,0,0,0.4); border-radius:6px;">
                                                <h5 style="color:var(--accent-glow); margin-bottom:5px;">${shoeposT('drilldown_items_title')}</h5>
                                                <table class="inner-history-table">
                                                    <thead><tr><th>${shoeposT('th_article')}</th><th>${shoeposT('th_color')}</th><th>${shoeposT('th_size')}</th><th>${shoeposT('th_qty')}</th><th>${shoeposT('th_unit_price')}</th><th>${shoeposT('th_line_subtotal')}</th></tr></thead>
                                                    <tbody>${innerRows}</tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                                    currentRow.after(wrapperHtml);
                                }
                            }
                        });
                    });

                    /**
                     * CORE INITIALIZATION DATA RUNTIMES FOR INVENTORY MANAGEMENT
                     */
                    $('#form-create-new-shoe-article').on('submit', function (e) {
                        e.preventDefault();
                        let formData = $(this).serializeArray();

                        let sizeAllocations = [];
                        $('.inv-size-qty-allocator').each(function () {
                            sizeAllocations.push({
                                size: $(this).data('size'),
                                qty: $(this).val()
                            });
                        });

                        $.ajax({
                            url: ajaxUrl,
                            type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_save_new_article_master',
                                form_data: formData,
                                color: $('#inv-matrix-color').val() || 'BLK',
                                allocations: sizeAllocations
                            }),
                            success: function (response) {
                                if (response.success) {
                                    alert(shoeposT('msg_article_saved'));
                                    $('#form-create-new-shoe-article')[0].reset();
                                    $('.inv-size-qty-allocator').val(0);
                                    // Auto-switch to view stock to show                                                                                 the new item
                                    $('#btn-subtab-view-stock').click();
                                } else {
                                    alert(shoeposT('msg_error') + ': ' + (response.data || 'Unknown error'));
                                }
                            },
                            error: function () {
                                alert(shoeposT('err_ajax_fail'));
                            }
                        });
                    });

                    $('#btn-subtab-view-stock').on('click', function () {
                        $('#btn-subtab-add-article, #btn-subtab-carton').removeClass('pos-btn').addClass('pos-btn-secondary');
                        $(this).removeClass('pos-btn-secondary').addClass('pos-btn');
                        $('#inventory-creation-subview, #inventory-carton-subview').hide();
                        $('#inventory-view-stock-subview').css({ display: 'flex' });

                        $.ajax({
                            url: ajaxUrl, type: 'POST',
                            data: shoeposAjax({ action: 'shoepos_fetch_global_stock_grid' }),
                            success: function (response) {
                                let tbody = $('#inventory-global-stock-table tbody');
                                tbody.empty();
                                if (response.success && response.data.length > 0) {
                                    response.data.forEach(row => {
                                        tbody.append(`<tr><td><strong>${row.article_code}</strong></td><td>${row.title}</td><td>${row.color}</td><td>${row.size}</td><td>${row.stock_pairs}</td><td><code>${row.barcode}</code></td><td><button type="button" class="pos-btn btn-print-barcode" data-barcode="${row.barcode}" data-label="${row.article_code} ${row.color} ${row.size}" style="padding:3px 6px; font-size:11px;">${shoeposT('btn_print_barcode')}</button></td></tr>`);
                                    });
                                } else if (response.success) {
                                    tbody.html(`<tr><td colspan="7" style="text-align:center; padding:40px; color:var(--text-muted);">
                                        <div style="font-size:30px; margin-bottom:10px; opacity:0.5;">🔍</div>
                                        ${shoeposT('msg_no_stock_data')}
                                    </td></tr>`);
                                } else {
                                    alert(shoeposT('err_ajax_fail'));
                                }
                            },
                            error: function () {
                                alert(shoeposT('err_ajax_fail'));
                            }
                        });
                    });

                    $('#btn-subtab-add-article').on('click', function () {
                        $('#btn-subtab-view-stock, #btn-subtab-carton').removeClass('pos-btn').addClass('pos-btn-secondary');
                        $(this).removeClass('pos-btn-secondary').addClass('pos-btn');
                        $('#inventory-view-stock-subview, #inventory-carton-subview').hide();
                        $('#inventory-creation-subview').show();
                    });

                    $('#btn-subtab-carton').on('click', function () {
                        $('#btn-subtab-add-article, #btn-subtab-view-stock').removeClass('pos-btn').addClass('pos-btn-secondary');
                        $(this).removeClass('pos-btn-secondary').addClass('pos-btn');
                        $('#inventory-creation-subview, #inventory-view-stock-subview').hide();
                        $('#inventory-carton-subview').show();
                        $.post(ajaxUrl, shoeposAjax({ action: 'shoepos_fetch_carton_assortments' }), function (res) {
                            const tbody = $('#carton-assortments-table tbody').empty();
                            if (res.success && res.data.length) {
                                res.data.forEach(r => {
                                    const dist = typeof r.size_distribution === 'object' ? JSON.stringify(r.size_distribution) : r.size_distribution;
                                    tbody.append(`<tr><td>${r.article_code}</td><td>${r.assortment_name}</td><td>${r.total_pairs_per_carton}</td><td style="font-size:11px;">${dist}</td></tr>`);
                                });
                            } else tbody.html('<tr><td colspan="4">' + shoeposT('msg_no_assortment') + '</td></tr>');
                        });
                    });

                    $('#form-save-carton-assortment').on('submit', function (e) {
                        e.preventDefault();
                        const dist = {};
                        let total = 0;
                        $('.carton-size-dist').each(function () {
                            const v = parseInt($(this).val(), 10) || 0;
                            if (v > 0) { dist[$(this).data('size')] = v; total += v; }
                        });
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_save_carton_assortment',
                            article_code: $('#carton-article-code').val(),
                            assortment_name: $('#carton-assortment-name').val(),
                            size_distribution: JSON.stringify(dist),
                            total_pairs_per_carton: total
                        }), function (res) {
                            if (res.success) { alert(shoeposT('msg_carton_saved')); $('#btn-subtab-carton').click(); }
                            else alert(res.data || shoeposT('msg_error'));
                        });
                    });

                    $(document).on('click', '.btn-print-barcode', function () {
                        shoeposPrintBarcode($(this).data('barcode'), $(this).data('label'));
                    });

                    $('.pos-sub-tab').on('click', function () {
                        const sub = $(this).data('sub');
                        $(this).siblings('.pos-sub-tab').removeClass('active');
                        $(this).addClass('active');
                        $(this).closest('.panel-card').find('.pos-sub-panel').removeClass('active');
                        $('#' + sub).addClass('active');
                        if (sub === 'returns-sub') loadReturnsLog();
                    });

                    function loadReturnsLog() {
                        $.post(ajaxUrl, shoeposAjax({ action: 'shoepos_fetch_returns_log' }), function (res) {
                            const tbody = $('#returns-log-table tbody').empty();
                            if (res.success && res.data.length) {
                                res.data.forEach(r => {
                                    tbody.append(`<tr><td>${r.return_date}</td><td>${r.invoice_number}</td><td>${r.article_code}</td><td>${r.size}/${r.color}</td><td>${r.quantity}</td><td>${r.refund_amount}</td><td>${r.customer_name || '-'}</td></tr>`);
                                });
                            }
                        });
                    }

                    $('#form-process-sale-return').on('submit', function (e) {
                        e.preventDefault();
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_process_sale_return',
                            invoice_number: $('#ret-invoice').val(),
                            article_code: $('#ret-article').val(),
                            size: $('#ret-size').val(),
                            color: $('#ret-color').val(),
                            quantity: $('#ret-qty').val(),
                            refund_amount: $('#ret-refund').val(),
                            reason: $('#ret-reason').val()
                        }), function (res) {
                            if (res.success) { alert(shoeposT('msg_return_ok')); $('#form-process-sale-return')[0].reset(); loadReturnsLog(); }
                            else alert(res.data || shoeposT('msg_error'));
                        });
                    });

                    function loadSupplierOrders() {
                        $.post(ajaxUrl, shoeposAjax({ action: 'shoepos_fetch_supplier_orders' }), function (res) {
                            const tbody = $('#supplier-orders-table tbody').empty();
                            if (res.success && res.data.length) {
                                res.data.forEach(o => {
                                    const due = parseFloat(o.total_amount) - parseFloat(o.paid_amount);
                                    tbody.append(`<tr>
                                    <td>${o.id}</td><td>${o.supplier_name}</td><td>${o.invoice_ref}</td>
                                    <td>${o.total_amount}</td><td>${o.paid_amount}</td><td>${due.toFixed(2)}</td>
                                    <td>${o.status}</td><td>${o.date}</td>
                                    <td><button type="button" class="pos-btn btn-sup-pay" data-id="${o.id}" data-paid="${o.paid_amount}" data-total="${o.total_amount}" style="padding:4px 8px;font-size:11px;">${shoeposT('btn_payment')}</button></td>
                                </tr>`);
                                });
                            }
                        });
                    }
                    $('.nav-btn[data-target="suppliers-module-panel"]').on('click', loadSupplierOrders);
                    if ($('#suppliers-module-panel').hasClass('active-panel')) {
                        loadSupplierOrders();
                    }

                    $('#form-supplier-order').on('submit', function (e) {
                        e.preventDefault();
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_save_supplier_order',
                            supplier_name: $('#sup-name').val(),
                            invoice_ref: $('#sup-invoice-ref').val(),
                            total_amount: $('#sup-total').val(),
                            paid_amount: $('#sup-paid').val(),
                            status: $('#sup-status').val()
                        }), function (res) {
                            if (res.success) { alert(shoeposT('msg_supplier_ok')); $('#form-supplier-order')[0].reset(); loadSupplierOrders(); }
                        });
                    });

                    $(document).on('click', '.btn-sup-pay', function () {
                        const id = $(this).data('id');
                        const total = parseFloat($(this).data('total'));
                        const paid = prompt(shoeposT('prompt_paid_amount', { total: total }), $(this).data('paid'));
                        if (paid === null) return;
                        const p = parseFloat(paid) || 0;
                        const st = p >= total ? 'Received' : (p > 0 ? 'Partial' : 'Pending');
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_update_supplier_order',
                            order_id: id, paid_amount: p, status: st
                        }), function () { loadSupplierOrders(); });
                    });

                    /**
                     * MODULE 5: PROFIT AND LOSS REPORT REALTIME ENGINE
                     */
                    function loadRealtimeProfitAndLossMetrics() {
                        $.ajax({
                            url: ajaxUrl, type: 'POST', data: shoeposAjax({ action: 'shoepos_calculate_p_and_l' }),
                            success: function (response) {
                                if (response.success) {
                                    $('#pl-lbl-gross-sales').text(parseFloat(response.data.gross_sales).toFixed(2));
                                    $('#pl-lbl-cogs').text(parseFloat(response.data.cogs).toFixed(2));
                                    $('#pl-lbl-expenses').text(parseFloat(response.data.expenses).toFixed(2));
                                    $('#pl-lbl-net-profit').text(parseFloat(response.data.net_profit).toFixed(2));

                                    // Dead stock mapping allocations
                                    let tbody = $('#pl-dead-stock-table tbody');
                                    tbody.empty();
                                    if (response.data.dead_stock.length > 0) {
                                        response.data.dead_stock.forEach(item => {
                                            const days = item.days_idle || 90;
                                            const tip = days >= 90 ? shoeposT('dead_tip_discount') : (days >= 60 ? shoeposT('dead_tip_promo') : shoeposT('dead_tip_monitor'));
                                            tbody.append(`<tr><td><strong>${item.article_code}</strong></td><td>${item.color} / ${item.size}</td><td>${item.stock_pairs} ${shoeposT('unit_pairs')}</td><td>${days} ${shoeposT('unit_days')}</td><td><span style="color:var(--accent-danger)">${tip}</span></td></tr>`);
                                        });
                                    } else {
                                        tbody.html('<tr><td colspan="5" style="text-align:center; color:var(--text-muted)">' + shoeposT('msg_no_dead_stock') + '</td></tr>');
                                    }
                                }
                            }
                        });
                    }
                    $('.nav-btn[data-target="profit-loss-panel"]').on('click', loadRealtimeProfitAndLossMetrics);

                    // Expense Management Insertion pipeline
                    $('#form-pos-log-expense').on('submit', function (e) {
                        e.preventDefault();
                        $.ajax({
                            url: ajaxUrl, type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_insert_expense_record',
                                title: $('#exp-title').val(), amount: $('#exp-amount').val(), category: $('#exp-category').val()
                            }),
                            success: function (response) {
                                if (response.success) { alert(shoeposT('msg_expense_ok')); $('#form-pos-log-expense')[0].reset(); loadRealtimeProfitAndLossMetrics(); }
                            }
                        });
                    });

                    /**
                     * MODULE 7: CLAIMS SUBMISSION ARCHITECTURE
                     */
                    $('#form-submit-customer-claim').on('submit', function (e) {
                        e.preventDefault();
                        $.ajax({
                            url: ajaxUrl, type: 'POST',
                            data: shoeposAjax({
                                action: 'shoepos_register_defective_claim',
                                invoice: $('#claim-invoice-number').val(), code: $('#claim-article-code').val(),
                                size: $('#claim-size').val(), color: $('#claim-color').val(),
                                type: $('#claim-type-select').val(), remarks: $('#claim-remarks').val()
                            }),
                            success: function (response) {
                                if (response.success) { alert(shoeposT('msg_claim_ok')); fetchGlobalClaimsLog(); } else { alert(response.data); }
                            }
                        });
                    });

                    function fetchGlobalClaimsLog() {
                        $.ajax({
                            url: ajaxUrl, type: 'POST', data: shoeposAjax({ action: 'shoepos_fetch_claims_log' }),
                            success: function (response) {
                                let tbody = $('#global-claims-log-table tbody'); tbody.empty();
                                if (response.success && response.data.length > 0) {
                                    response.data.forEach(row => {
                                        tbody.append(`<tr><td>CLM-${row.id}</td><td>${row.customer_name}</td><td><strong>${row.article_code}</strong></td><td>${row.claim_type}</td><td><span class="badge badge-wholesale">${row.status}</span></td><td>${row.claim_date}</td>
                                    <td><select class="pos-input claim-status-select" data-id="${row.id}" style="padding:4px;font-size:11px;">
                                    <option value="Claim_Stock" ${row.status === 'Claim_Stock' ? 'selected' : ''}>Claim_Stock</option>
                                    <option value="Supplier_Pending" ${row.status === 'Supplier_Pending' ? 'selected' : ''}>Supplier_Pending</option>
                                    <option value="Settled" ${row.status === 'Settled' ? 'selected' : ''}>Settled</option></select></td></tr>`);
                                    });
                                }
                            }
                        });
                    }
                    $('.nav-btn[data-target="claims-module-panel"]').on('click', fetchGlobalClaimsLog);

                    $(document).on('change', '.claim-status-select', function () {
                        $.post(ajaxUrl, shoeposAjax({
                            action: 'shoepos_update_claim_status',
                            claim_id: $(this).data('id'),
                            status: $(this).val()
                        }), function (res) { if (!res.success) alert(res.data || shoeposT('msg_error')); });
                    });

                    /**
                     * MODULE 9: EXECUTIVE REPORTING FRAMEWORK
                     */
                    $('.id-trigger-report').on('click', function () {
                        let rptType = $(this).data('type');
                        $.ajax({
                            url: ajaxUrl, type: 'POST', data: shoeposAjax({ action: 'shoepos_generate_custom_report', type: rptType }),
                            success: function (response) {
                                let table = $('#reports-output-table');
                                table.empty();
                                if (response.success && response.data.length > 0) {
                                    let keys = Object.keys(response.data[0]);
                                    let headerHtml = '<thead><tr>';
                                    keys.forEach(k => { headerHtml += `<th>${k.toUpperCase().replace('_', ' ')}</th>`; });
                                    headerHtml += '</tr></thead><tbody>';

                                    response.data.forEach(row => {
                                        headerHtml += '<tr>';
                                        keys.forEach(k => { headerHtml += `<td>${row[k] !== null ? row[k] : '-'}</td>`; });
                                        headerHtml += '</tr>';
                                    });
                                    headerHtml += '</tbody>';
                                    table.html(headerHtml);
                                } else {
                                    table.html('<tbody><tr><td>' + shoeposT('msg_no_records') + '</td></tr></tbody>');
                                }
                            }
                        });
                    });

                });
            </script>
        </body>

        </html>
        <?php
        echo ob_get_clean();
        exit;
    }
}

/**
 * =====================================================================================
 * PHASE 5: BUSINESS LOGIC, ENDPOINTS, AND SYSTEM BACKEND ENGINE (AJAX-ROUTINES)
 * =====================================================================================
 */

// 5.1 Realtime Autocomplete search stream endpoint
add_action('wp_ajax_shoepos_search_customers_stream', 'shoepos_callback_search_customers_stream');
function shoepos_callback_search_customers_stream()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;
    $term = sanitize_text_field($_POST['term']);

    $table = $wpdb->prefix . 'shoepos_customers';
    $results = $wpdb->get_results($wpdb->prepare(
        "SELECT id, name, phone, cnic, credit_limit, current_balance FROM $table WHERE name LIKE %s OR phone LIKE %s LIMIT 15",
        '%' . $wpdb->esc_like($term) . '%',
        '%' . $wpdb->esc_like($term) . '%'
    ), ARRAY_A);

    wp_send_json_success($results);
}

// 5.2 Create new customer client ledger endpoint 
add_action('wp_ajax_shoepos_create_customer_endpoint', 'shoepos_callback_create_customer_endpoint');
function shoepos_callback_create_customer_endpoint()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $name = sanitize_text_field($_POST['name']);
    $phone = sanitize_text_field($_POST['phone']);
    $cnic = sanitize_text_field($_POST['cnic']);
    $limit = isset($_POST['limit']) ? floatval($_POST['limit']) : 50000;
    $address = sanitize_textarea_field($_POST['address']);

    if (empty($name) || empty($phone)) {
        wp_send_json_error(shoepos_t('err_credentials'));
    }

    $table = $wpdb->prefix . 'shoepos_customers';
    $inserted = $wpdb->insert($table, array(
        'name' => $name,
        'phone' => $phone,
        'cnic' => $cnic,
        'credit_limit' => $limit,
        'address' => $address,
        'current_balance' => 0.00
    ));

    if ($inserted) {
        $id = $wpdb->insert_id;
        wp_send_json_success(array('id' => $id, 'name' => $name, 'credit_limit' => $limit));
    }
    wp_send_json_error(shoepos_t('err_db_insert'));
}

// 5.3 Matrix allocation rendering data grid builder query
add_action('wp_ajax_shoepos_get_article_matrix_grid', 'shoepos_callback_get_article_matrix_grid');
function shoepos_callback_get_article_matrix_grid()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;
    $article_code = sanitize_text_field($_POST['article_code']);

    $t_art = $wpdb->prefix . 'shoepos_articles';
    $t_mat = $wpdb->prefix . 'shoepos_matrix_stock';

    $query = $wpdb->prepare("
        SELECT a.id as article_id, a.article_code, a.title, a.retail_price, a.wholesale_price,
               COALESCE(a.min_wholesale_qty, 12) as min_wholesale_qty,
               m.size, m.color, m.stock_pairs, m.barcode
        FROM $t_art a
        INNER JOIN $t_mat m ON a.id = m.article_id
        WHERE a.article_code = %s OR m.barcode = %s
    ", $article_code, $article_code);

    $results = $wpdb->get_results($query, ARRAY_A);
    wp_send_json_success($results);
}

// 5.4 Submit sales transaction engine master processor
add_action('wp_ajax_shoepos_submit_sale_transaction', 'shoepos_callback_submit_sale_transaction');
function shoepos_callback_submit_sale_transaction()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $customer_id = intval($_POST['customer_id']);
    $total_amount = floatval($_POST['total_amount']);
    $discount_total = floatval($_POST['discount_total']);
    $paid_amount = floatval($_POST['paid_amount']);
    $due_amount = floatval($_POST['due_amount']);
    $payment_type = sanitize_text_field($_POST['payment_type']);
    $due_date = !empty($_POST['due_date']) ? sanitize_text_field($_POST['due_date']) : null;
    $sale_mode = sanitize_text_field($_POST['sale_mode']);
    $items = $_POST['items']; // Nested matrix array

    if (empty($items)) {
        wp_send_json_error(shoepos_t('err_no_products'));
    }

    if ($sale_mode === 'Wholesale') {
        $total_qty = 0;
        $min_required = 12;
        foreach ($items as $item) {
            $total_qty += intval($item['quantity']);
            if (!empty($item['product_id'])) {
                $mq = $wpdb->get_var($wpdb->prepare(
                    "SELECT min_wholesale_qty FROM {$wpdb->prefix}shoepos_articles WHERE id = %d",
                    intval($item['product_id'])
                ));
                if ($mq)
                    $min_required = max($min_required, intval($mq));
            }
        }
        if ($total_qty < $min_required) {
            wp_send_json_error(shoepos_t('msg_wholesale_bill_min', null, array('n' => $min_required)));
        }
    }

    $wpdb->query('START TRANSACTION');

    // Fetch previous balance states for customers balance tracking
    $prev_outstanding = 0.00;
    if ($customer_id > 0) {
        $prev_outstanding = floatval($wpdb->get_var($wpdb->prepare("SELECT current_balance FROM {$wpdb->prefix}shoepos_customers WHERE id = %d", $customer_id)));
    }
    $new_outstanding = $prev_outstanding + $due_amount;

    // Generate strict human readable invoice tracking strings
    $invoice_number = 'INV-' . time() . rand(10, 99);

    // Save Master Entry
    $t_sales = $wpdb->prefix . 'shoepos_sales';
    $master_inserted = $wpdb->insert($t_sales, array(
        'invoice_number' => $invoice_number,
        'customer_id' => $customer_id,
        'user_id' => get_current_user_id(),
        'branch_id' => 'Main_Counter_01',
        'total_amount' => $total_amount,
        'discount_total' => $discount_total,
        'paid_amount' => $paid_amount,
        'due_amount' => $due_amount,
        'payment_type' => $payment_type,
        'due_date' => $due_date,
        'previous_outstanding' => $prev_outstanding,
        'new_outstanding' => $new_outstanding,
        'sale_mode' => $sale_mode
    ));

    if (!$master_inserted) {
        $wpdb->query('ROLLBACK');
        wp_send_json_error(shoepos_t('err_sales_write'));
    }
    $sale_id = $wpdb->insert_id;

    // Save individual matrix items & deduct physical stock positions
    $t_items = $wpdb->prefix . 'shoepos_sale_items';
    $t_matrix = $wpdb->prefix . 'shoepos_matrix_stock';

    foreach ($items as $item) {
        $qty = intval($item['quantity']);
        $unit_price = floatval($item['unit_price']);
        $discount_percent = floatval($item['discount_percent'] ?? 0);
        $line_total = isset($item['line_total']) ? floatval($item['line_total']) : ($qty * $unit_price) * (1 - ($discount_percent / 100));

        $stock_ok = $wpdb->get_var($wpdb->prepare(
            "SELECT stock_pairs FROM $t_matrix WHERE article_id = %d AND size = %s AND color = %s",
            intval($item['product_id']),
            sanitize_text_field($item['size']),
            sanitize_text_field($item['color'])
        ));
        if ($stock_ok === null || intval($stock_ok) < $qty) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(shoepos_t('err_stock_insufficient', null, array(
                'size' => sanitize_text_field($item['size']),
                'color' => sanitize_text_field($item['color']),
            )));
        }

        $wpdb->insert($t_items, array(
            'sale_id' => $sale_id,
            'product_id' => intval($item['product_id']),
            'color' => sanitize_text_field($item['color']),
            'size' => sanitize_text_field($item['size']),
            'quantity' => $qty,
            'unit_price' => $unit_price,
            'discount_percent' => $discount_percent,
            'line_total' => $line_total,
            'is_carton_sale' => !empty($item['is_carton_sale']) ? 1 : 0
        ));

        // Deduct quantities safely
        $wpdb->query($wpdb->prepare(
            "UPDATE $t_matrix SET stock_pairs = stock_pairs - %d WHERE article_id = %d AND size = %s AND color = %s",
            $qty,
            intval($item['product_id']),
            sanitize_text_field($item['size']),
            sanitize_text_field($item['color'])
        ));
    }

    // Ledger balancing if credit profile matched (MODULE 4)
    if ($customer_id > 0) {
        $net_invoice = $total_amount - $discount_total;
        shoepos_khata_post_entry(
            $customer_id,
            'Invoice',
            $invoice_number,
            $net_invoice,
            $paid_amount,
            'شوز سیل انوائس موڈ: ' . $sale_mode
        );
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}shoepos_customers SET current_balance = %f WHERE id = %d",
            $new_outstanding,
            $customer_id
        ));
    }

    $wpdb->query('COMMIT');
    wp_send_json_success(array('invoice_number' => $invoice_number));
}

// 5.5 Traditional Customer Prachal running accounts dataset fetcher
add_action('wp_ajax_shoepos_fetch_prachal_ledger_data', 'shoepos_callback_fetch_prachal_ledger_data');
function shoepos_callback_fetch_prachal_ledger_data()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $customer_id = intval($_POST['customer_id']);
    $t_khata = $wpdb->prefix . 'shoepos_customer_khata';
    $t_sales = $wpdb->prefix . 'shoepos_sales';

    $sale_mode = isset($_POST['sale_mode']) ? sanitize_text_field($_POST['sale_mode']) : 'all';
    $credit_only = isset($_POST['credit_only']) ? sanitize_text_field($_POST['credit_only']) : 'all';

    $where = 'k.customer_id = %d';
    $params = array($customer_id);

    if ($sale_mode !== 'all') {
        $where .= ' AND s.sale_mode = %s';
        $params[] = $sale_mode;
    }
    if ($credit_only === 'credit_only') {
        $where .= ' AND (s.payment_type IN (%s, %s) OR (k.transaction_type = %s AND k.debit > k.credit))';
        $params[] = 'Credit';
        $params[] = 'Partial';
        $params[] = 'Invoice';
    }

    $query = $wpdb->prepare("
        SELECT k.id, k.date, k.reference_id, k.transaction_type, k.debit, k.credit, k.running_balance, k.description, s.id as invoice_id
        FROM $t_khata k
        LEFT JOIN $t_sales s ON k.reference_id = s.invoice_number
        WHERE $where
        ORDER BY k.date ASC, k.id ASC
    ", ...$params);

    $results = $wpdb->get_results($query, ARRAY_A);
    wp_send_json_success($results);
}

// 5.6 Deep drill-down nested item layout engine
add_action('wp_ajax_shoepos_drilldown_invoice_items', 'shoepos_callback_drilldown_invoice_items');
function shoepos_callback_drilldown_invoice_items()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;
    $sale_id = intval($_POST['sale_id']);

    $t_items = $wpdb->prefix . 'shoepos_sale_items';
    $t_art = $wpdb->prefix . 'shoepos_articles';

    $results = $wpdb->get_results($wpdb->prepare("
        SELECT i.quantity, i.unit_price, i.line_total, i.size, i.color, a.article_code 
        FROM $t_items i
        INNER JOIN $t_art a ON i.product_id = a.id
        WHERE i.sale_id = %d
    ", $sale_id), ARRAY_A);

    wp_send_json_success($results);
}

// 5.7 Save new article catalog records and spawn dynamic grid entries
add_action('wp_ajax_shoepos_save_new_article_master', 'shoepos_callback_save_new_article_master');
function shoepos_callback_save_new_article_master()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    // Transform explicit raw array components neatly
    $form_raw = $_POST['form_data'];
    $data = array();
    foreach ($form_raw as $input) {
        $data[$input['name']] = sanitize_text_field($input['value']);
    }

    $t_art = $wpdb->prefix . 'shoepos_articles';
    $article_inserted = $wpdb->insert($t_art, array(
        'article_code' => $data['article_code'],
        'title' => $data['title'],
        'category' => $data['category'],
        'purchase_price' => floatval($data['purchase_price']),
        'retail_price' => floatval($data['retail_price']),
        'wholesale_price' => floatval($data['wholesale_price']),
        'min_wholesale_qty' => intval($data['min_wholesale_qty']),
        'alert_level' => 10
    ));

    if (!$article_inserted) {
        wp_send_json_error("Failed to insert article: " . $wpdb->last_error);
    }

    $article_id = $wpdb->insert_id;

    // Spawn physical multi size matrix stock references with automated layout tags
    $t_matrix = $wpdb->prefix . 'shoepos_matrix_stock';
    $color = sanitize_text_field($_POST['color']);
    $allocations = $_POST['allocations'];

    if (empty($allocations)) {
        wp_send_json_error("No allocations provided.");
    }

    foreach ($allocations as $alloc) {
        $size_str = sanitize_text_field($alloc['size']);
        $qty_pairs = intval($alloc['qty']);
        // Formulated unique global barcode logic index [ARTCODE-COLOR-SIZE]
        $barcode_string = strtoupper($data['article_code'] . '-' . $color . '-' . $size_str);

        $matrix_inserted = $wpdb->insert($t_matrix, array(
            'article_id' => $article_id,
            'size' => $size_str,
            'color' => $color,
            'stock_pairs' => $qty_pairs,
            'stock_cartons' => 0,
            'barcode' => $barcode_string
        ));

        if (!$matrix_inserted) {
            wp_send_json_error("Failed to insert matrix stock for size $size_str: " . $wpdb->last_error);
        }
    }

    wp_send_json_success();
}

// 5.8 Fetch complete global stock inventories matrix catalog
add_action('wp_ajax_shoepos_fetch_global_stock_grid', 'shoepos_callback_fetch_global_stock_grid');
function shoepos_callback_fetch_global_stock_grid()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $results = $wpdb->get_results("
        SELECT a.article_code, a.title, m.color, m.size, m.stock_pairs, m.barcode 
        FROM {$wpdb->prefix}shoepos_articles a 
        INNER JOIN {$wpdb->prefix}shoepos_matrix_stock m ON a.id = m.article_id
        ORDER BY a.id DESC, m.size ASC
    ", ARRAY_A);
    wp_send_json_success($results);
}

// 5.9 Fetch carton assortments for a specific article or all if null


// 5.10 Profit and Loss Engine + FIFO batch deduction compiler framework (MODULE 5)
add_action('wp_ajax_shoepos_calculate_p_and_l', 'shoepos_callback_calculate_p_and_l');
function shoepos_callback_calculate_p_and_l()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $gross_sales = floatval($wpdb->get_var("SELECT SUM(total_amount - discount_total) FROM {$wpdb->prefix}shoepos_sales"));
    $expenses = floatval($wpdb->get_var("SELECT SUM(amount) FROM {$wpdb->prefix}shoepos_expenses"));

    // Simulate real-time standard product cost evaluations via nested lookup vectors
    $cogs = floatval($wpdb->get_var("
        SELECT SUM(i.quantity * a.purchase_price) 
        FROM {$wpdb->prefix}shoepos_sale_items i 
        INNER JOIN {$wpdb->prefix}shoepos_articles a ON i.product_id = a.id
    "));

    $net_profit = $gross_sales - $cogs - $expenses;

    $dead_stock = function_exists('shoepos_fetch_dead_stock_rows') ? shoepos_fetch_dead_stock_rows() : array();

    wp_send_json_success(array(
        'gross_sales' => $gross_sales,
        'cogs' => $cogs,
        'expenses' => $expenses,
        'net_profit' => $net_profit,
        'dead_stock' => $dead_stock
    ));
}

// 5.10 Logging everyday operations cost vectors
add_action('wp_ajax_shoepos_insert_expense_record', 'shoepos_callback_insert_expense_record');
function shoepos_callback_insert_expense_record()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $wpdb->insert($wpdb->prefix . 'shoepos_expenses', array(
        'expense_title' => sanitize_text_field($_POST['title']),
        'amount' => floatval($_POST['amount']),
        'category' => sanitize_text_field($_POST['category']),
        'date' => current_time('Y-m-d'),
        'logged_by' => get_current_user_id()
    ));
    wp_send_json_success();
}

// 5.11 Register defective returns claims directly to standalone quarantine locations
add_action('wp_ajax_shoepos_register_defective_claim', 'shoepos_callback_register_defective_claim');
function shoepos_callback_register_defective_claim()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $inv = sanitize_text_field($_POST['invoice']);
    $code = sanitize_text_field($_POST['code']);
    $size = sanitize_text_field($_POST['size']);
    $color = sanitize_text_field($_POST['color']);
    $type = sanitize_text_field($_POST['type']);
    $remarks = sanitize_text_field($_POST['remarks']);

    $sale_data = $wpdb->get_row($wpdb->prepare("SELECT id, customer_id FROM {$wpdb->prefix}shoepos_sales WHERE invoice_number = %s", $inv), ARRAY_A);

    // If invoice not found, we still allow the claim but log it against a default customer (Walk-in)
    // and record the invoice reference string as a note in remarks.
    $customer_id = $sale_data ? $sale_data['customer_id'] : 1;
    $original_sale_id = $sale_data ? $sale_data['id'] : null;

    if (!$sale_data && !empty($inv)) {
        $remarks .= " [Manual Ref: $inv]";
    }

    $article_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}shoepos_articles WHERE article_code = %s", $code));
    if (!$article_id) {
        wp_send_json_error(shoepos_t('err_code_unknown'));
    }

    // Write into database claim logs table context
    $wpdb->insert($wpdb->prefix . 'shoepos_claims', array(
        'customer_id' => $customer_id,
        'original_sale_id' => $original_sale_id,
        'article_id' => $article_id,
        'size' => $size,
        'color' => $color,
        'claim_type' => $type,
        'remarks' => $remarks,
        'status' => 'Claim_Stock' /* Transferred automatically to quarantine */
    ));

    wp_send_json_success();
}

add_action('wp_ajax_shoepos_fetch_claims_log', 'shoepos_callback_fetch_claims_log');
function shoepos_callback_fetch_claims_log()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $results = $wpdb->get_results("
        SELECT c.id, c.claim_type, c.status, c.claim_date, cu.name as customer_name, a.article_code 
        FROM {$wpdb->prefix}shoepos_claims c
        INNER JOIN {$wpdb->prefix}shoepos_customers cu ON c.customer_id = cu.id
        INNER JOIN {$wpdb->prefix}shoepos_articles a ON c.article_id = a.id
        ORDER BY c.id DESC
    ", ARRAY_A);
    wp_send_json_success($results);
}

// 5.12 Central Management Reporting Engine (MODULE 9)
add_action('wp_ajax_shoepos_generate_custom_report', 'shoepos_callback_generate_custom_report');
function shoepos_callback_generate_custom_report()
{
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;
    $type = sanitize_text_field($_POST['type']);
    $data = array();

    if ($type === 'sales_article') {
        $data = $wpdb->get_results("SELECT a.article_code, a.title, SUM(i.quantity) as total_units_sold, SUM(i.line_total) as generated_revenue FROM {$wpdb->prefix}shoepos_sale_items i INNER JOIN {$wpdb->prefix}shoepos_articles a ON i.product_id = a.id GROUP BY i.product_id", ARRAY_A);
    } elseif ($type === 'khata_outstanding') {
        $data = $wpdb->get_results("SELECT name, phone, credit_limit, current_balance as outstanding_ledger_balance FROM {$wpdb->prefix}shoepos_customers WHERE current_balance > 0 ORDER BY current_balance DESC", ARRAY_A);
    } elseif ($type === 'stock_status') {
        $data = $wpdb->get_results("SELECT a.article_code, m.color, m.size, m.stock_pairs as current_pairs_in_hand FROM {$wpdb->prefix}shoepos_matrix_stock m INNER JOIN {$wpdb->prefix}shoepos_articles a ON m.article_id = a.id WHERE m.stock_pairs < 15", ARRAY_A);
    } elseif ($type === 'claims_summary') {
        $data = $wpdb->get_results("SELECT c.id as claim_id, a.article_code, c.size, c.color, c.claim_type, c.status FROM {$wpdb->prefix}shoepos_claims c INNER JOIN {$wpdb->prefix}shoepos_articles a ON c.article_id = a.id", ARRAY_A);
    } elseif ($type === 'returns_summary') {
        $data = $wpdb->get_results("
            SELECT r.id, s.invoice_number, a.article_code, r.size, r.color, r.quantity, r.refund_amount, r.return_date
            FROM {$wpdb->prefix}shoepos_returns r
            INNER JOIN {$wpdb->prefix}shoepos_sales s ON r.original_sale_id = s.id
            INNER JOIN {$wpdb->prefix}shoepos_articles a ON r.article_id = a.id
            ORDER BY r.id DESC LIMIT 200
        ", ARRAY_A);
    } elseif ($type === 'supplier_ledger') {
        $data = $wpdb->get_results("
            SELECT supplier_name, invoice_ref, total_amount, paid_amount,
                   (total_amount - paid_amount) as balance_due, status, date
            FROM {$wpdb->prefix}shoepos_suppliers_orders ORDER BY id DESC
        ", ARRAY_A);
    }

    wp_send_json_success($data);
}
