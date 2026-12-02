<?php
defined('ALPHAONE') || exit;
?>

<?php
if ($duLieu['thongBao'] !== ''): ?>
<p class="notice info" role="status"><?= e($duLieu['thongBao']) ?></p>
<?php
endif;
?>

<?php
foreach ($duLieu['loi'] as $thongBao): ?>
<p class="notice error" role="alert"><?= e($thongBao) ?></p>
<?php
endforeach;
?>

