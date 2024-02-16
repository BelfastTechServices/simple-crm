<?php

// Save path of directory containing index.php
$crm_root = dirname(__FILE__);

// Bootstrap the site
require_once('include/crm.inc.php');

if (!user_id()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    print 'Please log in to export.';
    exit;
}

// Only exports offered by the site's own export links run
$name = (isset($_GET['name']) && is_string($_GET['name'])) ? $_GET['name'] : '';
$opts_json = (isset($_GET['opts']) && is_string($_GET['opts'])) ? $_GET['opts'] : '';
$sig = (isset($_GET['sig']) && is_string($_GET['sig'])) ? $_GET['sig'] : '';
$opts = json_decode($opts_json, true);
if ($name === '' || !is_array($opts) || !hash_equals(table_export_signature($name, $opts_json), $sig)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    print 'This export link is not valid or has expired. Please go back, reload the page and use its export link again.';
    exit;
}

header('Content-type: text/csv');
header('Content-Disposition: attachment; filename="export.csv"');
print theme('table_csv', $name, $opts);
