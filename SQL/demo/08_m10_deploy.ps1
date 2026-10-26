param([Parameter(Mandatory=$true)][string]$PrivateDirectory)
$ErrorActionPreference='Stop'
$taskRoot=(Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$taskPrivate=(Resolve-Path -LiteralPath $PrivateDirectory).Path
$taskSite=Join-Path $taskRoot 'demo/site'
New-Item -ItemType Directory -Path $taskSite -Force | Out-Null
$taskMaintenance=Join-Path $taskSite '.htaccess'
if(Test-Path -LiteralPath $taskMaintenance){throw 'DEMO đã có bảo trì/cấu hình khác; không ghi đè.'}
[IO.File]::WriteAllText($taskMaintenance,"# DEMO_DEPLOY_MAINTENANCE`nRewriteEngine On`nRewriteRule ^ - [R=503,L]`n",[Text.UTF8Encoding]::new($false))
$taskSuccess=$false
try {
foreach($taskPart in @('index.php','config','Controller','Model','View','style','image')) {Copy-Item -LiteralPath (Join-Path $taskRoot $taskPart) -Destination $taskSite -Recurse -Force}
if(-not (Test-Path -LiteralPath (Join-Path $taskSite 'vendor/autoload.php'))){Copy-Item -LiteralPath (Join-Path $taskRoot 'vendor') -Destination $taskSite -Recurse -Force}
New-Item -ItemType Directory -Path (Join-Path $taskSite 'docs') -Force | Out-Null
Copy-Item -LiteralPath (Join-Path $taskRoot 'docs/NAVIGATION_RBAC.csv') -Destination (Join-Path $taskSite 'docs/NAVIGATION_RBAC.csv') -Force
foreach($taskDoc in @('AVATAR_PREVIEW.html','TAI_KHOAN_BAN_CHINH.csv','TAI_KHOAN_DEMO.csv')) {if(Test-Path -LiteralPath (Join-Path $taskRoot ('docs/'+$taskDoc))){Copy-Item -LiteralPath (Join-Path $taskRoot ('docs/'+$taskDoc)) -Destination (Join-Path $taskSite ('docs/'+$taskDoc)) -Force}}
New-Item -ItemType Directory -Path (Join-Path $taskPrivate 'sessions') -Force | Out-Null
$taskConfig=Join-Path $taskSite 'config.php'
$taskConfigText=(Get-Content -LiteralPath (Join-Path $taskRoot 'config.php') -Raw).Replace("'db_name' => 'alphaone'","'db_name' => 'alphaone_demo'")
if(-not $taskConfigText.Contains("'db_name' => 'alphaone_demo'")){throw 'Không xác định được đích DEMO; dừng triển khai.'}
[IO.File]::WriteAllText($taskConfig,$taskConfigText,[Text.UTF8Encoding]::new($false))
# Chỉ đổi đích bảo vệ trong bản sao DEMO, không sửa quy tắc nghiệp vụ hoặc source chính.
foreach($taskFile in @('Model/mTPDungChung.php','Model/mKiemDinh.php')) {
 $taskPath=Join-Path $taskSite $taskFile
 [IO.File]::WriteAllText($taskPath,(Get-Content -LiteralPath $taskPath -Raw).Replace('alphaone_dev_m3m7_20261025','alphaone_demo').Replace("'DEV_ONLY'","'DEMO_ONLY'").Replace('chỉ dùng DEV','chỉ dùng DEMO').Replace('website DEV riêng','website DEMO riêng'),[Text.UTF8Encoding]::new($false))
}
$taskIndex=Join-Path $taskSite 'index.php'
$taskText=(Get-Content -LiteralPath $taskIndex -Raw).Replace("define('ALPHAONE', true);","define('ALPHAONE', true);`ndate_default_timezone_set('Asia/Ho_Chi_Minh');").Replace("session_name('ALPHAONESESSID');",("ini_set('session.save_path', '"+$taskPrivate.Replace('\','/')+"/sessions');`nsession_name('ALPHAONEDEMOSESSID');")).Replace("'path' => '/'","'path' => '/AlphaOneWMS/demo/site/'")
[IO.File]::WriteAllText($taskIndex,$taskText,[Text.UTF8Encoding]::new($false))
$taskHeader=Join-Path $taskSite 'View/header.php'
$taskText=(Get-Content -LiteralPath $taskHeader -Raw).Replace('<span>Hệ Thống Quản Lý Kho Alpha One</span>','<span>Hệ Thống Quản Lý Kho Alpha One · DEMO</span>').Replace('<div class="app-layout">','<p class="notice warning" style="margin:0">DEMO · Định mức, tiêu chí kiểm định và sức chứa là dữ liệu giả định, không dùng cho vận hành thực tế.</p><div class="app-layout">')
[IO.File]::WriteAllText($taskHeader,$taskText,[Text.UTF8Encoding]::new($false))
foreach($taskView in @('View/yeuCau/chiTietYCNhapTP.php','View/thanhPham/thongBao.php')) {
 $taskPath=Join-Path $taskSite $taskView
 [IO.File]::WriteAllText($taskPath,(Get-Content -LiteralPath $taskPath -Raw).Replace('DEV_ONLY','DEMO_ONLY').Replace('DEV','DEMO'),[Text.UTF8Encoding]::new($false))
}
# Bản DEMO có ghi nghiệp vụ; không mang thông báo chưa kích hoạt từ bản chính sang.
$taskNotice=Join-Path $taskSite 'View/thanhPham/thongBao.php'
$taskText=(Get-Content -LiteralPath $taskNotice -Raw).Replace('<p class="notice info">Chức năng này hiện chưa đưa vào hoạt động trên hệ thống.</p>','')
[IO.File]::WriteAllText($taskNotice,$taskText,[Text.UTF8Encoding]::new($false))
$taskPlanView=Join-Path $taskSite 'View/keHoach/duyetKeHoachSX.php'
$taskText=(Get-Content -LiteralPath $taskPlanView -Raw).Replace("`$ct['trangThaiDH'] === 'DEV_M2'", "in_array(`$ct['trangThaiDH'], ['DEV_M2','DEMO'], true)")
[IO.File]::WriteAllText($taskPlanView,$taskText,[Text.UTF8Encoding]::new($false))
$taskCriteria=Get-Content -LiteralPath (Join-Path $taskRoot 'docs/QC_TIEU_CHI_DEV.de_xuat.json') -Raw | ConvertFrom-Json
$taskCriteria.approved=$true;$taskCriteria.scope='DEMO_ONLY';$taskCriteria.version='DEMO_QC_V1';$taskCriteria.note='GIẢ ĐỊNH DEMO M10. Không phải tiêu chí QC chính thức.'
foreach($taskCriterion in $taskCriteria.criteria){$taskCriterion.ten=$taskCriterion.ten.Replace('DEV','DEMO')}
$taskCriteria | Add-Member activeFrom '2026-01-01' -Force
$taskCriteria | Add-Member activeTo '2099-12-31' -Force
[IO.File]::WriteAllText((Join-Path $taskSite 'docs/QC_TIEU_CHI.json'),($taskCriteria | ConvertTo-Json -Depth 10),[Text.UTF8Encoding]::new($false))
foreach($taskCheck in @('index.php','config.php','View/header.php','Model/mTaiKhoan.php','Model/mTPDungChung.php','Model/mKiemDinh.php','View/keHoach/duyetKeHoachSX.php')){& 'C:\xampp\php\php.exe' -l (Join-Path $taskSite $taskCheck) | Out-Null;if($LASTEXITCODE -ne 0){throw ('PHP syntax: '+$taskCheck)}}
$taskSuccess=$true
Write-Output 'PASS website DEMO riêng: http://localhost/AlphaOneWMS/demo/site/index.php ; source chính không đổi.'
$global:LASTEXITCODE=0
} finally {
 if($taskSuccess -and (Test-Path -LiteralPath $taskMaintenance) -and (Get-Content -LiteralPath $taskMaintenance -Raw).Contains('DEMO_DEPLOY_MAINTENANCE')){Remove-Item -LiteralPath $taskMaintenance}
 if(-not $taskSuccess){Write-Warning 'DEMO được giữ bảo trì vì triển khai chưa hoàn tất; không mở lại trước khi kiểm tra cấu hình.'}
}
