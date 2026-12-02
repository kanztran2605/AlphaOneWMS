<?php
defined('ALPHAONE') || exit;
?>

<section class="panel import-panel">
    <h2>Nhập KHSX từ Excel</h2>
    <p class="muted">Chỉ nhận file .xlsx tối đa 5 MB. Nếu bất kỳ dòng nào sai, toàn bộ file sẽ không được lưu.</p>
    <form method="post" action="index.php?page=duyet_ke_hoach&amp;action=import" enctype="multipart/form-data" class="upload-form">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <div>
            <label for="file_excel">File kế hoạch</label>
            <input id="file_excel" name="file_excel" type="file"
            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
        </div>
        <button class="button" type="submit">Kiểm tra và nhập</button>
    </form>
    <p class="help muted">Cột bắt buộc: maKHSX, maDH, ngayBD, ngayHT, maMH, maX, slSX. Không chấp nhận công thức.</p>
</section>
