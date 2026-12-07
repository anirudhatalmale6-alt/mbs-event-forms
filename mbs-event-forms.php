<?php
/**
 * Plugin Name: MBS Event Forms
 * Description: Branded lead-capture landing pages for events. Guests fill in a short form after an event and get the photo gallery link on screen and by email. Every form has its own heading, logo, colours and wording; every submission is saved and exports to CSV.
 * Version:     1.2.0
 * Author:      Manhattan Beach Studios
 * Requires PHP: 7.2
 * Requires at least: 5.6
 * Text Domain: mbs-event-forms
 */

if (!defined('ABSPATH')) exit;

define('MBS_EF_VER', '1.2.0');
define('MBS_EF_DIR', plugin_dir_path(__FILE__));
define('MBS_EF_URL', plugin_dir_url(__FILE__));
define('MBS_EF_DB_VER', '2');   // 2 = answer2/answer3 columns

require_once MBS_EF_DIR . 'includes/forms.php';
require_once MBS_EF_DIR . 'includes/entries.php';
require_once MBS_EF_DIR . 'includes/frontend.php';
if (is_admin()) {
    require_once MBS_EF_DIR . 'includes/admin.php';
}

/* -------------------------------------------------------------------------
 *  Install / upgrade
 *
 *  The entries table is created on activation AND checked on every admin load,
 *  because a plugin uploaded over an older copy is not "activated" again — and a
 *  missing table would silently lose every submission.
 * ---------------------------------------------------------------------- */
register_activation_hook(__FILE__, 'mbs_ef_install');
// ⛔ On `init`, not only admin_init: after an update the very next hit may be a GUEST submitting,
//    and an insert into a column that does not exist yet would lose their entry.
add_action('init', function () {
    if (get_option('mbs_ef_db_ver') !== MBS_EF_DB_VER) mbs_ef_install();
});

function mbs_ef_install() {
    mbs_ef_create_table();
    update_option('mbs_ef_db_ver', MBS_EF_DB_VER);
    // The first form, so there is something to look at straight away.
    if (!get_option(MBS_EF_FORMS_OPTION)) {
        mbs_ef_save_forms(array('green-hills-harvest' => mbs_ef_seed_form()));
    }
}
