param(
 [switch]$SamePassword,
 [string]$PrivateDirectory = 'C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m10-20261026'
)
$ErrorActionPreference = 'Stop'
$taskRoot = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
# Nhập ẩn; chuyển qua stdin trong bộ nhớ, không đưa mật khẩu lên argv/file/history.
function Read-DemoPassword([string]$PromptText) {
 $taskSecure = Read-Host $PromptText -AsSecureString
 $taskPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($taskSecure)
 try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($taskPointer) }
 finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($taskPointer); $taskSecure.Dispose() }
}
$taskPasswords = @{}
$taskUsers = @(Import-Csv -LiteralPath (Join-Path $taskRoot 'docs/TAI_KHOAN_DEMO.csv') | ForEach-Object { $_.'Tên đăng nhập' })
if($taskUsers.Count -ne 20){throw 'Danh sách DEMO phải có20 tài khoản.'}
if ($SamePassword) {
 $taskCommon = Read-DemoPassword 'Mật khẩu mới chung cho20 tài khoản DEMO'
 $taskRepeat = Read-DemoPassword 'Nhập lại mật khẩu'
 if ($taskCommon -cne $taskRepeat) { throw 'Hai lần nhập không khớp.' }
 foreach ($taskUser in $taskUsers) { $taskPasswords[$taskUser] = $taskCommon }
} else {
 foreach ($taskUser in $taskUsers) {
  $taskFirst = Read-DemoPassword "Mật khẩu mới cho $taskUser"
  $taskRepeat = Read-DemoPassword 'Nhập lại mật khẩu'
  if ($taskFirst -cne $taskRepeat) { throw "Hai lần nhập không khớp: $taskUser" }
  $taskPasswords[$taskUser] = $taskFirst
 }
}
$taskRoot = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$taskPrivate = (Resolve-Path -LiteralPath $PrivateDirectory).Path
$taskStart = [Diagnostics.ProcessStartInfo]::new()
$taskStart.FileName = 'C:\xampp\php\php.exe'
$taskStart.Arguments = '"' + (Join-Path $PSScriptRoot '09_doi_mat_khau_demo.php') + '" --confirm=alphaone_demo --private-dir="' + $taskPrivate + '"'
$taskStart.WorkingDirectory = $taskRoot
$taskStart.UseShellExecute = $false
$taskStart.CreateNoWindow = $true
$taskStart.RedirectStandardInput = $true
$taskStart.RedirectStandardOutput = $true
$taskStart.RedirectStandardError = $true
$taskProcess = [Diagnostics.Process]::new()
$taskProcess.StartInfo = $taskStart
try {
 [void]$taskProcess.Start()
 $taskProcess.StandardInput.WriteLine((@{passwords=$taskPasswords} | ConvertTo-Json -Compress))
 $taskProcess.StandardInput.Close()
 $taskOutput = $taskProcess.StandardOutput.ReadToEnd()
 $taskErrors = $taskProcess.StandardError.ReadToEnd()
 $taskProcess.WaitForExit()
 Write-Output $taskOutput
 if ($taskProcess.ExitCode -ne 0) { throw "Đổi mật khẩu chưa hoàn tất: $taskErrors" }
} finally {
 $taskPasswords.Clear(); $taskCommon=$null; $taskFirst=$null; $taskRepeat=$null
 $taskProcess.Dispose()
}
