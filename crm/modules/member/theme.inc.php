<?php

/**
 * @return The themed html for a member email report.
 * @param $opts Options to pass to member_data().
 */
function theme_member_email_report ($opts = array()) {
    $output = '<div class="member-email-report">';
    $output .= '<h2>Member Email Report</h2>';
    $output .= '<textarea rows="10" cols="80">';
    $output .= crm_escape(member_email_report($opts));
    $output .= '</textarea>';
    $output .= '</div>';
    return $output;
}

/**
 * Return the text of an email notifying administrators that a user has been created.
 * @param $cid The contact id of the new member.
 */
function theme_member_created_email ($cid) {
    // Get info on the logged in user
    $adminName = theme_contact_name(user_id());
    // Get info on member
    $data = member_data(array('cid'=>$cid));
    if (empty($data)) {
        return '';
    }
    $contact = $data[0]['contact'];
    $details = $data[0]['member'];
    $name = theme_contact_name($contact['cid']);
    $output = "<p>Contact info:<br/>\n";
    $output .= "Name: $name<br/>\n";
    $output .= "Email: " . crm_escape($contact['email']) . "<br/>\n";
    $output .= "Phone: " . crm_escape($contact['phone']) . "\n</p>\n";
    $output .= "<p>Member info:<br/>\n";
    $output .= "Address 1: " . crm_escape($details['address1']) . "<br/>\n";
    $output .= "Address 2: " . crm_escape($details['address2']) . "<br/>\n";
    $output .= "Address 3: " . crm_escape($details['address3']) . "<br/>\n";
    $output .= "Town/City: " . crm_escape($details['town_city']) . "<br/>\n";
    $output .= "Zip/Postal Code: " . crm_escape($details['zipcode']) . "\n</p>\n";
    if (user_id()) {
        $output .= "<p>Entered by: $adminName</p>\n";
    } else {
        $output .= "<p>User self-registered</p>\n";
    }
    return $output;
}

/**
 * Return the text of an email welcoming a new member.
 * @param $cid The contact id of the new member.
 * @param $confirm_url The url for the new user to confirm their email.
 */
function theme_member_welcome_email ($cid, $confirm_url) {
    $contact = crm_get_one('contact', array('cid'=>$cid));
    $vars = array(
        'type' => 'welcome'
        , 'confirm_url' => $confirm_url
        , 'username' => $contact['user']['username']
    );
    return template_render('email', $vars);
}
