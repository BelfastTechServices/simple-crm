<?php

/**
 * @return The CSRF token for the current session, created on first use.
 */
function crm_csrf_token () {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * @return Commands that may run without a CSRF token. They only change the
 *   visitor's own session.
 */
function crm_csrf_exempt_commands () {
    return array('logout');
}

/**
 * Check that a command request carries the session's CSRF token. Every form
 * rendered by theme_form() with method post includes it. Commands sent by GET
 * (other than the exempt ones) are rejected.
 * @param $command The command name.
 * @return true if the command may run.
 */
function crm_csrf_check ($command) {
    if (in_array($command, crm_csrf_exempt_commands(), true)) {
        return true;
    }
    $sent = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
    return $sent !== '' && hash_equals(crm_csrf_token(), $sent);
}

/**
 * Process a command and redirect.
 * @param $command The name of the command to process
 * @return The url to redirect to.
 */
function command ($command) {
    // Initialize url and parameters
    $url = '';
    $params = array();
    // Call legacy handler if it exists
    $handler = "command_$command";
    if (function_exists($handler)) {
        $res = call_user_func($handler);
        // Split result into file and params
        $parts = explode('?', $res);
        $url = $parts[0];
        if (sizeof($parts) > 0) {
            $clauses = explode('&', $parts[1]);
            foreach ($clauses as $clause) {
                $keyvalue = explode('=', $clause);
                if (sizeof($keyvalue) > 1) {
                    $params[$keyvalue[0]] = $keyvalue[1];
                }
            }
        }
    }
    // Call the handler for each module if it exists
    foreach (module_list() as $module) {
        $handler = "{$module}_command";
        if (function_exists($handler)) {
            $handler($command, $url, $params);
        }
    }
    // Error if the url is still empty
    if (empty($url)) {
        error_register('No such command: ' . crm_escape($command));
        $url = crm_url();
    }
    $url .= '?';
    $parts = array();
    foreach ($params as $key => $value) {
        $parts[] = $key . '=' . $value;
    }
    return $url . implode('&', $parts);
}
