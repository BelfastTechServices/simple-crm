<?php

// Save path of directory containing index.php
$crm_root = dirname(__FILE__);

// Bootstrap the site
include('include/crm.inc.php');

header('Content-Type: application/json; charset=utf-8');
$command = (isset($_GET['command']) && is_string($_GET['command'])) ? $_GET['command'] : '';
$term = (isset($_GET['term']) && is_string($_GET['term'])) ? $_GET['term'] : '';
// Each *_autocomplete function checks the user's permissions
$handler = $command . '_autocomplete';
if (preg_match('/^[a-z][a-z0-9_]*$/', $command) && function_exists($handler)) {
    print json_encode(call_user_func($handler, $term));
} else {
    print '[]';
}
