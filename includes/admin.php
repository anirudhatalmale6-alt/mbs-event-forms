<?php
/**
 * WordPress admin: Event Forms menu — list, edit (with a live preview), entries, CSV export.
 */
if (!defined('ABSPATH')) exit;

define('MBS_EF_CAP', 'manage_options');

function mbs_ef_admin_url($args = array()) {
    return add_query_arg(array_merge(array('page' => 'mbs-event-forms'), $args), admin_url('admin.php'));
}

add_action('admin_menu', function () {
    add_menu_page('Event Forms', 'Event Forms', MBS_EF_CAP, 'mbs-event-forms', 'mbs_ef_admin_router', 'dashicons-camera', 26);
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_mbs-event-forms') return;
    if (isset($_GET['action']) && $_GET['action'] === 'edit') {
        wp_enqueue_media();
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
    }
});

function mbs_ef_admin_router() {
    if (!current_user_can(MBS_EF_CAP)) wp_die('You do not have permission to manage event forms.');
    $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : 'list';
    if ($action === 'edit')    { mbs_ef_screen_edit(); return; }
    if ($action === 'entries') { mbs_ef_screen_entries(); return; }
    mbs_ef_screen_list();
}

/** The page carrying a form's shortcode: the remembered one if it still exists, else any page using it. */
function mbs_ef_page_id($key, $f) {
    $pid = (int) $f['page_id'];
    if ($pid && get_post_status($pid) && get_post_status($pid) !== 'trash') return $pid;
    $q = get_posts(array('post_type' => 'page', 'post_status' => array('publish', 'draft', 'private'), 'posts_per_page' => 20, 's' => 'mbs_event_form', 'fields' => 'ids'));
    foreach ($q as $id) {
        if (preg_match('/\[mbs_event_form[^\]]*form=["\']?' . preg_quote($key, '/') . '["\'\s\]]/', (string) get_post_field('post_content', $id))) return (int) $id;
    }
    return 0;
}

/* =========================================================================
 *  List
 * ====================================================================== */
function mbs_ef_screen_list() {
    $forms  = mbs_ef_get_forms();
    $counts = mbs_ef_counts();
    ?>
    <div class="wrap">
      <h1 class="wp-heading-inline">Event Forms</h1>
      <a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'edit'))); ?>" class="page-title-action">Add New Event Form</a>
      <hr class="wp-header-end">
      <?php if (!empty($_GET['deleted'])) : ?><div class="notice notice-success is-dismissible"><p>Form removed. Its page and its saved entries were left in place — delete the page from Pages if you no longer need it.</p></div><?php endif; ?>
      <p class="description" style="max-width:820px">Each form is one branded landing page you send to guests after an event. They fill it in, then see the photo gallery and get the link by email. The quickest way to start the next event is <strong>Duplicate</strong>, then change the wording, logo, colours and gallery link.</p>
      <table class="wp-list-table widefat fixed striped" style="margin-top:12px">
        <thead><tr><th style="width:30%">Event form</th><th style="width:28%">Page</th><th style="width:12%">Entries</th><th style="width:30%">Actions</th></tr></thead>
        <tbody>
        <?php if (!$forms) : ?>
          <tr><td colspan="4">No event forms yet. <a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'edit'))); ?>">Create the first one</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($forms as $key => $f) :
            $pid = mbs_ef_page_id($key, $f);
            $n = isset($counts[$key]) ? $counts[$key] : 0; ?>
          <tr>
            <td><strong><a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'edit', 'form' => $key))); ?>"><?php echo esc_html($f['name']); ?></a></strong>
              <div style="color:#777;font-size:12px"><code>[mbs_event_form form="<?php echo esc_html($key); ?>"]</code></div></td>
            <td><?php if ($pid) : ?><a href="<?php echo esc_url(get_permalink($pid)); ?>" target="_blank"><?php echo esc_html(get_permalink($pid)); ?></a><?php else : ?><span style="color:#a00">No page yet</span> — open the form and tick “Create the page”.<?php endif; ?></td>
            <td><a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'entries', 'form' => $key))); ?>"><strong><?php echo (int) $n; ?></strong> <?php echo $n === 1 ? 'entry' : 'entries'; ?></a></td>
            <td>
              <a class="button button-small" href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'edit', 'form' => $key))); ?>">Edit</a>
              <a class="button button-small" href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'entries', 'form' => $key))); ?>">Entries &amp; CSV</a>
              <a class="button button-small" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mbs_ef_duplicate&form=' . $key), 'mbs_ef_dup_' . $key)); ?>">Duplicate</a>
              <a class="button button-small" style="color:#a00" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mbs_ef_delete&form=' . $key), 'mbs_ef_del_' . $key)); ?>" onclick="return confirm('Remove this form? Its page and its saved entries are kept.');">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}

/* =========================================================================
 *  Edit (with live preview)
 * ====================================================================== */
function mbs_ef_screen_edit() {
    $key   = isset($_GET['form']) ? sanitize_key($_GET['form']) : '';
    $f     = $key !== '' ? mbs_ef_get_form($key) : null;
    $isnew = !$f;
    if ($isnew) { $f = mbs_ef_defaults(); $key = ''; }
    $pid   = $isnew ? 0 : mbs_ef_page_id($key, $f);
    $fonts = mbs_ef_fonts();

    $txt = function ($name, $label, $help = '', $pv = '') use ($f) {
        echo '<tr><th><label for="ef_' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td>'
           . '<input type="text" class="large-text" id="ef_' . esc_attr($name) . '" name="ef[' . esc_attr($name) . ']" value="' . esc_attr($f[$name]) . '"' . ($pv ? ' data-pv="' . esc_attr($pv) . '"' : '') . '>'
           . ($help ? '<p class="description">' . $help . '</p>' : '') . '</td></tr>';
    };
    $area = function ($name, $label, $help = '', $pv = '', $rows = 4) use ($f) {
        echo '<tr><th><label for="ef_' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td>'
           . '<textarea class="large-text" rows="' . (int) $rows . '" id="ef_' . esc_attr($name) . '" name="ef[' . esc_attr($name) . ']"' . ($pv ? ' data-pv="' . esc_attr($pv) . '"' : '') . '>' . esc_textarea($f[$name]) . '</textarea>'
           . ($help ? '<p class="description">' . $help . '</p>' : '') . '</td></tr>';
    };
    $tick = function ($name, $label, $help = '') use ($f) {
        echo '<label style="display:block;margin:2px 0 6px"><input type="checkbox" id="ef_' . esc_attr($name) . '" name="ef[' . esc_attr($name) . ']" value="1"' . checked(!empty($f[$name]), true, false) . '> ' . esc_html($label) . '</label>'
           . ($help ? '<p class="description" style="margin:-2px 0 8px 24px">' . $help . '</p>' : '');
    };
    $colors = array(
        'c_page' => 'Page background', 'c_card' => 'Form card', 'c_heading' => 'Headings', 'c_sub' => 'Subheading',
        'c_text' => 'Body text', 'c_accent' => 'Highlight (boxes, tick)', 'c_button' => 'Button', 'c_button_text' => 'Button text', 'c_link' => 'Links',
    );
    ?>
    <style>
      .mbs-ef-admin{display:grid;grid-template-columns:minmax(0,1fr) 440px;gap:22px;align-items:start;margin-top:14px}
      @media (max-width:1300px){.mbs-ef-admin{grid-template-columns:1fr}}
      .mbs-ef-admin .postbox{padding:4px 16px 10px;margin-bottom:16px}
      .mbs-ef-admin .postbox h2{font-size:15px;padding:10px 0 4px;margin:0;border-bottom:1px solid #eee}
      .mbs-ef-admin .form-table th{width:190px;padding:12px 10px 12px 0}
      .mbs-ef-admin .form-table td{padding:10px 0}
      .mbs-ef-colors{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px 16px;padding:8px 0}
      .mbs-ef-colors label{display:block;font-weight:600;font-size:12px;margin-bottom:4px}
      .mbs-ef-pv{position:sticky;top:42px}
      .mbs-ef-pv-head{display:flex;justify-content:space-between;align-items:center;margin:0 0 6px;font-weight:600}
      .mbs-ef-pv-frame{border:1px solid #ccd0d4;border-radius:8px;overflow:auto;max-height:calc(100vh - 110px);background:#fff}
      .mbs-ef-pv-frame .mbs-ef{padding:18px 10px 24px}
      .mbs-ef-pv-frame .mbs-ef .mbs-ef-card{padding:22px 18px}
      .mbs-ef-pv-frame .mbs-ef .mbs-ef-row2{grid-template-columns:1fr 1fr}
      .mbs-ef-logo-row{display:flex;gap:8px;align-items:center}
      .mbs-ef-logo-row input{flex:1}
      .mbs-ef-ph code{background:#f0f0f1;padding:1px 5px;border-radius:3px}
    </style>
    <style><?php echo file_get_contents(MBS_EF_DIR . 'assets/form.css'); // our own file ?></style>

    <div class="wrap">
      <h1><?php echo $isnew ? 'Add New Event Form' : 'Edit Event Form'; ?></h1>
      <p><a href="<?php echo esc_url(mbs_ef_admin_url()); ?>">&larr; All event forms</a>
        <?php if (!$isnew) : ?> · <a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'entries', 'form' => $key))); ?>">Entries &amp; CSV (<?php echo (int) mbs_ef_count_entries($key); ?>)</a><?php endif; ?></p>
      <?php if (!empty($_GET['saved'])) : ?><div class="notice notice-success is-dismissible"><p>Saved.<?php if ($pid) : ?> <a href="<?php echo esc_url(get_permalink($pid)); ?>" target="_blank">View the page &rarr;</a> (if you don't see your change, clear the site cache)<?php endif; ?></p></div><?php endif; ?>

      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate>
        <input type="hidden" name="action" value="mbs_ef_save">
        <input type="hidden" name="orig_key" value="<?php echo esc_attr($key); ?>">
        <?php wp_nonce_field('mbs_ef_save'); ?>

        <div class="mbs-ef-admin">
          <div>
            <div class="postbox"><h2>The page</h2>
              <table class="form-table">
                <?php $txt('name', 'Form name (admin only)', 'For your own list, e.g. “Green Hills — Harvest Festival”. Guests never see it.'); ?>
                <?php $txt('event_name', 'Event name', 'Used in the email wherever you write <code>{event}</code>, e.g. “the Harvest Festival”.'); ?>
                <tr><th>Page</th><td>
                  <?php if ($pid) : ?>
                    <a href="<?php echo esc_url(get_permalink($pid)); ?>" target="_blank"><strong><?php echo esc_html(get_permalink($pid)); ?></strong></a> — this is the link you send to guests.
                  <?php else : ?>
                    <label><input type="checkbox" name="create_page" value="1" checked> Create the page for this form when I save</label>
                    <p class="description">Makes a WordPress page with this form on it and shows you its link. Or paste <code>[mbs_event_form form="…"]</code> into any page yourself.</p>
                  <?php endif; ?>
                  <?php if (!$isnew) : ?><p class="description">Shortcode: <code>[mbs_event_form form="<?php echo esc_html($key); ?>"]</code></p><?php endif; ?>
                </td></tr>
                <tr><th>Layout</th><td><?php $tick('fullscreen', 'Full-screen landing page — hide the website header, menu and footer', 'Recommended when the page is for a client\'s guests: they see only that client\'s branded form.'); ?></td></tr>
              </table>
            </div>

            <div class="postbox"><h2>Branding</h2>
              <table class="form-table">
                <tr><th><label for="ef_logo">Logo</label></th><td>
                  <div class="mbs-ef-logo-row"><input type="url" id="ef_logo" name="ef[logo]" value="<?php echo esc_attr($f['logo']); ?>" placeholder="https://… or choose from the Media Library" data-pv="logo">
                    <button type="button" class="button" id="ef_logo_pick">Media Library</button>
                    <button type="button" class="button" id="ef_logo_clear">Remove</button></div>
                  <p class="description">Uploading the logo to your Media Library is safer than linking to another website, which can move or delete it.</p>
                </td></tr>
                <tr><th><label for="ef_logo_width">Logo width</label></th><td>
                  <input type="range" id="ef_logo_width" name="ef[logo_width]" min="60" max="600" step="10" value="<?php echo (int) $f['logo_width']; ?>" data-pv="logo_width" style="width:260px;vertical-align:middle"> <span id="ef_logo_width_v"><?php echo (int) $f['logo_width']; ?></span>px
                </td></tr>
                <tr><th><label for="ef_font">Font</label></th><td><select id="ef_font" name="ef[font]" data-pv="font">
                  <?php foreach ($fonts as $fk => $fv) : ?><option value="<?php echo esc_attr($fk); ?>" data-stack="<?php echo esc_attr($fv[1]); ?>"<?php selected($f['font'], $fk); ?>><?php echo esc_html($fv[0]); ?></option><?php endforeach; ?>
                </select></td></tr>
              </table>
              <div class="mbs-ef-colors">
                <?php foreach ($colors as $ck => $cl) : ?>
                  <div><label for="ef_<?php echo esc_attr($ck); ?>"><?php echo esc_html($cl); ?></label>
                    <input type="text" class="mbs-ef-color" id="ef_<?php echo esc_attr($ck); ?>" name="ef[<?php echo esc_attr($ck); ?>]" value="<?php echo esc_attr($f[$ck]); ?>" data-default-color="<?php echo esc_attr(mbs_ef_defaults()[$ck]); ?>" data-var="<?php echo esc_attr(array('c_page' => '--ef-page', 'c_card' => '--ef-card', 'c_heading' => '--ef-head', 'c_sub' => '--ef-sub', 'c_text' => '--ef-text', 'c_accent' => '--ef-accent', 'c_button' => '--ef-btn', 'c_button_text' => '--ef-btn-text', 'c_link' => '--ef-link')[$ck]); ?>"></div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="postbox"><h2>Wording</h2>
              <table class="form-table">
                <?php $txt('heading', 'Heading', '', 'heading'); ?>
                <?php $txt('subheading', 'Subheading', '', 'subheading'); ?>
                <?php $area('intro', 'Intro paragraph (optional)', 'Shown under the subheading. Leave empty for none. A blank line starts a new paragraph.', 'intro', 3); ?>
                <?php $txt('lbl_first', 'First name label', '', 'lbl_first'); ?>
                <?php $txt('lbl_last', 'Last name label', '', 'lbl_last'); ?>
                <?php $txt('lbl_email', 'Email label', 'First name, last name and email are always required.', 'lbl_email'); ?>
                <tr><th>Comments</th><td><?php $tick('comments_on', 'Ask for comments (optional for the guest)'); ?></td></tr>
                <?php $txt('comments_q', 'Comments question', 'The question above the comments box — change it for each event.', 'comments_q'); ?>
                <?php foreach (array(2, 3) as $qn) : ?>
                  <tr><th>Optional question <?php echo $qn; ?></th><td>
                    <?php $tick('q' . $qn . '_on', 'Ask optional question ' . $qn); ?>
                    <input type="text" class="large-text" id="ef_q<?php echo $qn; ?>_q" name="ef[q<?php echo $qn; ?>_q]" value="<?php echo esc_attr($f['q' . $qn . '_q']); ?>" data-pv="q<?php echo $qn; ?>_q" style="margin:2px 0 6px">
                    <label style="margin-right:14px"><input type="radio" name="ef[q<?php echo $qn; ?>_type]" value="line"<?php checked($f['q' . $qn . '_type'], 'line'); ?>> One-line answer</label>
                    <label><input type="radio" name="ef[q<?php echo $qn; ?>_type]" value="para"<?php checked($f['q' . $qn . '_type'], 'para'); ?>> Paragraph box</label>
                  </td></tr>
                <?php endforeach; ?>
                <?php $txt('button', 'Button label', '', 'button'); ?>
              </table>
            </div>

            <div class="postbox"><h2>Photo authorization</h2>
              <table class="form-table">
                <tr><th>Section</th><td><?php $tick('photo_on', 'Show the photo authorization section'); ?></td></tr>
                <?php $txt('photo_title', 'Section title', '', 'photo_title'); ?>
                <?php $area('photo_text', 'Explanation', 'The full wording guests read. A blank line starts a new paragraph. Each entry saves the exact wording that guest saw.', 'photo_text', 7); ?>
                <?php $area('photo_label', 'Checkbox wording', 'The sentence next to the tick-box.', 'photo_label', 2); ?>
                <tr><th>The tick-box means</th><td>
                  <label style="display:block;margin-bottom:4px"><input type="radio" name="ef[photo_mode]" value="optin"<?php checked($f['photo_mode'], 'optin'); ?>> <strong>Ticked = authorizes</strong> (recommended — leaving it unticked is the opt-out)</label>
                  <label style="display:block"><input type="radio" name="ef[photo_mode]" value="optout"<?php checked($f['photo_mode'], 'optout'); ?>> <strong>Ticked = does NOT authorize</strong> (an opt-out box — write the wording to match, e.g. “I do not authorize…”)</label>
                  <p class="description">Either way the CSV shows a plain Yes / No for whether that guest authorized.</p>
                </td></tr>
              </table>
            </div>

            <div class="postbox"><h2>After they submit</h2>
              <table class="form-table">
                <tr><th><label for="ef_gallery_url">Gallery link</label></th><td><input type="url" class="large-text" id="ef_gallery_url" name="ef[gallery_url]" value="<?php echo esc_attr($f['gallery_url']); ?>" placeholder="https://…smugmug.com/…">
                  <p class="description">Only shown after the form is filled in — it is not visible in the page source.</p></td></tr>
                <tr><th>Give guests the link</th><td>
                  <?php foreach (array(
                      'both'   => array('On screen and by email', 'A gallery button on the thank-you screen, and the link in an email. Quickest for guests.'),
                      'email'  => array('By email only', 'The thank-you screen says “check your inbox”. A made-up email address gets nothing, so every entry is a real, working address.'),
                      'screen' => array('On screen only', 'The gallery button on the thank-you screen. No email is sent.'),
                  ) as $dk => $dv) : ?>
                    <label style="display:block;margin:0 0 7px"><input type="radio" name="ef[deliver]" value="<?php echo esc_attr($dk); ?>"<?php checked($f['deliver'], $dk); ?>> <strong><?php echo esc_html($dv[0]); ?></strong><br><span class="description" style="margin-left:24px"><?php echo esc_html($dv[1]); ?></span></label>
                  <?php endforeach; ?>
                </td></tr>
                <?php $txt('gallery_button', 'Gallery button label', '', 'gallery_button'); ?>
                <?php $txt('thanks_heading', 'Thank-you heading', '', 'thanks_heading'); ?>
                <?php $area('thanks_text', 'Thank-you message (link on screen)', 'Shown above the gallery button.', 'thanks_text', 3); ?>
                <?php $area('thanks_text_email', 'Thank-you message (email only)', 'Shown instead when the link goes by email only. <code>{email}</code> becomes the address they typed, so they can spot a typo.', 'thanks_text_email', 3); ?>
                <tr><th>Email</th><td><p class="description" style="margin-top:0">Sent from your site through WP Mail SMTP, using this form's logo and colours — unless the link is set to “On screen only”.</p></td></tr>
                <?php $txt('email_subject', 'Email subject'); ?>
                <?php $area('email_body', 'Email message', '<span class="mbs-ef-ph">Placeholders: <code>{first_name}</code> <code>{last_name}</code> <code>{event}</code> <code>{gallery_link}</code> (becomes a button)</span>', '', 7); ?>
                <tr><th><label for="ef_notify_to">Notify me</label></th><td><input type="email" class="regular-text" id="ef_notify_to" name="ef[notify_to]" value="<?php echo esc_attr($f['notify_to']); ?>" placeholder="you@example.com (optional)">
                  <p class="description">Optional: get a short email for every new entry. Leave empty for none.</p></td></tr>
              </table>
            </div>

            <p><button type="submit" class="button button-primary button-hero">Save event form</button></p>
          </div>

          <div class="mbs-ef-pv">
            <div class="mbs-ef-pv-head"><span>Live preview</span><span style="font-weight:400;color:#777;font-size:12px">updates as you type</span></div>
            <div class="mbs-ef-pv-frame"><?php echo mbs_ef_render($key !== '' ? $key : 'preview', $f, true); // escaped in template ?></div>
          </div>
        </div>
      </form>
    </div>
    <script>
    // ⛔ Runs at DOMContentLoaded, not inline: the colour picker and media scripts are printed
    //    in the admin FOOTER, after this block, so they do not exist yet when it is parsed.
    document.addEventListener('DOMContentLoaded', function () { (function ($) {
      var pv = document.querySelector('.mbs-ef-pv-frame .mbs-ef');
      if (!pv) return;
      function q(sel) { return pv.querySelector(sel); }
      function paras(t) {
        return t.trim() === '' ? '' : t.trim().split(/\n\s*\n/).map(function (p) {
          var d = document.createElement('p'); d.textContent = p.trim(); return d.outerHTML.replace(/\n/g, '<br>');
        }).join('');
      }
      function setText(sel, v) { var el = q(sel); if (el) { el.textContent = v; el.hidden = !v; } }
      function setParas(sel, v) { var el = q(sel); if (el) { el.innerHTML = paras(v); el.hidden = !v.trim(); } }
      function setLabel(sel, v) { var el = q(sel); if (el && el.firstChild) el.firstChild.nodeValue = v + ' '; }
      var map = {
        heading:    function (v) { setText('.mbs-ef-step-form .mbs-ef-heading', v); },
        subheading: function (v) { setText('.mbs-ef-step-form .mbs-ef-sub', v); },
        intro:      function (v) { setParas('.mbs-ef-intro', v); },
        lbl_first:  function (v) { setLabel('[data-f=first] .mbs-ef-lab', v); },
        lbl_last:   function (v) { setLabel('[data-f=last] .mbs-ef-lab', v); },
        lbl_email:  function (v) { setLabel('[data-f=email] .mbs-ef-lab', v); },
        comments_q: function (v) { setLabel('[data-f=comments] .mbs-ef-lab', v); },
        q2_q:       function (v) { setLabel('[data-f=answer2] .mbs-ef-lab', v); },
        q3_q:       function (v) { setLabel('[data-f=answer3] .mbs-ef-lab', v); },
        button:     function (v) { q('.mbs-ef-form .mbs-ef-btn').textContent = v; },
        photo_title:function (v) { setText('.mbs-ef-photo-title', v); },
        photo_text: function (v) { setParas('.mbs-ef-photo-text', v); },
        photo_label:function (v) { var t = q('.mbs-ef-check span'); if (t) t.textContent = v; },
        gallery_button: function (v) { q('.mbs-ef-gallery').textContent = v; },
        thanks_heading: function (v) { setText('.mbs-ef-step-thanks .mbs-ef-heading', v); },
        thanks_text:    function (v) { setParas('.mbs-ef-thanks-text', v); applyDeliver(); },
        thanks_text_email: function (v) { setParas('.mbs-ef-thanks-email', v.split('{email}').join('jane@example.com')); applyDeliver(); },
        logo:       function (v) { var img = q('.mbs-ef-logo'); img.src = v; img.hidden = !v; },
        logo_width: function (v) { pv.style.setProperty('--ef-logo-w', v + 'px'); document.getElementById('ef_logo_width_v').textContent = v; },
        font:       function (v, el) { pv.style.setProperty('--ef-font', el.options[el.selectedIndex].getAttribute('data-stack')); }
      };
      document.querySelectorAll('[data-pv]').forEach(function (el) {
        var fn = map[el.getAttribute('data-pv')];
        if (!fn) return;
        var run = function () { try { fn(el.value, el); } catch (e) {} };
        el.addEventListener('input', run); el.addEventListener('change', run);
      });
      // Sections switched on/off. The preview was rendered with the saved state, so a section
      // that was off is not in it yet — the change shows fully after Save.
      function toggle(id, sel) {
        var cb = document.getElementById(id); if (!cb) return;
        var apply = function () { var el = q(sel); if (el) el.hidden = !cb.checked; };
        cb.addEventListener('change', apply);
      }
      // How the link is delivered decides which thank-you the preview shows.
      function applyDeliver() {
        var r = document.querySelector('input[name="ef[deliver]"]:checked'); if (!r) return;
        var emailOnly = r.value === 'email';
        var t = q('.mbs-ef-thanks-text'), e = q('.mbs-ef-thanks-email'), g = q('.mbs-ef-gallery');
        if (t) t.hidden = emailOnly || !document.getElementById('ef_thanks_text').value.trim();
        if (e) e.hidden = !emailOnly;
        if (g) g.hidden = emailOnly;
      }
      document.querySelectorAll('input[name="ef[deliver]"]').forEach(function (r) { r.addEventListener('change', applyDeliver); });
      toggle('ef_comments_on', '[data-f=comments]');
      toggle('ef_q2_on', '[data-f=answer2]');
      toggle('ef_q3_on', '[data-f=answer3]');
      toggle('ef_photo_on', '.mbs-ef-photo');
      // Colours.
      if ($ && $.fn.wpColorPicker) {
        $('.mbs-ef-color').each(function () {
          var input = this, v = input.getAttribute('data-var');
          $(input).wpColorPicker({
            change: function (e, ui) { pv.style.setProperty(v, ui.color.toString()); },
            clear:  function () { pv.style.setProperty(v, input.getAttribute('data-default-color')); }
          });
        });
      }
      // Logo from the Media Library.
      var pick = document.getElementById('ef_logo_pick'), logo = document.getElementById('ef_logo');
      if (pick && window.wp && wp.media) {
        var frame;
        pick.addEventListener('click', function () {
          if (!frame) {
            frame = wp.media({ title: 'Choose the logo', button: { text: 'Use this logo' }, library: { type: 'image' }, multiple: false });
            frame.on('select', function () { var a = frame.state().get('selection').first().toJSON(); logo.value = a.url; logo.dispatchEvent(new Event('input')); });
          }
          frame.open();
        });
      }
      document.getElementById('ef_logo_clear').addEventListener('click', function () { logo.value = ''; logo.dispatchEvent(new Event('input')); });
    })(window.jQuery); });
    </script>
    <?php
}

/* -------------------------------------------------------------------------
 *  Save
 * ---------------------------------------------------------------------- */
add_action('admin_post_mbs_ef_save', function () {
    if (!current_user_can(MBS_EF_CAP)) wp_die('Not allowed.');
    check_admin_referer('mbs_ef_save');
    $forms = mbs_ef_get_forms();
    $orig  = isset($_POST['orig_key']) ? sanitize_key(wp_unslash($_POST['orig_key'])) : '';
    $in    = isset($_POST['ef']) && is_array($_POST['ef']) ? $_POST['ef'] : array();
    $old   = ($orig !== '' && isset($forms[$orig])) ? $forms[$orig] : array();
    $f     = mbs_ef_sanitize_form($in, $old);
    $key   = ($orig !== '' && isset($forms[$orig])) ? $orig : mbs_ef_unique_key($f['name'], array_keys($forms));

    // Remember the page this form lives on, whether we made it or it was made by hand.
    $existing = mbs_ef_page_id($key, $f);
    if ($existing) $f['page_id'] = $existing;
    if (!empty($_POST['create_page']) && !$existing) {
        $pid = wp_insert_post(array(
            'post_title'     => $f['name'],
            'post_name'      => sanitize_title($f['name']),
            'post_content'   => '[mbs_event_form form="' . $key . '"]',
            'post_status'    => 'publish',
            'post_type'      => 'page',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
        ));
        if ($pid && !is_wp_error($pid)) {
            $f['page_id'] = (int) $pid;
            mbs_ef_strip_auto_menu_items($pid);   // a brand-new page: anything in a menu was auto-added
        }
    }
    $forms[$key] = $f;
    mbs_ef_save_forms($forms);
    wp_safe_redirect(mbs_ef_admin_url(array('action' => 'edit', 'form' => $key, 'saved' => 1)));
    exit;
});

add_action('admin_post_mbs_ef_duplicate', function () {
    if (!current_user_can(MBS_EF_CAP)) wp_die('Not allowed.');
    $key = isset($_GET['form']) ? sanitize_key(wp_unslash($_GET['form'])) : '';
    check_admin_referer('mbs_ef_dup_' . $key);
    $forms = mbs_ef_get_forms();
    if (!isset($forms[$key])) wp_die('That form no longer exists.');
    $copy = $forms[$key];
    $copy['name']    = $copy['name'] . ' (copy)';
    $copy['page_id'] = 0;                                  // the copy gets its own page
    $new = mbs_ef_unique_key($key . '-copy', array_keys($forms));
    $forms[$new] = $copy;
    mbs_ef_save_forms($forms);
    wp_safe_redirect(mbs_ef_admin_url(array('action' => 'edit', 'form' => $new)));
    exit;
});

// Removes the form only. Its page and its entries stay: deleting a live page or a guest
// list without asking is not ours to do.
add_action('admin_post_mbs_ef_delete', function () {
    if (!current_user_can(MBS_EF_CAP)) wp_die('Not allowed.');
    $key = isset($_GET['form']) ? sanitize_key(wp_unslash($_GET['form'])) : '';
    check_admin_referer('mbs_ef_del_' . $key);
    $forms = mbs_ef_get_forms();
    unset($forms[$key]);
    mbs_ef_save_forms($forms);
    wp_safe_redirect(mbs_ef_admin_url(array('deleted' => 1)));
    exit;
});

/* =========================================================================
 *  Entries + CSV
 * ====================================================================== */
function mbs_ef_screen_entries() {
    $key = isset($_GET['form']) ? sanitize_key($_GET['form']) : '';
    $f   = mbs_ef_get_form($key);
    $name = $f ? $f['name'] : $key;
    $per = 50;
    $pg  = max(1, (int) (isset($_GET['paged']) ? $_GET['paged'] : 1));
    $total = mbs_ef_count_entries($key);
    $rows  = mbs_ef_get_entries($key, $per, ($pg - 1) * $per);
    $pages = max(1, (int) ceil($total / $per));
    $qcols = mbs_ef_question_columns($f, mbs_ef_get_entries($key));
    ?>
    <div class="wrap">
      <h1 class="wp-heading-inline">Entries — <?php echo esc_html($name); ?></h1>
      <?php if ($total) : ?><a class="page-title-action" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mbs_ef_export&form=' . $key), 'mbs_ef_export_' . $key)); ?>">Download CSV (<?php echo (int) $total; ?>)</a><?php endif; ?>
      <hr class="wp-header-end">
      <p><a href="<?php echo esc_url(mbs_ef_admin_url()); ?>">&larr; All event forms</a><?php if ($f) : ?> · <a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'edit', 'form' => $key))); ?>">Edit this form</a><?php endif; ?></p>
      <?php if (!empty($_GET['removed'])) : ?><div class="notice notice-success is-dismissible"><p>Entry deleted.</p></div><?php endif; ?>
      <?php if (!$total) : ?>
        <p>No entries yet. They appear here as soon as guests fill in the form.</p>
      <?php else : ?>
      <table class="wp-list-table widefat fixed striped">
        <thead><tr><th style="width:13%">Date</th><th style="width:13%">Name</th><th style="width:17%">Email</th><?php foreach ($qcols as $qc) : ?><th><?php echo esc_html($qc[1]); ?></th><?php endforeach; ?><th style="width:8%">Photo OK</th><th style="width:7%">Emailed</th><th style="width:6%"></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r) : ?>
          <tr>
            <td><?php echo esc_html(mbs_ef_local_time($r['created_gmt'])); ?></td>
            <td><?php echo esc_html($r['first_name'] . ' ' . $r['last_name']); ?></td>
            <td><a href="mailto:<?php echo esc_attr($r['email']); ?>"><?php echo esc_html($r['email']); ?></a></td>
            <?php foreach ($qcols as $qc) : ?><td><?php echo esc_html((string) $r[$qc[0]]); ?></td><?php endforeach; ?>
            <td><?php $a = mbs_ef_auth_label($r['photo_auth']); echo $a === 'Yes' ? '<strong style="color:#1a7f37">Yes</strong>' : ($a === 'No' ? '<strong style="color:#b32d2e">No</strong>' : '—'); ?></td>
            <td><?php echo $r['email_sent'] ? 'Yes' : 'No'; ?></td>
            <td><a style="color:#a00" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mbs_ef_del_entry&form=' . $key . '&id=' . (int) $r['id']), 'mbs_ef_del_entry_' . (int) $r['id'])); ?>" onclick="return confirm('Delete this entry?');">Delete</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if ($pages > 1) : ?>
        <p style="margin-top:12px">Page <?php echo (int) $pg; ?> of <?php echo (int) $pages; ?> ·
          <?php if ($pg > 1) : ?><a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'entries', 'form' => $key, 'paged' => $pg - 1))); ?>">&larr; Newer</a><?php endif; ?>
          <?php if ($pg < $pages) : ?> <a href="<?php echo esc_url(mbs_ef_admin_url(array('action' => 'entries', 'form' => $key, 'paged' => $pg + 1))); ?>">Older &rarr;</a><?php endif; ?></p>
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php
}

add_action('admin_post_mbs_ef_del_entry', function () {
    if (!current_user_can(MBS_EF_CAP)) wp_die('Not allowed.');
    $id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $key = isset($_GET['form']) ? sanitize_key(wp_unslash($_GET['form'])) : '';
    check_admin_referer('mbs_ef_del_entry_' . $id);
    mbs_ef_delete_entry($id);
    wp_safe_redirect(mbs_ef_admin_url(array('action' => 'entries', 'form' => $key, 'removed' => 1)));
    exit;
});

add_action('admin_post_mbs_ef_export', function () {
    if (!current_user_can(MBS_EF_CAP)) wp_die('Not allowed.');
    $key = isset($_GET['form']) ? sanitize_key(wp_unslash($_GET['form'])) : '';
    check_admin_referer('mbs_ef_export_' . $key);
    $rows = mbs_ef_get_entries($key);
    $file = sanitize_file_name($key . '-entries-' . current_time('Y-m-d') . '.csv');
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");          // so Excel opens accented names correctly
    $qcols = mbs_ef_question_columns(mbs_ef_get_form($key), $rows);
    $head = array('Date', 'First name', 'Last name', 'Email');
    foreach ($qcols as $qc) $head[] = $qc[1];                  // the question itself as the heading
    fputcsv($out, array_map('mbs_ef_csv_safe', array_merge($head, array('Photo authorization', 'Gallery link emailed', 'Authorization wording shown'))));
    foreach (array_reverse($rows) as $r) {  // oldest first, the way a sign-up sheet reads
        $line = array(mbs_ef_local_time($r['created_gmt']), $r['first_name'], $r['last_name'], $r['email']);
        foreach ($qcols as $qc) $line[] = (string) $r[$qc[0]];
        $line[] = mbs_ef_auth_label($r['photo_auth']);
        $line[] = $r['email_sent'] ? 'Yes' : 'No';
        $line[] = (string) $r['photo_text'];
        fputcsv($out, array_map('mbs_ef_csv_safe', $line));
    }
    fclose($out);
    exit;
});

/**
 * Which question columns the entries list and CSV show, and their headings: a question that is
 * switched on now, OR one that already has answers saved (switching a question off later must
 * not hide what guests already wrote). Heading = the current question text.
 */
function mbs_ef_question_columns($f, $rows) {
    $f = $f ? $f : mbs_ef_defaults();
    $cols = array();
    $n = 0;
    foreach (mbs_ef_questions($f) as $q) {
        $n++;
        $has = false;
        foreach ((array) $rows as $r) { if (isset($r[$q[1]]) && trim((string) $r[$q[1]]) !== '') { $has = true; break; } }
        if ($q[2] || $has) $cols[] = array($q[1], trim($q[3]) !== '' ? $q[3] : ($n === 1 ? 'Comments' : 'Question ' . $n));
    }
    return $cols;
}
