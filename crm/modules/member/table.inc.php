<?php

/**
 * Return a table structure representing members.
 * @param $opts Options to pass to member_data().
 * @return The table structure.
 */
function member_table ($opts = null) {
    // Ensure user is allowed to view members
    if (!user_access('member_view')) {
        return null;
    }
    // Determine settings
    $export = false;
    foreach ($opts as $option => $value) {
        switch ($option) {
            case 'export':
                $export = $value;
                break;
        }
    }
    // Get member data
    $members = member_data($opts);
    // Create table structure
    $table = array(
        'id' => ''
        , 'class' => ''
        , 'rows' => array()
    );
    // Add columns
    $table['columns'] = array();
    if (user_access('member_view')) {
        if ($export) {
            $table['columns'][] = array('title'=>'Contact ID','class'=>'');
            $table['columns'][] = array('title'=>'Last','class'=>'');
            $table['columns'][] = array('title'=>'First','class'=>'');
            $table['columns'][] = array('title'=>'Middle','class'=>'');
        } else {
            $table['columns'][] = array('title'=>'Name','class'=>'');
        }
        $table['columns'][] = array('title'=>'Role(s)','class'=>'');
        $table['columns'][] = array('title'=>'E-Mail','class'=>'');
        $table['columns'][] = array('title'=>'Phone','class'=>'');
        $table['columns'][] = array('title'=>'Created By','class'=>'');
        $table['columns'][] = array('title'=>'Created Date','class'=>'');
        $table['columns'][] = array('title'=>'Created Time','class'=>'');
    }
    // Add ops column
    if (!$export && (user_access('member_edit') || user_access('member_delete'))) {
        $table['columns'][] = array('title'=>'Ops','class'=>'');
    }
    // Loop through member data
    foreach ($members as $member) {
        // Add user data
        $row = array();
        if ((user_access('member_view') && $member['contact']['cid'] == user_id()) || user_access('member_list')) {
            // Construct name
            $contact = $member['contact'];
            $name_link = theme('contact_name', $contact, true);
            // Construct role info
            $data = user_data(array('cid'=>$contact['cid']));
            $role = empty($data) ? '' : implode(", ", $data[0]['roles']);
            // Add cells
            if ($export) {
                $row[] = crm_escape($member['contact']['cid']);
                $row[] = crm_escape($member['contact']['lastName']);
                $row[] = crm_escape($member['contact']['firstName']);
                $row[] = crm_escape($member['contact']['middleName']);
            } else {
                $row[] = $name_link;
            }
            $row[] = crm_escape($role);
            $row[] = crm_escape($member['contact']['email']);
            $row[] = crm_escape($member['contact']['phone']);
            if (!($member['contact']['createdBy'] == "Self-Registration")) {
                $row[] = theme('contact_name', $member['contact']['createdBy'], true);
            } else {
                $row[] = crm_escape($member['contact']['createdBy']);
            }
            $row[] = crm_escape($member['contact']['createdDate']);
            $row[] = crm_escape($member['contact']['createdTime']);
            // Construct ops array
            $ops = array();
            // Add edit op
            if (user_access('member_edit')) {
                $ops[] = '<a href="' . crm_escape(crm_url('contact&cid=' . $member['cid'] . '&tab=edit')) . '">edit</a>';
            }
            // Add delete op
            if (user_access('member_delete')) {
                $ops[] = '<a href="' . crm_escape(crm_url('delete&type=contact&id=' . $member['cid'])) . '">delete</a>';
            }
            // Add ops row
            if (!$export && (user_access('member_edit') || user_access('member_delete'))) {
                $row[] = join(' ', $ops);
            }
            // Add row to table
            $table['rows'][] = $row;
        }
    }
    // Return table
    return $table;
}

/**
 * Return a table structure representing members' details.
 * @param $opts Options to pass to member_data().
 * @return The table structure.
 */
function member_details_table ($opts = null) {
    // Ensure user is allowed to view members
    if (!user_access('member_view')) {
        return null;
    }
    // Determine settings
    $export = false;
    foreach ($opts as $option => $value) {
        switch ($option) {
            case 'export':
                $export = $value;
                break;
        }
    }
    // Get member data
    $members = member_data($opts);
    // Create table structure
    $table = array(
        'id' => ''
        , 'class' => ''
        , 'rows' => array()
    );
    // Add columns
    $table['columns'] = array();
    if (user_access('member_view')) {
        $table['columns'][] = array('title'=>'Address 1','class'=>'');
        $table['columns'][] = array('title'=>'Address 2','class'=>'');
        $table['columns'][] = array('title'=>'Address 3','class'=>'');
        $table['columns'][] = array('title'=>'Town/City','class'=>'');
        $table['columns'][] = array('title'=>'Zip/Postal Code','class'=>'');
    }
    // Add ops column
    if (!$export && user_access('member_edit')) {
        $table['columns'][] = array('title'=>'Ops','class'=>'');
    }
    // Loop through member data
    foreach ($members as $member) {
        // Only staff who list members, or the member themselves
        if (!user_access('member_list') && $member['cid'] != user_id()) {
            continue;
        }
        // Add user data
        $row = array();
        if (user_access('member_view')) {
            $row[] = crm_escape($member['member']['address1']);
            $row[] = crm_escape($member['member']['address2']);
            $row[] = crm_escape($member['member']['address3']);
            $row[] = crm_escape($member['member']['town_city']);
            $row[] = crm_escape($member['member']['zipcode']);
        }
        // Construct ops array
        $ops = array();
        // Add edit op
        if (user_access('member_edit')) {
            $ops[] = '<a href="' . crm_escape(crm_url('contact&cid=' . $member['cid'] . '&tab=edit')) . '">edit</a>';
        }
        // Add ops row
        if (!$export && (user_access('member_edit'))) {
            $row[] = join(' ', $ops);
        }
        // Add row to table
        $table['rows'][] = $row;
    }
    // Return table
    return $table;
}
