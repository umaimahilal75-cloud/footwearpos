<?php
require_once('../../../wp-load.php');
global $wpdb;

$search = 'SKECHER-BRN-10';
$t_art = $wpdb->prefix . 'shoepos_articles';
$t_mat = $wpdb->prefix . 'shoepos_matrix_stock';

$query = $wpdb->prepare("
    SELECT a.id as article_id, a.article_code, a.title, m.size, m.color, m.stock_pairs, m.barcode
    FROM $t_art a
    INNER JOIN $t_mat m ON a.id = m.article_id
    WHERE a.article_code = %s OR m.barcode = %s
", $search, $search);

$results = $wpdb->get_results($query, ARRAY_A);

echo "Search Results for '$search':\n";
print_r($results);

if (empty($results)) {
    echo "\nSearching for 'SKECHER' as article code...\n";
    $art = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t_art WHERE article_code LIKE %s", '%SKECHER%'), ARRAY_A);
    print_r($art);
}
?>