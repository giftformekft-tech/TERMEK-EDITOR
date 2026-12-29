<?php
if ( ! defined('ABSPATH') ) exit;
if (!nb_ai_can('gift')): ?>
<div id="nb-ai-gift" class="nb-gift nb-gift--closed">
  <?php if (nb_ai_is_admin()): ?>
    <p><strong>Ezt csak te látod:</strong> az AI ajándéktervező még nincs beállítva. <a href="<?php echo esc_url(admin_url('admin.php?page=nb-designer-ai')); ?>">Megnyitom az AI képek beállításait</a></p>
  <?php else: ?>
    <p>Az AI ajándéktervező hamarosan indul. Addig a <a href="<?php echo esc_url(nb_ai_designer_url()); ?>">pólótervezőben</a> készítheted el a saját mintádat.</p>
  <?php endif; ?>
</div>
<?php else: ?>
<div id="nb-ai-gift" class="nb-gift" data-privacy="<?php echo esc_url((string)get_privacy_policy_url()); ?>">
  <header class="ng-head"><span data-ng-quota></span><a href="<?php echo esc_url(nb_ai_designer_url()); ?>">Inkább magam tervezem</a></header>
  <div data-ng-app aria-live="off"><noscript>Az AI ajándéktervezőhöz engedélyezd a JavaScriptet a böngésződben.</noscript></div>
</div>
<?php endif;
