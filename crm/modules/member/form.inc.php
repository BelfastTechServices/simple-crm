<?php

// Members /////////////////////////////////////////////////////////////////////

/**
 * @return The form structure for adding a member.
 */
function member_add_form () {
    // Start with contact form
    $form = crm_get_form('contact');
    // Change form command
    $form['command'] = 'member_add';
    // Add member data
    $form['fields'][] = array(
        'type' => 'fieldset'
        , 'label' => 'User Info'
        , 'fields' => array(
            array(
                'type' => 'text'
                , 'label' => 'Username'
                , 'name' => 'username'
            )
        )
    );
    $form['fields'][] = array(
        'type' => 'fieldset'
        , 'label' => 'Member Address Details'
        , 'fields' => array(
            array(
                'type' => 'text'
                , 'label' => 'Address 1'
                , 'name' => 'address1'
            )
            , array(
                'type' => 'text'
                , 'label' => 'Address 2'
                , 'name' => 'address2'
            )
            , array(
                'type' => 'text'
                , 'label' => 'Address 3'
                , 'name' => 'address3'
            )
            , array(
                'type' => 'text'
                , 'label' => 'Town/City'
                , 'name' => 'town_city'
            )
            , array(
                'type' => 'text'
                , 'label' => 'Zip/Postal Code'
                , 'name' => 'zipcode'
            )
        )
    );
    return $form;
}

/**
 * @return The form structure for editing a member.
 */
function member_edit_form ($cid) {
    // Create form
    if ($cid) {
        $member_data = crm_get_data('member', array('cid'=>$cid));
        $member = $member_data[0]['member'];
    }
    $form = array(
        'type' => 'form'
        , 'method' => 'post'
        , 'command' => 'member_edit'
        , 'hidden' => array(
            'cid' => $cid
        )
        , 'fields' => array()
        , 'submit' => 'Update'
    );
    // Edit member data
    $form['fields'][] = array(
        'type' => 'fieldset'
        , 'label' => 'Edit Member Address Details'
        , 'fields' => array(
            array(
                'type' => 'text'
                , 'label' => 'Address 1'
                , 'name' => 'address1'
                , 'value' => $member['address1']
            )
            , array(
                'type' => 'text'
                , 'label' => 'Address 2'
                , 'name' => 'address2'
                , 'value' => $member['address2']
            )
            , array(
                'type' => 'text'
                , 'label' => 'Address 3'
                , 'name' => 'address3'
                , 'value' => $member['address3']
            )
            , array(
                'type' => 'text'
                , 'label' => 'Town/City'
                , 'name' => 'town_city'
                , 'value' => $member['town_city']
            )
            , array(
                'type' => 'text'
                , 'label' => 'Zip/Postal Code'
                , 'name' => 'zipcode'
                , 'value' => $member['zipcode']
            )
        )
    );
    return $form;
}

// Imports /////////////////////////////////////////////////////////////////////

/**
 * @return the form structure for a member import form.
 */
function member_import_form () {
    return array(
        'type' => 'form'
        , 'method' => 'post'
        , 'enctype' => 'multipart/form-data'
        , 'command' => 'member_import'
        , 'fields' => array(
            array(
                'type' => 'message'
                , 'value' => '<p>To import members, upload a csv.  The csv should have a header row with the following fields:</p>
                <p>Required:</p>
                <ul>
                <li>First Name</li>
                <li>Last Name</li>
                <li>Email</li>
                <li>Phone</li>
                <li>Username</li>
                </ul>
                <p>Optional:</p>
                <ul>
                <li>Middle Name</li>
                <li>address1</li>
                <li>address2</li>
                <li>address3</li>
                <li>town_city</li>
                <li>zipcode</li>
                </ul>
                <p>Rows without a First Name are skipped. Column names are not case-sensitive and spaces are ignored, so "First Name" and "firstname" both work.</p>'
            )
            , array(
                'type' => 'file'
                , 'label' => 'CSV File'
                , 'name' => 'member-file'
            )
            , array(
                'type' => 'submit'
                , 'value' => 'Import'
            )
        )
    );
}

/**
 * @return the form structure for member renotify form.
 */
function member_renotify_form () {
    $rows = crm_db_select("
        SELECT `user`.`cid`, `user`.`username`, `contact`.`firstName`, `contact`.`lastName`, `contact`.`email`
        FROM `user`
        INNER JOIN `contact` ON `contact`.`cid`=`user`.`cid`
        INNER JOIN `member` ON `member`.`cid`=`user`.`cid`
        ORDER BY `contact`.`firstName`, `contact`.`lastName`
    ");
    $fields = array();
    foreach ($rows as $user_row) {
        array_push($fields,array(
            'type' => 'checkbox'
            , 'label' => crm_escape("{$user_row['firstName']} {$user_row['lastName']} ({$user_row['username']}) [{$user_row['email']}]")
            , 'name' => 'cid[]'
            , 'value' => $user_row['cid']
        ));
    }
    array_push($fields, array(
        'type' => 'submit'
        , 'value' => 'Renotify'
    ));
    return array(
        'type' => 'form'
        , 'method' => 'post'
        , 'command' => 'member_renotify'
        , 'fields' => $fields
    );
}
