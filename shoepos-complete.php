<?php
/**
 * Elite Shoes POS — extended modules (cartons, returns, suppliers, khata recovery, print).
 */
if (!defined('ABSPATH')) exit;

if (!function_exists('shoepos_t')) {
    require_once dirname(__FILE__) . '/shoepos-i18n.php';
}

function shoepos_khata_post_entry($customer_id, $transaction_type, $reference_id, $debit, $credit, $description = '') {
    global $wpdb;
    $customer_id = intval($customer_id);
    if ($customer_id <= 0) return false;

    $t_cust = $wpdb->prefix . 'shoepos_customers';
    $t_khata = $wpdb->prefix . 'shoepos_customer_khata';

    $prev = floatval($wpdb->get_var($wpdb->prepare("SELECT current_balance FROM $t_cust WHERE id = %d", $customer_id)));
    $new_balance = $prev + floatval($debit) - floatval($credit);

    $wpdb->query($wpdb->prepare("UPDATE $t_cust SET current_balance = %f WHERE id = %d", $new_balance, $customer_id));
    $wpdb->insert($t_khata, array(
        'customer_id' => $customer_id,
        'transaction_type' => $transaction_type,
        'reference_id' => $reference_id,
        'debit' => floatval($debit),
        'credit' => floatval($credit),
        'running_balance' => $new_balance,
        'description' => $description,
        'date' => current_time('mysql'),
    ));
    return array('running_balance' => $new_balance, 'reference_id' => $reference_id);
}

/* ——— Carton assortments ——— */
add_action('wp_ajax_shoepos_save_carton_assortment', 'shoepos_callback_save_carton_assortment');
function shoepos_callback_save_carton_assortment() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $article_code = sanitize_text_field($_POST['article_code']);
    $name = sanitize_text_field($_POST['assortment_name']);
    $distribution = isset($_POST['size_distribution']) ? wp_unslash($_POST['size_distribution']) : '';
    $total = intval($_POST['total_pairs_per_carton']);

    if (empty($article_code) || empty($name) || empty($distribution)) {
        wp_send_json_error(shoepos_t('err_carton_incomplete'));
    }

    $dist = json_decode($distribution, true);
    if (!is_array($dist)) wp_send_json_error(shoepos_t('err_dist_invalid'));

    $article_id = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}shoepos_articles WHERE article_code = %s",
        $article_code
    ));
    if (!$article_id) wp_send_json_error(shoepos_t('err_article_not_found'));

    $calc_total = array_sum(array_map('intval', $dist));
    if ($total <= 0) $total = $calc_total;

    $wpdb->insert($wpdb->prefix . 'shoepos_carton_assortments', array(
        'article_id' => $article_id,
        'assortment_name' => $name,
        'size_distribution' => wp_json_encode($dist),
        'total_pairs_per_carton' => $total,
    ));
    wp_send_json_success(array('id' => $wpdb->insert_id));
}

add_action('wp_ajax_shoepos_fetch_carton_assortments', 'shoepos_callback_fetch_carton_assortments');
function shoepos_callback_fetch_carton_assortments() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $article_code = isset($_POST['article_code']) ? sanitize_text_field($_POST['article_code']) : '';

    if ($article_code) {
        $rows = $wpdb->get_results($wpdb->prepare("
            SELECT ca.id, ca.assortment_name, ca.size_distribution, ca.total_pairs_per_carton, a.article_code, a.title
            FROM {$wpdb->prefix}shoepos_carton_assortments ca
            INNER JOIN {$wpdb->prefix}shoepos_articles a ON ca.article_id = a.id
            WHERE a.article_code = %s
        ", $article_code), ARRAY_A);
    } else {
        $rows = $wpdb->get_results("
            SELECT ca.id, ca.assortment_name, ca.size_distribution, ca.total_pairs_per_carton, a.article_code, a.title
            FROM {$wpdb->prefix}shoepos_carton_assortments ca
            INNER JOIN {$wpdb->prefix}shoepos_articles a ON ca.article_id = a.id
            ORDER BY ca.id DESC
        ", ARRAY_A);
    }

    foreach ($rows as &$r) {
        $r['size_distribution'] = json_decode($r['size_distribution'], true);
    }
    wp_send_json_success($rows);
}

/* ——— Khata recovery ——— */
add_action('wp_ajax_shoepos_post_khata_recovery', 'shoepos_callback_post_khata_recovery');
function shoepos_callback_post_khata_recovery() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $customer_id = intval($_POST['customer_id']);
    $amount = floatval($_POST['amount']);
    $note = sanitize_textarea_field($_POST['note'] ?? '');

    if ($customer_id <= 0 || $amount <= 0) wp_send_json_error(shoepos_t('err_customer_amount'));

    $wpdb->query('START TRANSACTION');
    $ref = 'REC-' . time();
    $result = shoepos_khata_post_entry($customer_id, 'Recovery', $ref, 0, $amount, $note ?: 'ادائیگی وصولی');
    $wpdb->query('COMMIT');

    wp_send_json_success($result);
}

/* ——— Sales returns ——— */
add_action('wp_ajax_shoepos_process_sale_return', 'shoepos_callback_process_sale_return');
function shoepos_callback_process_sale_return() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $invoice = sanitize_text_field($_POST['invoice_number']);
    $code = sanitize_text_field($_POST['article_code']);
    $size = sanitize_text_field($_POST['size']);
    $color = sanitize_text_field($_POST['color']);
    $qty = intval($_POST['quantity']);
    $refund = floatval($_POST['refund_amount']);
    $reason = sanitize_textarea_field($_POST['reason'] ?? '');
    $replace_code = sanitize_text_field($_POST['replaced_article_code'] ?? '');

    if ($qty <= 0) wp_send_json_error(shoepos_t('err_qty_invalid'));

    $sale = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}shoepos_sales WHERE invoice_number = %s",
        $invoice
    ), ARRAY_A);
    if (!$sale) wp_send_json_error(shoepos_t('err_invoice_not_found'));

    $article_id = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}shoepos_articles WHERE article_code = %s",
        $code
    ));
    if (!$article_id) wp_send_json_error(shoepos_t('err_article_not_found'));

    $sold = $wpdb->get_var($wpdb->prepare("
        SELECT SUM(quantity) FROM {$wpdb->prefix}shoepos_sale_items
        WHERE sale_id = %d AND product_id = %d AND size = %s AND color = %s
    ", $sale['id'], $article_id, $size, $color));
    if (intval($sold) < $qty) wp_send_json_error(shoepos_t('err_return_qty'));

    $wpdb->query('START TRANSACTION');

    $wpdb->insert($wpdb->prefix . 'shoepos_returns', array(
        'original_sale_id' => $sale['id'],
        'customer_id' => $sale['customer_id'],
        'article_id' => $article_id,
        'size' => $size,
        'color' => $color,
        'quantity' => $qty,
        'refund_amount' => $refund,
        'replaced_article_code' => $replace_code ?: null,
        'reason' => $reason,
    ));

    $wpdb->query($wpdb->prepare("
        UPDATE {$wpdb->prefix}shoepos_matrix_stock
        SET stock_pairs = stock_pairs + %d
        WHERE article_id = %d AND size = %s AND color = %s
    ", $qty, $article_id, $size, $color));

    if ($sale['customer_id'] > 0 && $refund > 0) {
        shoepos_khata_post_entry(
            $sale['customer_id'],
            'Refund',
            'RET-' . $invoice,
            0,
            $refund,
            'واپسی: ' . $invoice . ' — ' . $code
        );
    }

    $wpdb->query('COMMIT');
    wp_send_json_success(array('return_id' => $wpdb->insert_id));
}

add_action('wp_ajax_shoepos_fetch_returns_log', 'shoepos_callback_fetch_returns_log');
function shoepos_callback_fetch_returns_log() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $rows = $wpdb->get_results("
        SELECT r.id, r.return_date, r.quantity, r.refund_amount, r.reason, r.size, r.color,
               a.article_code, s.invoice_number, cu.name as customer_name
        FROM {$wpdb->prefix}shoepos_returns r
        INNER JOIN {$wpdb->prefix}shoepos_articles a ON r.article_id = a.id
        INNER JOIN {$wpdb->prefix}shoepos_sales s ON r.original_sale_id = s.id
        LEFT JOIN {$wpdb->prefix}shoepos_customers cu ON r.customer_id = cu.id
        ORDER BY r.id DESC LIMIT 100
    ", ARRAY_A);
    wp_send_json_success($rows);
}

/* ——— Supplier orders ——— */
add_action('wp_ajax_shoepos_save_supplier_order', 'shoepos_callback_save_supplier_order');
function shoepos_callback_save_supplier_order() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $wpdb->insert($wpdb->prefix . 'shoepos_suppliers_orders', array(
        'supplier_name' => sanitize_text_field($_POST['supplier_name']),
        'invoice_ref' => sanitize_text_field($_POST['invoice_ref']),
        'total_amount' => floatval($_POST['total_amount']),
        'paid_amount' => floatval($_POST['paid_amount'] ?? 0),
        'status' => sanitize_text_field($_POST['status'] ?? 'Pending'),
    ));
    wp_send_json_success(array('id' => $wpdb->insert_id));
}

add_action('wp_ajax_shoepos_fetch_supplier_orders', 'shoepos_callback_fetch_supplier_orders');
function shoepos_callback_fetch_supplier_orders() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;
    $rows = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}shoepos_suppliers_orders ORDER BY id DESC LIMIT 100", ARRAY_A);
    wp_send_json_success($rows);
}

add_action('wp_ajax_shoepos_update_supplier_order', 'shoepos_callback_update_supplier_order');
function shoepos_callback_update_supplier_order() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $id = intval($_POST['order_id']);
    $paid = floatval($_POST['paid_amount']);
    $status = sanitize_text_field($_POST['status']);

    $wpdb->update($wpdb->prefix . 'shoepos_suppliers_orders', array(
        'paid_amount' => $paid,
        'status' => $status,
    ), array('id' => $id));

    wp_send_json_success();
}

/* ——— Claims status ——— */
add_action('wp_ajax_shoepos_update_claim_status', 'shoepos_callback_update_claim_status');
function shoepos_callback_update_claim_status() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $id = intval($_POST['claim_id']);
    $status = sanitize_text_field($_POST['status']);
    $allowed = array('Claim_Stock', 'Supplier_Pending', 'Settled');
    if (!in_array($status, $allowed, true)) wp_send_json_error(shoepos_t('err_status_invalid'));

    $wpdb->update($wpdb->prefix . 'shoepos_claims', array('status' => $status), array('id' => $id));
    wp_send_json_success();
}

/* ——— Invoice print data ——— */
add_action('wp_ajax_shoepos_get_invoice_print', 'shoepos_callback_get_invoice_print');
function shoepos_callback_get_invoice_print() {
    check_ajax_referer('shoepos_security_validation', 'security');
    global $wpdb;

    $inv = sanitize_text_field($_POST['invoice_number']);
    $sale = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}shoepos_sales WHERE invoice_number = %s", $inv), ARRAY_A);
    if (!$sale) wp_send_json_error(shoepos_t('err_bill_not_found'));

    $cust_name = 'عام گاہک';
    if ($sale['customer_id'] > 0) {
        $cust_name = $wpdb->get_var($wpdb->prepare(
            "SELECT name FROM {$wpdb->prefix}shoepos_customers WHERE id = %d",
            $sale['customer_id']
        ));
    }

    $items = $wpdb->get_results($wpdb->prepare("
        SELECT i.*, a.article_code, a.title
        FROM {$wpdb->prefix}shoepos_sale_items i
        INNER JOIN {$wpdb->prefix}shoepos_articles a ON i.product_id = a.id
        WHERE i.sale_id = %d
    ", $sale['id']), ARRAY_A);

    wp_send_json_success(array(
        'sale' => $sale,
        'customer_name' => $cust_name,
        'items' => $items,
        'branding' => SHOE_POS_BRANDING,
    ));
}

/* ——— Dead stock (90+ days no sales) ——— */
function shoepos_fetch_dead_stock_rows() {
    global $wpdb;
    $prefix = $wpdb->prefix;
    return $wpdb->get_results("
        SELECT a.article_code, m.color, m.size, m.stock_pairs,
               COALESCE(DATEDIFF(NOW(), MAX(s.sale_date)), 999) as days_idle
        FROM {$prefix}shoepos_matrix_stock m
        INNER JOIN {$prefix}shoepos_articles a ON m.article_id = a.id
        LEFT JOIN {$prefix}shoepos_sale_items si ON si.product_id = a.id AND si.size = m.size AND si.color = m.color
        LEFT JOIN {$prefix}shoepos_sales s ON s.id = si.sale_id
        WHERE m.stock_pairs > 0
        GROUP BY m.id, a.article_code, m.color, m.size, m.stock_pairs
        HAVING days_idle >= 90
        ORDER BY days_idle DESC
        LIMIT 25
    ", ARRAY_A);
}
