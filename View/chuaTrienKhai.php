<?php
defined('ALPHAONE') || exit;
?>
<section class="panel">
    <span class="eyebrow">CHỨC NĂNG</span>
    <h1><?= e($tieuDe) ?></h1>
    <p class="notice info">Chức năng hiện đang được phát triển, chưa đưa vào hoạt động.</p>
    <?php
if ($phamVi): ?>
    <p>Phạm vi được phân công:
        <?php
foreach ($phamVi as $dong): ?>
            <span class="badge"><?= e($dong['tenKho'] ?? $dong['tenX']) ?></span>
        <?php
endforeach;
?>
    </p>
    <?php
endif;
?>
</section>
