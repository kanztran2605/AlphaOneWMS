param(
    [Parameter(Mandatory=$true)][string]$EvidenceDirectory,
    [Parameter(Mandatory=$true)][string]$CredentialsFile,
    [ValidateSet('race','security','multi','capacity','disconnect','reservation','invariants','smoke')][string]$FromPhase='race'
)
$ErrorActionPreference='Stop'
$taskRoot=(Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$taskEvidence=(Resolve-Path -LiteralPath $EvidenceDirectory).Path
$taskSite=Join-Path $taskEvidence 'dev-site'
$taskPhp='C:\xampp\php\php.exe'
$taskDump='C:\xampp\mysql\bin\mysqldump.exe'
$taskDb='alphaone_dev_m3m7_20261025'
if($taskEvidence.StartsWith('C:\xampp\htdocs',[StringComparison]::OrdinalIgnoreCase)) {throw 'Bằng chứng/backup phải ngoài webroot.'}
if(!(Test-Path -LiteralPath (Join-Path $taskEvidence 'test-state.json'))) {throw 'Thiếu checkpoint kiểm thử trước.'}
$taskConfig=Get-Content -LiteralPath (Join-Path $taskSite 'config.php') -Raw
if(!$taskConfig.Contains("'db_name' => '$taskDb'")) {throw 'Website không trỏ đúng DB DEV.'}
& $taskPhp (Join-Path $PSScriptRoot 'm3m7_audit.php') '--before' "--output=$taskEvidence"
if($LASTEXITCODE -ne 0) {throw 'Không giữ được snapshot mẫu MANUAL/tài khoản/tồn nguyên liệu.'}
# Chỉ đồng bộ code, giữ nguyên config DB và tiêu chí GIẢ ĐỊNH đã duyệt của bản sao.
foreach($taskPart in @('index.php','Controller','Model','View','style','image')) {
    Copy-Item -LiteralPath (Join-Path $taskRoot $taskPart) -Destination $taskSite -Recurse -Force
}
foreach($taskPort in @(8097,8098)) {
    $taskListening=Get-NetTCPConnection -LocalPort $taskPort -State Listen -ErrorAction SilentlyContinue
    if(!$taskListening) {
        Start-Process -FilePath $taskPhp -ArgumentList @('-S',"127.0.0.1:$taskPort",'-t',('"'+$taskSite+'"')) -WindowStyle Hidden -RedirectStandardOutput (Join-Path $taskEvidence "php-$taskPort.stdout.log") -RedirectStandardError (Join-Path $taskEvidence "php-$taskPort.stderr.log")
    }
}
$taskBackup=Join-Path $taskEvidence ('before-remaining-'+(Get-Date -Format 'yyyyMMdd-HHmmss')+'.sql')
& $taskDump '--host=127.0.0.1' '--user=root' '--single-transaction' '--routines' '--triggers' "--result-file=$taskBackup" $taskDb
if($LASTEXITCODE -ne 0 -or (Get-Item -LiteralPath $taskBackup).Length -lt 10000) {throw 'Backup chưa thành công, không chạy tiếp.'}
# Không chạy lại setup/m34/m5/m6/m7/rollback đã PASS.
$taskPhases=@('race','security','multi','capacity','disconnect','reservation','invariants','smoke')
foreach($taskPhase in $taskPhases[([array]::IndexOf($taskPhases,$FromPhase))..($taskPhases.Count-1)]) {
    & $taskPhp (Join-Path $PSScriptRoot 'm3m7_kiem_thu.php') "--phase=$taskPhase" "--credentials=$CredentialsFile" "--output=$taskEvidence"
    if($LASTEXITCODE -ne 0) {throw "Dừng tại $taskPhase; không được tự nhận PASS. Kiểm tra checkpoint/SQL trước khi chạy lại."}
}
& $taskPhp (Join-Path $PSScriptRoot 'm3m7_audit.php') "--output=$taskEvidence"
if($LASTEXITCODE -ne 0) {throw 'Audit PK/FK/MANUAL/tồn cuối không đạt.'}
# Chỉ đọc để đối chiếu 41 bảng của hai DB nguồn với snapshot đã lưu trước đó.
& $taskPhp (Join-Path $taskEvidence 'audit.php') 'alphaone' 'check'
if($LASTEXITCODE -ne 0) {throw 'Hash DB chính không khớp.'}
& $taskPhp (Join-Path $taskEvidence 'audit.php') 'alphaone_dev_m2final_20261025' 'check'
if($LASTEXITCODE -ne 0) {throw 'Hash DB M2 không khớp.'}
Write-Output 'Các phase còn thiếu đã chạy xong. Đọc test-state.json và SQL trước khi cập nhật kết luận nghiệm thu.'
