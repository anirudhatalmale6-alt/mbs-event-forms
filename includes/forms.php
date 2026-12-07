<?php
/**
 * Form definitions: what a form is made of, where it is stored, and how its look is turned
 * into CSS.
 *
 * Forms live in one option (an array keyed by a short slug), the same way the order-form
 * plugin keeps its programs. There will be a handful of these a year, not thousands, and a
 * single option keeps duplicate/edit/delete trivially atomic.
 */
if (!defined('ABSPATH')) exit;

define('MBS_EF_FORMS_OPTION', 'mbs_ef_forms');

/** Fonts offered in the admin. System stacks only — no web-font download for guests on a phone. */
function mbs_ef_fonts() {
    return array(
        'modern'  => array('Modern sans-serif',  "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"),
        'classic' => array('Classic serif',      "Georgia, 'Times New Roman', Times, serif"),
        'elegant' => array('Elegant serif',      "'Palatino Linotype', Palatino, 'Book Antiqua', Georgia, serif"),
        'clean'   => array('Clean (Helvetica)',  "'Helvetica Neue', Helvetica, Arial, sans-serif"),
        'friendly'=> array('Friendly rounded',   "'Trebuchet MS', 'Lucida Grande', 'Segoe UI', Arial, sans-serif"),
    );
}

/** Every setting a form has, with its default. Anything missing from a saved form falls back here. */
function mbs_ef_defaults() {
    return array(
        'name'            => 'New event form',
        'event_name'      => 'our event',
        'page_id'         => 0,
        'fullscreen'      => 1,

        'heading'         => 'Thank you for joining us!',
        'subheading'      => 'Fill in your details to see the event photos.',
        'intro'           => '',

        'logo'            => '',
        'logo_width'      => 220,

        'font'            => 'modern',
        'c_page'          => '#eef2f7',
        'c_card'          => '#ffffff',
        'c_heading'       => '#16365c',
        'c_sub'           => '#4a6a8a',
        'c_text'          => '#26323d',
        'c_accent'        => '#1f5f9e',
        'c_button'        => '#1f5f9e',
        'c_button_text'   => '#ffffff',
        'c_link'          => '#1f5f9e',

        'lbl_first'       => 'First name',
        'lbl_last'        => 'Last name',
        'lbl_email'       => 'Email address',

        'comments_on'     => 1,
        'comments_q'      => 'Anything you would like to tell us?',
        // Two more optional questions, off until switched on. type: line (one line) | para (paragraph box)
        'q2_on'           => 0,
        'q2_q'            => 'How did you hear about us?',
        'q2_type'         => 'line',
        'q3_on'           => 0,
        'q3_q'            => 'Would you like to hear about future events?',
        'q3_type'         => 'line',

        'photo_on'        => 1,
        'photo_title'     => 'Photo authorization',
        'photo_text'      => '',
        'photo_label'     => 'I authorize the use of photographs featuring me and/or my minor children for the promotional purposes described above.',
        'photo_mode'      => 'optin',            // optin: ticking = authorize · optout: ticking = do NOT authorize

        'button'          => 'See the photos',
        'gallery_url'     => '',
        'gallery_button'  => 'View the photo gallery',
        'thanks_heading'  => 'Thank you!',
        'thanks_text'     => 'Your photos are ready. We have also emailed you the link so you can come back to it any time.',
        // How the gallery link reaches the guest:
        //   both   = button on the thank-you screen AND the email
        //   email  = ONLY by email — a made-up address gets nothing, so every entry is a real inbox
        //   screen = only the on-screen button, no email
        'deliver'         => 'both',
        'thanks_text_email' => "Check your inbox — we've sent the photo gallery link to {email}.\n\nIf it isn't there in a few minutes, please look in your spam or promotions folder.",

        'email_on'        => 1,
        'email_subject'   => 'Your photos from {event}',
        'email_body'      => "Hi {first_name},\n\nThank you for joining us at {event}. Here is the link to the photo gallery:\n\n{gallery_link}\n\nEnjoy the photos!",
        'notify_to'       => '',
    );
}

/** The first form, set up from the client's own wording for Green Hills Memorial Park. */
function mbs_ef_seed_form() {
    return array_merge(mbs_ef_defaults(), array(
        'name'           => 'Green Hills — Harvest Festival',
        'event_name'     => 'the Harvest Festival',
        'heading'        => 'Thank you for joining us at our Harvest Festival!',
        'subheading'     => 'Enter your details below to see the event photos.',
        'logo'           => 'https://greenhillsla.com/wp-content/uploads/2021/07/Green-Hills_blue.jpg',
        'logo_width'     => 240,
        'font'           => 'classic',
        'c_page'         => '#e9eff5',
        'c_card'         => '#ffffff',
        'c_heading'      => '#1b4a7a',
        'c_sub'          => '#4f6f8f',
        'c_text'         => '#2b3440',
        'c_accent'       => '#1b4a7a',
        'c_button'       => '#1b4a7a',
        'c_button_text'  => '#ffffff',
        'c_link'         => '#1b4a7a',
        'comments_on'    => 1,
        'comments_q'     => 'Is there anything you would like to share with us about the festival?',
        'photo_on'       => 1,
        'photo_title'    => 'Photo authorization',
        'photo_text'     => "We are pleased to share additional photographs captured throughout this special community event. These photographs may include images of guests, families, and children enjoying the festivities. Green Hills Memorial Park may select photographs for future promotional materials, including our website, social media, advertising, and community publications. By continuing, you acknowledge that event photographs may be used for these purposes. Any authorization you voluntarily provide applies only to yourself and minor children for whom you are the parent or legal guardian.",
        'photo_label'    => 'I authorize Green Hills Memorial Park to use photographs featuring me and/or my minor children for the promotional purposes described above, without compensation.',
        'photo_mode'     => 'optin',
        'gallery_url'    => 'https://marknicholas.smugmug.com/Client-Shoots/Unlisted-Client-Galleries/Let-It-Snow-2026/n-cg4xkR',
        'email_subject'  => 'Your photos from {event}',
        'email_body'     => "Hi {first_name},\n\nThank you for joining us at {event}! Here is the link to the event photo gallery:\n\n{gallery_link}\n\nWe hope you enjoy the photos.",
    ));
}

/* -------------------------------------------------------------------------
 *  Storage
 * ---------------------------------------------------------------------- */
function mbs_ef_get_forms() {
    $raw = get_option(MBS_EF_FORMS_OPTION, array());
    if (!is_array($raw)) return array();
    $out = array();
    foreach ($raw as $k => $f) {
        if (!is_array($f)) continue;
        // Forms saved before "deliver" existed: an email switched off meant on-screen only.
        if (!isset($f['deliver'])) $f['deliver'] = (isset($f['email_on']) && !$f['email_on']) ? 'screen' : 'both';
        $out[$k] = array_merge(mbs_ef_defaults(), $f);
    }
    return $out;
}
function mbs_ef_get_form($key) {
    $all = mbs_ef_get_forms();
    return isset($all[$key]) ? $all[$key] : null;
}
function mbs_ef_save_forms($forms) {
    update_option(MBS_EF_FORMS_OPTION, $forms, false);
}

/** A slug for a new form, unique among the existing ones. */
function mbs_ef_unique_key($base, $taken) {
    $base = sanitize_title($base);
    $base = substr($base !== '' ? $base : 'event', 0, 40);
    $key = $base; $n = 2;
    while (in_array($key, $taken, true)) { $key = $base . '-' . $n; $n++; }
    return $key;
}

/* -------------------------------------------------------------------------
 *  Cleaning what the admin sends
 * ---------------------------------------------------------------------- */
function mbs_ef_clean_hex($v, $fallback) {
    $v = trim((string) $v);
    if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v)) return strtolower($v);
    return $fallback;
}

function mbs_ef_sanitize_form($in, $old = array()) {
    $d = mbs_ef_defaults();
    $f = array_merge($d, is_array($old) ? $old : array());
    $t = function ($k) use ($in, $f) { return isset($in[$k]) ? sanitize_text_field(wp_unslash($in[$k])) : $f[$k]; };
    $ta = function ($k) use ($in, $f) { return isset($in[$k]) ? sanitize_textarea_field(wp_unslash($in[$k])) : $f[$k]; };

    $f['name']           = $t('name') !== '' ? $t('name') : $d['name'];
    $f['heading']        = $t('heading');
    $f['subheading']     = $t('subheading');
    $f['intro']          = $ta('intro');
    $f['logo']           = isset($in['logo']) ? esc_url_raw(wp_unslash($in['logo'])) : $f['logo'];
    $f['logo_width']     = max(60, min(600, (int) (isset($in['logo_width']) ? $in['logo_width'] : $f['logo_width'])));
    $font                = $t('font');
    $f['font']           = isset(mbs_ef_fonts()[$font]) ? $font : 'modern';
    foreach (array('c_page','c_card','c_heading','c_sub','c_text','c_accent','c_button','c_button_text','c_link') as $c) {
        $f[$c] = mbs_ef_clean_hex(isset($in[$c]) ? wp_unslash($in[$c]) : $f[$c], $d[$c]);
    }
    foreach (array('q2_type','q3_type') as $k) {
        $f[$k] = (isset($in[$k]) && $in[$k] === 'para') ? 'para' : (isset($in[$k]) ? 'line' : $f[$k]);
    }
    foreach (array('event_name','lbl_first','lbl_last','lbl_email','comments_q','q2_q','q3_q','photo_title','photo_label','button','gallery_button','thanks_heading','email_subject') as $k) {
        $f[$k] = $t($k);
    }
    // Labels that must never be blank, or a required box has no name on it.
    foreach (array('lbl_first','lbl_last','lbl_email','button','gallery_button') as $k) {
        if ($f[$k] === '') $f[$k] = $d[$k];
    }
    $f['photo_text']     = $ta('photo_text');
    $f['thanks_text']    = $ta('thanks_text');
    $f['thanks_text_email'] = $ta('thanks_text_email');
    $dv                  = isset($in['deliver']) ? sanitize_key($in['deliver']) : $f['deliver'];
    $f['deliver']        = in_array($dv, array('both', 'email', 'screen'), true) ? $dv : 'both';
    $f['email_body']     = $ta('email_body');
    $f['gallery_url']    = isset($in['gallery_url']) ? esc_url_raw(wp_unslash($in['gallery_url'])) : $f['gallery_url'];
    $f['photo_mode']     = (isset($in['photo_mode']) && $in['photo_mode'] === 'optout') ? 'optout' : 'optin';
    $notify              = isset($in['notify_to']) ? sanitize_email(wp_unslash($in['notify_to'])) : $f['notify_to'];
    $f['notify_to']      = is_email($notify) ? $notify : '';
    // Tick-boxes: an unticked box is simply absent from the POST.
    foreach (array('fullscreen','comments_on','q2_on','q3_on','photo_on') as $k) {
        $f[$k] = empty($in[$k]) ? 0 : 1;
    }
    // Whether an email goes out follows from how the link is delivered.
    $f['email_on'] = $f['deliver'] === 'screen' ? 0 : 1;
    return $f;
}

/* -------------------------------------------------------------------------
 *  Look → CSS custom properties, scoped to one form
 * ---------------------------------------------------------------------- */
function mbs_ef_form_vars($f) {
    $fonts = mbs_ef_fonts();
    $font  = isset($fonts[$f['font']]) ? $fonts[$f['font']][1] : $fonts['modern'][1];
    $map = array(
        '--ef-page'   => $f['c_page'],  '--ef-card'   => $f['c_card'],
        '--ef-head'   => $f['c_heading'], '--ef-sub'  => $f['c_sub'],
        '--ef-text'   => $f['c_text'],  '--ef-accent' => $f['c_accent'],
        '--ef-btn'    => $f['c_button'], '--ef-btn-text' => $f['c_button_text'],
        '--ef-link'   => $f['c_link'],
    );
    $css = '';
    foreach ($map as $k => $v) $css .= $k . ':' . mbs_ef_clean_hex($v, '#000000') . ';';
    $css .= '--ef-font:' . $font . ';';
    $css .= '--ef-logo-w:' . (int) $f['logo_width'] . 'px;';
    return $css;
}

/** Fill {placeholders} in the email text. */
function mbs_ef_fill($text, $vars) {
    return strtr((string) $text, $vars);
}

/**
 * The optional questions of a form, in order: [field name, column, on?, question text, type].
 * Question 1 is the original "comments" box (always a paragraph).
 */
function mbs_ef_questions($f) {
    return array(
        array('comments', 'comments', !empty($f['comments_on']), $f['comments_q'], 'para'),
        array('answer2',  'answer2',  !empty($f['q2_on']),       $f['q2_q'],       $f['q2_type']),
        array('answer3',  'answer3',  !empty($f['q3_on']),       $f['q3_q'],       $f['q3_type']),
    );
}
