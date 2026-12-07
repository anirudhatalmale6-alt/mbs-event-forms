<?php
/**
 * What a guest sees: the landing page, the form, the submit handler and the email.
 */
if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------------------------
 *  Shortcode  [mbs_event_form form="green-hills-harvest"]
 * ---------------------------------------------------------------------- */
add_shortcode('mbs_event_form', 'mbs_ef_shortcode');

function mbs_ef_shortcode($atts) {
    $atts = shortcode_atts(array('form' => ''), $atts, 'mbs_event_form');
    $key  = sanitize_key($atts['form']);
    $f    = mbs_ef_get_form($key);
    if (!$f) {
        return current_user_can('manage_options')
            ? '<p style="padding:12px;border:1px dashed #c00">MBS Event Forms: no form called “' . esc_html($key) . '”. Check the shortcode, or create the form under Event Forms.</p>'
            : '';
    }
    // Back from a no-JavaScript, email-only submission: show the "check your inbox" screen.
    $sent = isset($_GET['mbs_ef_sent']) && sanitize_key(wp_unslash($_GET['mbs_ef_sent'])) === $key;
    return mbs_ef_render($key, $f, false, $sent);
}

/**
 * The form markup. Also used by the admin for its live preview ($preview = true: no script,
 * no submit, the thank-you panel shown underneath so both states can be styled).
 */
function mbs_ef_render($key, $f, $preview, $sent = false) {
    $id    = 'mbs-ef-' . preg_replace('/[^a-z0-9_-]/', '', $key);
    $style = mbs_ef_form_vars($f);
    ob_start();
    include MBS_EF_DIR . 'templates/form.php';
    $html = ob_get_clean();
    if ($preview) return $html;

    // Stylesheet + behaviour travel INSIDE one inline <script>, the same way the order forms
    // do on this site. Its SiteGround Optimizer / WP Rocket pair combine or strip enqueued and
    // inline stylesheets and have served a page with new markup but stale CSS before; neither
    // can reach into a JavaScript string. data-no-optimize keeps the script itself intact.
    $css = file_get_contents(MBS_EF_DIR . 'assets/form.css');
    $js  = file_get_contents(MBS_EF_DIR . 'assets/form.js');
    $cfg = array(
        'ajax' => admin_url('admin-ajax.php'),
        'id'   => $id,
        'form' => $key,
        'msg'  => array(
            'first' => 'Please enter your ' . strtolower($f['lbl_first']) . '.',
            'last'  => 'Please enter your ' . strtolower($f['lbl_last']) . '.',
            'email' => 'Please enter a valid email address.',
            'fail'  => 'Sorry, that did not go through. Please check your connection and try again.',
        ),
    );
    $html .= "\n<script data-no-optimize=\"1\" data-no-minify=\"1\" data-cfasync=\"false\">/* mbs-event-forms inline */\n"
           . "(function(){if(document.getElementById('mbs-ef-css'))return;var s=document.createElement('style');s.id='mbs-ef-css';"
           . "s.textContent=" . wp_json_encode($css) . ";(document.head||document.documentElement).appendChild(s);})();\n"
           . "(function(CFG){\n" . $js . "\n})(" . wp_json_encode($cfg) . ");\n</script>\n";
    return $html;
}

// Keep the optimizers on this host away from the inline block (belt and braces).
add_filter('rocket_delay_js_exclusions', function ($e) { $e[] = 'mbs-event-forms'; return $e; });
add_filter('rocket_excluded_inline_js_content', function ($e) { $e[] = 'mbs-event-forms'; return $e; });
add_filter('sgo_javascript_combine_excluded_inline_content', function ($e) { $e[] = 'mbs-event-forms'; return $e; });

/* -------------------------------------------------------------------------
 *  Full-screen landing page
 *
 *  The link goes out in an email from the client's client (Green Hills, not Manhattan Beach
 *  Studios), so by default the page is just their branded form — no MBS header, menu or
 *  footer. Theme stylesheets still load through wp_head(); the form's own CSS is scoped and
 *  wins.
 * ---------------------------------------------------------------------- */
add_filter('template_include', function ($template) {
    if (!is_singular()) return $template;
    $post = get_post();
    if (!$post || !has_shortcode($post->post_content, 'mbs_event_form')) return $template;
    if (!preg_match('/\[mbs_event_form[^\]]*form=["\']?([a-z0-9_-]+)/i', $post->post_content, $m)) return $template;
    $f = mbs_ef_get_form(sanitize_key($m[1]));
    if (!$f || empty($f['fullscreen'])) return $template;
    $GLOBALS['mbs_ef_landing_form'] = $f;
    return MBS_EF_DIR . 'templates/landing.php';
}, 99);

/* -------------------------------------------------------------------------
 *  Submit
 *
 *  ⛔ No WordPress nonce on purpose. This page is cached by the host, and a nonce baked into a
 *  cached page goes stale after a day — every guest after that would be told their form
 *  failed. Spam is kept out instead by: a hidden field people never see, a minimum time on
 *  the page (measured by the browser), and a cap on submissions per visitor.
 * ---------------------------------------------------------------------- */
add_action('wp_ajax_nopriv_mbs_ef_submit', 'mbs_ef_handle_submit');
add_action('wp_ajax_mbs_ef_submit', 'mbs_ef_handle_submit');
// The same handler for a browser with JavaScript off: it gets redirected to the gallery.
add_action('admin_post_nopriv_mbs_ef_submit', 'mbs_ef_handle_submit_nojs');
add_action('admin_post_mbs_ef_submit', 'mbs_ef_handle_submit_nojs');

function mbs_ef_handle_submit() {
    $r = mbs_ef_process(wp_unslash($_POST), true);
    if (is_wp_error($r)) {
        wp_send_json(array('ok' => false, 'error' => $r->get_error_message(), 'field' => $r->get_error_data()), 200);
    }
    // ⛔ In email-only mode the link is NOT in the reply — that would hand it to anyone who
    //    typed a made-up address and opened the browser's network panel.
    wp_send_json(array('ok' => true, 'mode' => $r['mode'], 'gallery' => $r['mode'] === 'email' ? '' : $r['gallery']));
}

function mbs_ef_handle_submit_nojs() {
    $r = mbs_ef_process(wp_unslash($_POST), false);
    $back = wp_get_referer() ? wp_get_referer() : home_url('/');
    if (!is_wp_error($r) && $r['mode'] === 'email') {
        wp_safe_redirect(add_query_arg('mbs_ef_sent', sanitize_key(wp_unslash($_POST['form'])), remove_query_arg('mbs_ef_sent', $back)));
        exit;
    }
    if (is_wp_error($r) || empty($r['gallery'])) {
        wp_safe_redirect($back);
        exit;
    }
    wp_redirect($r['gallery']);   // the client's gallery host, not this site: wp_safe_redirect would refuse it
    exit;
}

/**
 * Validate, save, email. Returns array('gallery' => url) or a WP_Error whose data names the
 * field to highlight.
 */
function mbs_ef_process($p, $js) {
    $key = isset($p['form']) ? sanitize_key($p['form']) : '';
    $f   = mbs_ef_get_form($key);
    if (!$f) return new WP_Error('noform', 'This form is no longer available.', '');

    // Spam guards. A bot is told it succeeded and nothing is saved or sent — telling it why
    // would just teach it.
    $bot = !empty($p['website']);
    if ($js && (int) (isset($p['t']) ? $p['t'] : 0) < 2500) $bot = true;
    if ($bot) return array('gallery' => '', 'mode' => $f['deliver']);

    if (!mbs_ef_rate_ok()) {
        return new WP_Error('rate', 'Too many submissions from this connection. Please wait a few minutes and try again.', '');
    }

    $first = mb_substr(trim(sanitize_text_field(isset($p['first']) ? $p['first'] : '')), 0, 100);
    $last  = mb_substr(trim(sanitize_text_field(isset($p['last']) ? $p['last'] : '')), 0, 100);
    $email = mb_substr(trim(sanitize_email(isset($p['email']) ? $p['email'] : '')), 0, 190);
    if ($first === '') return new WP_Error('first', 'Please enter your ' . strtolower($f['lbl_first']) . '.', 'first');
    if ($last === '')  return new WP_Error('last', 'Please enter your ' . strtolower($f['lbl_last']) . '.', 'last');
    if (!is_email($email)) return new WP_Error('email', 'Please enter a valid email address.', 'email');

    // The optional questions — only those switched on are read; anything else posted is ignored.
    $ans = array('comments' => '', 'answer2' => '', 'answer3' => '');
    foreach (mbs_ef_questions($f) as $q) {
        if (!$q[2]) continue;
        $max = $q[4] === 'para' ? 2000 : 300;
        $ans[$q[0]] = mb_substr(trim(sanitize_textarea_field(isset($p[$q[0]]) ? $p[$q[0]] : '')), 0, $max);
    }
    $comments = $ans['comments'];

    $auth = null; $snapshot = null;
    if (!empty($f['photo_on'])) {
        $ticked = !empty($p['photo']);
        $auth   = ($f['photo_mode'] === 'optout') ? ($ticked ? 0 : 1) : ($ticked ? 1 : 0);
        // What this guest actually saw and what their tick meant — kept with their row.
        $snapshot = trim($f['photo_title'] . "\n\n" . $f['photo_text'] . "\n\n"
                  . ($f['photo_mode'] === 'optout' ? '[Box to opt OUT] ' : '[Box to authorize] ') . $f['photo_label']);
    }

    $id = mbs_ef_insert_entry(array(
        'form_key' => $key, 'first_name' => $first, 'last_name' => $last, 'email' => $email,
        'comments' => $comments, 'answer2' => $ans['answer2'], 'answer3' => $ans['answer3'],
        'photo_auth' => $auth, 'photo_text' => $snapshot,
    ));
    if (!$id) return new WP_Error('save', 'Sorry, we could not save that. Please try again.', '');

    if (!empty($f['email_on']) && mbs_ef_send_guest_email($f, $first, $last, $email)) {
        mbs_ef_mark_emailed($id);
    }
    if (!empty($f['notify_to'])) {
        mbs_ef_send_notify($f, $first, $last, $email, $ans, $auth);
    }
    return array('gallery' => $f['gallery_url'], 'mode' => $f['deliver']);
}

/**
 * At most 30 submissions per connection per 10 minutes.
 * ⛔ Not lower: guests on the venue's wifi share ONE public address, and the hidden field + the
 *    time check already stop bots. This only has to stop a script hammering the form.
 */
function mbs_ef_rate_ok() {
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $k   = 'mbs_ef_rl_' . md5($ip . wp_salt('nonce'));
    $n   = (int) get_transient($k);
    if ($n >= 30) return false;
    set_transient($k, $n + 1, 10 * MINUTE_IN_SECONDS);
    return true;
}

/* -------------------------------------------------------------------------
 *  Email to the guest — the gallery link, branded like the page
 * ---------------------------------------------------------------------- */
function mbs_ef_email_vars($f, $first, $last) {
    return array(
        '{first_name}'   => $first,
        '{last_name}'    => $last,
        '{event}'        => $f['event_name'],
        '{gallery_link}' => $f['gallery_url'],
    );
}

function mbs_ef_send_guest_email($f, $first, $last, $email) {
    $vars    = mbs_ef_email_vars($f, $first, $last);
    $subject = wp_strip_all_tags(mbs_ef_fill($f['email_subject'], $vars));
    $html    = mbs_ef_email_html($f, $first, $last);
    $headers = array('Content-Type: text/html; charset=UTF-8');
    return (bool) wp_mail($email, $subject, $html, $headers);
}

function mbs_ef_email_html($f, $first, $last) {
    $vars = mbs_ef_email_vars($f, $first, $last);
    // Escape the text first, then turn the gallery placeholder into a real button.
    $body = esc_html(mbs_ef_fill($f['email_body'], array_merge($vars, array('{gallery_link}' => '%%GALLERY%%'))));
    $btn  = $f['gallery_url'] !== ''
        ? '<a href="' . esc_url($f['gallery_url']) . '" style="display:inline-block;padding:12px 22px;border-radius:8px;background:' . esc_attr($f['c_button']) . ';color:' . esc_attr($f['c_button_text']) . ';text-decoration:none;font-weight:bold">' . esc_html($f['gallery_button']) . '</a>'
          . '<br><span style="font-size:12px;color:#777">or copy this link: <a href="' . esc_url($f['gallery_url']) . '" style="color:' . esc_attr($f['c_link']) . '">' . esc_html($f['gallery_url']) . '</a></span>'
        : '';
    $body = str_replace('%%GALLERY%%', $btn, nl2br($body));
    $fonts = mbs_ef_fonts();
    $font  = isset($fonts[$f['font']]) ? $fonts[$f['font']][1] : $fonts['modern'][1];
    $logo  = $f['logo'] !== '' ? '<img src="' . esc_url($f['logo']) . '" alt="" style="max-width:' . min(260, (int) $f['logo_width']) . 'px;height:auto;margin:0 auto 16px;display:block">' : '';
    return '<!doctype html><html><body style="margin:0;padding:24px 12px;background:' . esc_attr($f['c_page']) . ';">'
         . '<div style="max-width:560px;margin:0 auto;background:' . esc_attr($f['c_card']) . ';border-radius:12px;padding:28px 26px;font-family:' . esc_attr($font) . ';color:' . esc_attr($f['c_text']) . ';font-size:16px;line-height:1.55">'
         . $logo . '<div>' . $body . '</div></div></body></html>';
}

/** A one-line heads-up to the studio for every new entry, if an address is set. */
function mbs_ef_send_notify($f, $first, $last, $email, $ans, $auth) {
    $lines = array(
        'Form: ' . $f['name'],
        'Name: ' . $first . ' ' . $last,
        'Email: ' . $email,
    );
    if (!empty($f['photo_on'])) $lines[] = 'Photo authorization: ' . mbs_ef_auth_label($auth);
    foreach (mbs_ef_questions($f) as $q) {
        if ($q[2] && $ans[$q[0]] !== '') $lines[] = $q[3] . ' ' . $ans[$q[0]];
    }
    wp_mail($f['notify_to'], 'New sign-up: ' . $f['name'], implode("\n", $lines));
}

/* -------------------------------------------------------------------------
 *  Keep event pages out of the site's menus and page lists
 *
 *  These pages are private-ish links sent to one client's guests. A theme that lists every
 *  page in its menu (or a menu with "automatically add new pages" ticked) would otherwise put
 *  "Green Hills — Harvest Festival" in the Manhattan Beach Studios navigation.
 * ---------------------------------------------------------------------- */
function mbs_ef_page_ids() {
    $ids = array();
    foreach (mbs_ef_get_forms() as $f) if (!empty($f['page_id'])) $ids[] = (int) $f['page_id'];
    return $ids;
}
add_filter('wp_list_pages_excludes', function ($ex) { return array_merge((array) $ex, mbs_ef_page_ids()); });
add_filter('get_pages', function ($pages) {
    if (is_admin() || !is_array($pages)) return $pages;
    $ids = mbs_ef_page_ids();
    if (!$ids) return $pages;
    return array_values(array_filter($pages, function ($p) use ($ids) { return !in_array((int) $p->ID, $ids, true); }));
});

/** Remove menu items WordPress auto-added for a page we just created. */
function mbs_ef_strip_auto_menu_items($page_id) {
    $items = get_posts(array(
        'post_type' => 'nav_menu_item', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
        'meta_query' => array(
            array('key' => '_menu_item_object_id', 'value' => (int) $page_id),
            array('key' => '_menu_item_object', 'value' => 'page'),
        ),
    ));
    foreach ($items as $iid) wp_delete_post($iid, true);
}
