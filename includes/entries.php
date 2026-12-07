<?php
/**
 * Submissions: one row per guest who filled in a form.
 *
 * A real table rather than posts or an option: a busy event can bring in a few hundred
 * entries in an evening, and counts, paging and the CSV export are single queries here.
 */
if (!defined('ABSPATH')) exit;

function mbs_ef_table() {
    global $wpdb;
    return $wpdb->prefix . 'mbs_ef_entries';
}

function mbs_ef_create_table() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = mbs_ef_table();
    $charset = $wpdb->get_charset_collate();
    // photo_auth: 1 = authorized, 0 = did not authorize, NULL = the form had no photo section.
    // photo_text keeps the EXACT wording this guest saw, so editing the text for a later event
    // never changes what an earlier guest agreed to.
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        form_key varchar(64) NOT NULL DEFAULT '',
        created_gmt datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        first_name varchar(100) NOT NULL DEFAULT '',
        last_name varchar(100) NOT NULL DEFAULT '',
        email varchar(190) NOT NULL DEFAULT '',
        comments text NULL,
        answer2 text NULL,
        answer3 text NULL,
        photo_auth tinyint(1) NULL,
        photo_text text NULL,
        email_sent tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY form_key (form_key)
    ) $charset;");
    // dbDelta is fussy about adding columns to an existing table. Make sure, and add any that are
    // still missing by hand — an upgrade must never leave the insert pointing at a missing column.
    $have = $wpdb->get_col("SHOW COLUMNS FROM $t", 0);
    if (is_array($have) && $have) {
        foreach (array('answer2', 'answer3') as $col) {
            if (!in_array($col, $have, true)) $wpdb->query("ALTER TABLE $t ADD COLUMN $col text NULL");
        }
    }
}

function mbs_ef_insert_entry($row) {
    global $wpdb;
    $ok = $wpdb->insert(mbs_ef_table(), array(
        'form_key'    => $row['form_key'],
        'created_gmt' => current_time('mysql', true),
        'first_name'  => $row['first_name'],
        'last_name'   => $row['last_name'],
        'email'       => $row['email'],
        'comments'    => $row['comments'],
        'answer2'     => isset($row['answer2']) ? $row['answer2'] : '',
        'answer3'     => isset($row['answer3']) ? $row['answer3'] : '',
        'photo_auth'  => $row['photo_auth'],
        'photo_text'  => $row['photo_text'],
        'email_sent'  => 0,
    ), array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d'));   // a NULL photo_auth is written as NULL by wpdb
    if (!$ok && empty($row['_retry'])) {
        // Belt and braces: if the table is missing or out of date, fix it and try once more
        // rather than lose a guest's entry.
        mbs_ef_create_table();
        update_option('mbs_ef_db_ver', MBS_EF_DB_VER);
        $row['_retry'] = 1;
        return mbs_ef_insert_entry($row);
    }
    return $ok ? (int) $wpdb->insert_id : 0;
}

function mbs_ef_mark_emailed($id) {
    global $wpdb;
    $wpdb->update(mbs_ef_table(), array('email_sent' => 1), array('id' => (int) $id), array('%d'), array('%d'));
}

function mbs_ef_count_entries($key) {
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . mbs_ef_table() . ' WHERE form_key = %s', $key));
}

/** Entries counts for every form in one query (list screen). */
function mbs_ef_counts() {
    global $wpdb;
    $rows = $wpdb->get_results('SELECT form_key, COUNT(*) AS n FROM ' . mbs_ef_table() . ' GROUP BY form_key', ARRAY_A);
    $out = array();
    foreach ((array) $rows as $r) $out[$r['form_key']] = (int) $r['n'];
    return $out;
}

function mbs_ef_get_entries($key, $limit = 0, $offset = 0) {
    global $wpdb;
    $sql = $wpdb->prepare('SELECT * FROM ' . mbs_ef_table() . ' WHERE form_key = %s ORDER BY id DESC', $key);
    if ($limit > 0) $sql .= $wpdb->prepare(' LIMIT %d OFFSET %d', $limit, $offset);
    return $wpdb->get_results($sql, ARRAY_A);
}

function mbs_ef_delete_entry($id) {
    global $wpdb;
    return (bool) $wpdb->delete(mbs_ef_table(), array('id' => (int) $id), array('%d'));
}

/** Stored time (GMT) → the site's own timezone, as a person reads it. */
function mbs_ef_local_time($gmt) {
    return get_date_from_gmt($gmt, 'Y-m-d g:i a');
}

/** "Yes" / "No" / blank for the photo column. */
function mbs_ef_auth_label($v) {
    if ($v === null || $v === '') return '';
    return ((int) $v === 1) ? 'Yes' : 'No';
}

/**
 * A spreadsheet cell that starts with = + - @ is run as a FORMULA when the CSV is opened in
 * Excel or Google Sheets. Guests type these fields, so neutralise them.
 */
function mbs_ef_csv_safe($v) {
    $v = (string) $v;
    if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) $v = "'" . $v;
    return $v;
}
