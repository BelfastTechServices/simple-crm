<?php

/**
 * Handle member add request.
 * @return The url to display when complete.
 */
function command_member_add () {
    global $db_connect;
    global $esc_post;
    // Verify permissions
    if (!user_access('member_add')) {
        error_register('Permission denied: member_add');
        return crm_url('members');
    }
    if (!user_access('contact_add')) {
        error_register('Permission denied: contact_add');
        return crm_url('members');
    }
    if (!user_access('user_add')) {
        error_register('Permission denied: user_add');
        return crm_url('members');
    }
    if (!isset($_POST['firstName']) || trim((string)$_POST['firstName']) === '') {
        error_register('First name is required');
        return crm_url('members&tab=add');
    }
    // Find username or create a new one
    $username = (isset($_POST['username']) ? $_POST['username'] : '');
    if (empty($username)) {
        $username = user_suggest_username($_POST['firstName'], isset($_POST['lastName']) ? $_POST['lastName'] : '');
    }
    if (empty($username)) {
        error_register('Please specify a username');
        return crm_url('members&tab=add');
    }
    if (strlen($username) > 32) {
        error_register('Username must be 32 characters or fewer');
        return crm_url('members&tab=add');
    }
    // Check for duplicate usernames
    if (!empty($username)) {
        // Check whether username is in use
        $test_username = $username;
        $esc_test_username = mysqli_real_escape_string($db_connect, $test_username);
        $sql = "
            SELECT *
            FROM `user`
            WHERE `username`='$esc_test_username'
        ";
        $res = mysqli_query($db_connect, $sql);
        if (!$res) crm_error(mysqli_error($db_connect));
        $username_row = mysqli_fetch_assoc($res);
        if (!$username_row) {
            $username = $test_username;
        } else {
            error_register('Username already in use, please specify a different username');
            return crm_url('members&tab=add');
        }
    }
    // Check for duplicate email addresses
    $email = (isset($_POST['email']) ? $_POST['email'] : '');
    if (!empty($email)) {
        // Check whether email address is in use
        $test_email = $email;
        $esc_test_email = mysqli_real_escape_string($db_connect, $test_email);
        $sql = "
            SELECT *
            FROM `contact`
            WHERE `email`='$esc_test_email'
        ";
        $res = mysqli_query($db_connect, $sql);
        if (!$res) crm_error(mysqli_error($db_connect));
        $email_row = mysqli_fetch_assoc($res);
        if (!$email_row) {
            $email = $test_email;
        } else {
            error_register('Email address already in use');
            error_register('Please specify a different email address');
            return crm_url('members&tab=add');
        }
    }
    // Build contact object
    $contact = array(
        'firstName' => $_POST['firstName']
        , 'middleName' => (isset($_POST['middleName']) ? $_POST['middleName'] : '')
        , 'lastName' => (isset($_POST['lastName']) ? $_POST['lastName'] : '')
        , 'email' => $email
        , 'phone' => (isset($_POST['phone']) ? $_POST['phone'] : '')
    );
    // Add user fields
    $user = array('username' => $username);
    $contact['user'] = $user;
    // Add member fields; an unticked checkbox is not posted
    $member = array();
    foreach (member_detail_fields() as $field) {
        $member[$field] = isset($_POST[$field]) ? $_POST[$field] : '';
    }
    $contact['member'] = $member;
    if (!member_check_details($member)) {
        return crm_url('members&tab=add');
    }
    // Save to database
    $contact = contact_save($contact);
    if (empty($contact)) {
        return crm_url('members&tab=add');
    }
    $esc_cid = mysqli_real_escape_string($db_connect, $contact['cid']);
    // Notify admins
    $headers = email_headers();
    if (!empty(get_email_to())) {
        $name = theme_contact_name($contact['cid']);
        $content = theme('member_created_email', $contact['cid']);
        mail(get_email_to(), email_header_encode("New Member: $name"), $content, $headers);
    }
    // Notify user
    $confirm_url = user_reset_password_url($contact['user']['username']);
    $content = theme('member_welcome_email', $contact['user']['cid'], $confirm_url);
    if (!empty($email)) {
        mail($email, email_header_encode("Welcome to " . get_org_name()), $content, $headers);
    }
    return crm_url("contact&cid=$esc_cid");
}

/**
 * Handle member edit request.
 * @return The url to display when complete.
 */
function command_member_edit () {
    $cid = isset($_POST['cid']) ? (int)$_POST['cid'] : 0;
    // Same rule as the Edit Member Details tab: the member, or staff who
    // can edit contacts and members
    if ($cid != user_id() && !(user_access('contact_edit') && user_access('member_edit'))) {
        error_register('Permission denied: member_edit');
        return crm_url("contact&cid=$cid");
    }
    $member = array('cid' => $cid);
    foreach (member_detail_fields() as $field) {
        $member[$field] = isset($_POST[$field]) ? $_POST[$field] : '';
    }
    if (member_save($member) !== null) {
        message_register('Member details updated');
    }
    return crm_url("contact&cid=$cid");
}

/**
 * Handle member import request.
 * @return The url to display on completion.
 */
function command_member_import () {
    global $db_connect;
    // Verify permissions
    if (!user_access('member_add')) {
        error_register('Permission denied: member_add');
        return crm_url('members');
    }
    if (!user_access('contact_add')) {
        error_register('Permission denied: contact_add');
        return crm_url('members');
    }
    if (!user_access('user_add')) {
        error_register('Permission denied: user_add');
        return crm_url('members');
    }
    if (!array_key_exists('member-file', $_FILES)) {
        error_register('No member file uploaded');
        return crm_url('members&tab=import');
    }
    $csv = file_get_contents($_FILES['member-file']['tmp_name']);
    $data = csv_parse($csv);
    $row_cntr = 0;
    $mandatory_fields = array('firstname');
    foreach ($data as $row) {
        // Convert row keys to lowercase and remove spaces
        foreach ($row as $key => $value) {
            $new_key = str_replace(' ', '', strtolower($key));
            unset($row[$key]);
            $row[$new_key] = $value;
        }
        // Columns missing from the file are blank
        $row += array_fill_keys(array_merge(array('firstname', 'middlename', 'lastname', 'email', 'phone', 'username'), member_detail_fields()), '');
        // Check for empty mandatory fields
        $row_cntr++;
        $missing_fields = array();
        foreach ($mandatory_fields as $m_field) {
            if (empty($row[$m_field])) {
                array_push($missing_fields, $m_field);
            }
        }
        if ($missing_fields) {
            error_register("Skipping row <b>$row_cntr</b>. Missing field(s) <b>" . crm_escape(implode(',', $missing_fields)) . "</b>");
            continue;
        }
        // Find username or create a new one
        $username = $row['username'];
        if (empty($username)) {
            $username = user_suggest_username($row['firstname'], $row['lastname']);
        }
        if (empty($username)) {
            error_register('Please specify a username');
            return crm_url('members&tab=import');
        }
        if (strlen($username) > 32) {
            error_register('Skipping row <b>' . $row_cntr . '</b>. Username must be 32 characters or fewer');
            continue;
        }
        // Check for duplicate usernames
        if (!empty($username)) {
            // Check whether username is in use
            $test_username = $username;
            $esc_test_username = mysqli_real_escape_string($db_connect, $test_username);
            $sql = "
                SELECT *
                FROM `user`
                WHERE `username`='$esc_test_username'
            ";
            $res = mysqli_query($db_connect, $sql);
            if (!$res) crm_error(mysqli_error($db_connect));
            $username_row = mysqli_fetch_assoc($res);
            if (!$username_row) {
                $username = $test_username;
            } else {
                error_register('Username <b>' . crm_escape($username_row['username']) . '</b> already in use, skipping entry');
                continue;
            }
        }
        // Check for duplicate email addresses
        $email = $row['email'];
        if (!empty($email)) {
            // Check whether email address is in use
            $test_email = $email;
            $esc_test_email = mysqli_real_escape_string($db_connect, $test_email);
            $sql = "
                SELECT *
                FROM `contact`
                WHERE `email`='$esc_test_email'
            ";
            $res = mysqli_query($db_connect, $sql);
            if (!$res) crm_error(mysqli_error($db_connect));
            $email_row = mysqli_fetch_assoc($res);
            if (!$email_row) {
                $email = $test_email;
            } else {
                error_register('Email address <b>' . crm_escape($email_row['email']) . '</b> already in use');
                error_register('Skipping this entry');
                continue;
            }
        }
        // Build contact object
        $contact = array(
            'firstName' => $row['firstname']
            , 'middleName' => $row['middlename']
            , 'lastName' => $row['lastname']
            , 'email' => $email
            , 'phone' => $row['phone']
        );
        // Add user fields
        $user = array('username' => $username);
        $contact['user'] = $user;
        // Add member fields
        $member = array(
            'address1' => $row['address1']
            , 'address2' => $row['address2']
            , 'address3' => $row['address3']
            , 'town_city' => $row['town_city']
            , 'zipcode' => $row['zipcode']
        );
        $contact['member'] = $member;
        if (!member_check_details($member)) {
            continue;
        }
        // Save to database
        $contact = contact_save($contact);
        if (empty($contact)) {
            continue;
        }
        message_register('Created user ' . crm_escape($contact['user']['username'] . ": {$contact['firstName']} {$contact['lastName']}"));
        // Notify admins
        $headers = email_headers();
        if (!empty(get_email_to())) {
            $name = theme_contact_name($contact['cid']);
            $content = theme('member_created_email', $contact['cid']);
            mail(get_email_to(), email_header_encode("New Member: $name"), $content, $headers);
        }
        // Notify user
        $confirm_url = user_reset_password_url($user['username']);
        $content = theme('member_welcome_email', $contact['user']['cid'], $confirm_url);
        if (!empty($email)) {
            mail($email, email_header_encode("Welcome to " . get_org_name()), $content, $headers);
        }
    }
    return crm_url('members');
}

/**
 * Handle member renotify request. Only members are sent the member
 * welcome email.
 * @return The url to display on completion.
 */
function command_member_renotify() {
    // Same permissions as the Renotify tab
    if (!user_access('member_add') || !user_access('contact_add') || !user_access('user_add')) {
        error_register('Permission denied: member_add');
        return crm_url('members');
    }
    $cids = (isset($_POST['cid']) && is_array($_POST['cid'])) ? array_map('intval', $_POST['cid']) : array();
    $sent = 0;
    foreach (member_data(array('cid' => $cids)) as $member) {
        if (user_send_welcome((int)$member['cid'], 'member_welcome_email')) {
            $sent++;
        }
    }
    message_register("Welcome email sent to $sent user(s)");
    return crm_url('members&tab=renotify');
}
