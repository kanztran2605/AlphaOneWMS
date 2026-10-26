<?php
defined('ALPHAONE') || exit;
if(!function_exists('giaTriDaNhap')) {
    function giaTriDaNhap($key, $default = '') {
        global $duLieu;
        $x = $duLieu['post'][$key] ?? $default;
        return is_scalar($x)?(string)$x:$default;
    }
}
?>
<p class="notice info">Chức năng này hiện chưa đưa vào hoạt động trên hệ thống.</p>

<?php
if(!empty($duLieu['message'])): ?><p class="notice success" role="status"><?= e($duLieu['message']) ?></p><?php
endif;
?>
<?php
foreach($duLieu['loi'] ?? [] as $x): ?><p class="notice error" role="alert"><?= e($x) ?></p><?php
endforeach;
?>
<script>
function tpThemDong(b){const f=b.closest('form'),t=f.querySelector('tbody[data-rows]');if(!t.rows.length)return;const r=t.rows[0].cloneNode(true),ids=Array.from(t.querySelectorAll('[name]'),x=>Number((x.name.match(/\[(\d+)\]/)||[0,-1])[1])),i=Math.max(-1,...ids)+1;r.querySelectorAll('[name]').forEach(x=>{x.name=x.name.replace(/\[\d+\]/,'['+i+']');if(x.tagName==='SELECT')x.selectedIndex=0;else if(x.type!=='hidden')x.value='';});t.appendChild(r);}
function tpBoDong(b){const r=b.closest('tr'),t=r.parentNode;if(t.rows.length>1)r.remove();else r.querySelectorAll('input:not([type=hidden])').forEach(x=>x.value='');}
</script>
