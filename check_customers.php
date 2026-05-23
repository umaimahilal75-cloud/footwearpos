<?php
require_once('../../../wp-load.php');
global $wpdb;
$results = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}shoepos_customers LIMIT 10", ARRAY_A);
print_r($results);
?>