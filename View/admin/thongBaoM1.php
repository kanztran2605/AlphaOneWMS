<?php
defined('ALPHAONE') || exit;
?>
<p class="notice info">Chức năng quản lý tài khoản và phân công hiện đang được phát triển, chưa đưa vào hoạt động. Bạn có thể xem danh sách và kiểm tra thông tin biểu mẫu.</p>
<?php
if ($duLieu['thongBao'] !== ''): ?><p class="notice info" role="status"><?= e($duLieu['thongBao']) ?></p><?php
endif;
?>
<?php
foreach ($duLieu['loi'] as $thongBao): ?><p class="notice error" role="alert"><?= e($thongBao) ?></p><?php
endforeach;
?>
