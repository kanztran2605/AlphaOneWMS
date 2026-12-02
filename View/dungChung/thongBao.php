<?php
defined('ALPHAONE') || exit;
if (!function_exists('giaTriDaNhap')) {
    function giaTriDaNhap($key, $default = '')
    {
        global $duLieu;
        $x = $duLieu['post'][$key] ?? $default;
        return is_scalar($x) ? (string) $x : $default;
    }
}
?>

<?php
if(!empty($duLieu['message'])): ?>
<p class="notice success" role="status"><?= e($duLieu['message']) ?></p>
<?php
endif;
?>

<?php
foreach($duLieu['loi'] ?? [] as $x): ?>
<p class="notice error" role="alert"><?= e($x) ?></p>
<?php
endforeach;
?>

<script>
function tpThemDong(button) {
    var form = button.closest('form');
    var bang = form.querySelector('tbody[data-rows]');
    if (!bang.rows.length) return;
    var dongMoi = bang.rows[0].cloneNode(true);
    var cacO = bang.querySelectorAll('[name]');
    var chiSoCuoi = -1;
    for (var i = 0; i < cacO.length; i++) {
        var khop = cacO[i].name.match(/\[(\d+)\]/);
        if (khop) chiSoCuoi = Math.max(chiSoCuoi, Number(khop[1]));
    }
    var chiSoMoi = chiSoCuoi + 1;
    var oMoi = dongMoi.querySelectorAll('[name]');
    for (var i = 0; i < oMoi.length; i++) {
        oMoi[i].name = oMoi[i].name.replace(/\[\d+\]/, '[' + chiSoMoi + ']');
        if (oMoi[i].tagName === 'SELECT') oMoi[i].selectedIndex = 0;
        else if (oMoi[i].type !== 'hidden') oMoi[i].value = '';
    }
    bang.appendChild(dongMoi);
}

function tpBoDong(button) {
    var dong = button.closest('tr');
    if (dong.parentNode.rows.length > 1) {
        dong.remove();
    } else {
        var cacO = dong.querySelectorAll('input:not([type=hidden])');
        for (var i = 0; i < cacO.length; i++) cacO[i].value = '';
    }
}
</script>
