<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/page-footer.php') !== false) { header('Location: /index.php'); exit; }
?>
<div class="app-footer-text"><?= t('all', 'copyright2') ?></div>
