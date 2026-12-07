<?php
/**
 * The form. Variables in scope: $key, $f (form settings), $id (element id), $style (CSS
 * custom properties), $preview (true in the admin live preview).
 */
if (!defined('ABSPATH')) exit;

/* 🚨 In the admin preview this sits INSIDE the settings <form>. A nested <form> is dropped by
   the browser and its fields join the outer one — including a hidden "action" that would turn
   "Save event form" into a guest submission. So the preview gets a <div> and no field names. */
$tag = $preview ? 'div' : 'form';
$nm  = function ($n) use ($preview) { return $preview ? '' : ' name="' . esc_attr($n) . '"'; };

$paras = function ($text) {
    $out = '';
    foreach (preg_split("/\n\s*\n/", trim((string) $text)) as $p) {
        if (trim($p) !== '') $out .= '<p>' . nl2br(esc_html(trim($p))) . '</p>';
    }
    return $out;
};
?>
<div class="mbs-ef<?php echo $preview ? ' mbs-ef-preview' : ''; ?>" id="<?php echo esc_attr($id); ?>" style="<?php echo esc_attr($style); ?>">
  <div class="mbs-ef-card">
    <img class="mbs-ef-logo"<?php echo $f['logo'] !== '' ? ' src="' . esc_url($f['logo']) . '"' : ' hidden'; ?> alt="">

    <div class="mbs-ef-step mbs-ef-step-form"<?php echo $sent ? ' hidden' : ''; ?>>
      <h1 class="mbs-ef-heading"<?php echo $f['heading'] === '' ? ' hidden' : ''; ?>><?php echo esc_html($f['heading']); ?></h1>
      <p class="mbs-ef-sub"<?php echo $f['subheading'] === '' ? ' hidden' : ''; ?>><?php echo esc_html($f['subheading']); ?></p>
      <div class="mbs-ef-intro"<?php echo trim($f['intro']) === '' ? ' hidden' : ''; ?>><?php echo $paras($f['intro']); // escaped inside ?></div>

      <<?php echo $tag; ?> class="mbs-ef-form"<?php if (!$preview) : ?> method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate<?php endif; ?>>
        <?php if (!$preview) : ?>
        <input type="hidden" name="action" value="mbs_ef_submit">
        <input type="hidden" name="form" value="<?php echo esc_attr($key); ?>">
        <div class="mbs-ef-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <?php endif; ?>

        <div class="mbs-ef-row2">
          <label class="mbs-ef-field" data-f="first"><span class="mbs-ef-lab"><?php echo esc_html($f['lbl_first']); ?> <b>*</b></span>
            <input type="text"<?php echo $nm('first'); ?> autocomplete="given-name" maxlength="100"<?php echo $preview ? "" : " required"; ?>></label>
          <label class="mbs-ef-field" data-f="last"><span class="mbs-ef-lab"><?php echo esc_html($f['lbl_last']); ?> <b>*</b></span>
            <input type="text"<?php echo $nm('last'); ?> autocomplete="family-name" maxlength="100"<?php echo $preview ? "" : " required"; ?>></label>
        </div>
        <label class="mbs-ef-field" data-f="email"><span class="mbs-ef-lab"><?php echo esc_html($f['lbl_email']); ?> <b>*</b></span>
          <input type="email"<?php echo $nm('email'); ?> autocomplete="email" inputmode="email" maxlength="190"<?php echo $preview ? "" : " required"; ?>></label>

        <?php if (!empty($f['comments_on'])) : ?>
          <label class="mbs-ef-field" data-f="comments"><span class="mbs-ef-lab"><?php echo esc_html($f['comments_q']); ?> <i>(optional)</i></span>
            <textarea<?php echo $nm('comments'); ?> rows="3" maxlength="2000"></textarea></label>
        <?php endif; ?>

        <?php foreach (array(2, 3) as $qn) : if (empty($f['q' . $qn . '_on']) && !$preview) continue; ?>
          <label class="mbs-ef-field" data-f="answer<?php echo $qn; ?>"<?php echo empty($f['q' . $qn . '_on']) ? ' hidden' : ''; ?>><span class="mbs-ef-lab"><?php echo esc_html($f['q' . $qn . '_q']); ?> <i>(optional)</i></span>
            <?php if ($f['q' . $qn . '_type'] === 'para') : ?>
              <textarea<?php echo $nm('answer' . $qn); ?> rows="3" maxlength="2000"></textarea>
            <?php else : ?>
              <input type="text"<?php echo $nm('answer' . $qn); ?> maxlength="300">
            <?php endif; ?></label>
        <?php endforeach; ?>

        <?php if (!empty($f['photo_on'])) : ?>
          <div class="mbs-ef-photo">
            <div class="mbs-ef-photo-title"<?php echo $f['photo_title'] === '' ? ' hidden' : ''; ?>><?php echo esc_html($f['photo_title']); ?></div>
            <div class="mbs-ef-photo-text"<?php echo trim($f['photo_text']) === '' ? ' hidden' : ''; ?>><?php echo $paras($f['photo_text']); // escaped inside ?></div>
            <label class="mbs-ef-check"><input type="checkbox"<?php echo $nm('photo'); ?> value="1"> <span><?php echo esc_html($f['photo_label']); ?></span></label>
          </div>
        <?php endif; ?>

        <div class="mbs-ef-err" role="alert" hidden></div>
        <button type="<?php echo $preview ? 'button' : 'submit'; ?>" class="mbs-ef-btn"><?php echo esc_html($f['button']); ?></button>
      </<?php echo $tag; ?>>
    </div>

    <?php $emailOnly = ($f['deliver'] === 'email'); ?>
    <div class="mbs-ef-step mbs-ef-step-thanks"<?php echo ($preview || $sent) ? '' : ' hidden'; ?>>
      <?php if ($preview) : ?><div class="mbs-ef-preview-tag">After they submit:</div><?php endif; ?>
      <h2 class="mbs-ef-heading"><?php echo esc_html($f['thanks_heading']); ?></h2>
      <div class="mbs-ef-sub mbs-ef-thanks-text"<?php echo ($emailOnly || trim($f['thanks_text']) === '') ? ' hidden' : ''; ?>><?php echo $paras($f['thanks_text']); // escaped inside ?></div>
      <div class="mbs-ef-sub mbs-ef-thanks-email"<?php echo $emailOnly ? '' : ' hidden'; ?>><?php
        // {email} is filled in by the browser with the address just typed (shown so a typo can be
        // spotted). Without JavaScript, or in the preview, it reads "your email address".
        $te = $paras($f['thanks_text_email']);
        echo ($sent || $preview) ? str_replace('{email}', $preview ? 'jane@example.com' : 'your email address', $te) : $te; // escaped inside
      ?></div>
      <a class="mbs-ef-btn mbs-ef-gallery" href="#" target="_blank" rel="noopener"<?php echo ($emailOnly || $sent) ? ' hidden' : ''; ?>><?php echo esc_html($f['gallery_button']); ?></a>
    </div>
  </div>
</div>
