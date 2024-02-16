<?php

/**
 * @return A comma-separated list of member emails.
 * @param $opts Options to pass to member_data().
 */
function member_email_report ($opts = array()) {
    $result = array();
    foreach (member_data($opts) as $row) {
        $email = trim((string)$row['contact']['email']);
        if (!empty($email)) {
            $result[] = $email;
        }
    }
    return join(', ', $result);
}
