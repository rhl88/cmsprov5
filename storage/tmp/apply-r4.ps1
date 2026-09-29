$ErrorActionPreference = 'Stop'

$WK   = 'e:\wwwroot\cmspro\code\storage\tmp'
$CK   = 'e:\wwwroot\cmspro\code\app\Apps\CmsproWindowsxponline\Assets\_next\static\chunks'
$MAIN = Join-Path $CK '7f0bf4f0a6726f51.js'
$HELP = Join-Path $CK 'f39f1fc36e603918.js'
$BAK  = Join-Path $WK 'bak'
$UP   = Join-Path $WK 'upload-r3.js'
$WR   = Join-Path $WK 'winrar-r1.js'
$DI   = Join-Path $WK 'deskicons-r1.js'

function CountOrdinal([string]$hay, [string]$needle) {
  $n = 0
  $p = 0
  while ((($p = $hay.IndexOf($needle, $p, [System.StringComparison]::Ordinal)) -ge 0)) {
    $n += 1
    $p += $needle.Length
  }
  return $n
}

$script:bad = $false
function Expect([string]$label, [int]$actual, [int]$wanted) {
  if ($actual -ne $wanted) {
    Write-Output ("MARK-FAIL " + $label + " got=" + $actual + " want=" + $wanted)
    $script:bad = $true
  } else {
    Write-Output ("MARK-OK   " + $label + " = " + $actual)
  }
}
function ExpectMin([string]$label, [int]$actual, [int]$floor) {
  if ($actual -lt $floor) {
    Write-Output ("MARK-FAIL " + $label + " got=" + $actual + " min=" + $floor)
    $script:bad = $true
  } else {
    Write-Output ("MARK-OK   " + $label + " = " + $actual)
  }
}

# 1. 待追加脚本自身语法检查
node --check $DI 2>&1 | Out-Null
Write-Output ('DI_EXIT=' + $LASTEXITCODE)
if ($LASTEXITCODE -ne 0) { node --check $DI; exit 1 }
node --check $UP 2>&1 | Out-Null
Write-Output ('UP_EXIT=' + $LASTEXITCODE)
if ($LASTEXITCODE -ne 0) { node --check $UP; exit 1 }
node --check $WR 2>&1 | Out-Null
Write-Output ('WR_EXIT=' + $LASTEXITCODE)
if ($LASTEXITCODE -ne 0) { node --check $WR; exit 1 }

# 2. 还原基线（主 chunk 用 r2 基线，helper 用原始副本）
Copy-Item (Join-Path $BAK '7f0bf4f0a6726f51.js.r2.bak') $MAIN -Force
Copy-Item (Join-Path $BAK 'f39f1fc36e603918.js.orig.bak') $HELP -Force
Write-Output ('RESTORED_MAIN=' + (Get-Item $MAIN).Length)
Write-Output ('RESTORED_HELP=' + (Get-Item $HELP).Length)

# 3. 应用 r3 锚点补丁
& (Join-Path $WK 'p6.ps1') $MAIN 'r3' (Join-Path $WK 'pairs8')
Write-Output ('P8_EXIT=' + $LASTEXITCODE)
& (Join-Path $WK 'p6.ps1') $MAIN 'r3' (Join-Path $WK 'pairs9')
Write-Output ('P9_EXIT=' + $LASTEXITCODE)
& (Join-Path $WK 'p6.ps1') $HELP 'r3' (Join-Path $WK 'pairs10')
Write-Output ('P10_EXIT=' + $LASTEXITCODE)

# 4. 应用 r4 锚点补丁（注册 xpframe + 桌面注入）
& (Join-Path $WK 'p6.ps1') $MAIN 'r4' (Join-Path $WK 'pairs11')
Write-Output ('P11_EXIT=' + $LASTEXITCODE)

# 5. 追加 vanilla 脚本（幂等：命中 Guard 则跳过）
& (Join-Path $WK 'append.ps1') $MAIN $UP 'r3' 'xpup-style'
Write-Output ('AP_UP_EXIT=' + $LASTEXITCODE)
& (Join-Path $WK 'append.ps1') $MAIN $WR 'r3' 'xpwr-style'
Write-Output ('AP_WR_EXIT=' + $LASTEXITCODE)
& (Join-Path $WK 'append.ps1') $MAIN $DI 'r4' 'xpdesk-style'
Write-Output ('AP_DI_EXIT=' + $LASTEXITCODE)

# 6. 终检语法
node --check $MAIN 2>&1 | Out-Null
Write-Output ('NODE_MAIN=' + $LASTEXITCODE)
node --check $HELP 2>&1 | Out-Null
Write-Output ('NODE_HELP=' + $LASTEXITCODE)
if ($LASTEXITCODE -ne 0) { node --check $HELP; exit 1 }
Write-Output ('FINAL_MAIN=' + (Get-Item $MAIN).Length)
Write-Output ('FINAL_HELP=' + (Get-Item $HELP).Length)

# 7. 标记校验
$enc = New-Object System.Text.UTF8Encoding($false)
$sm = [System.IO.File]::ReadAllText($MAIN, $enc)
$sh = [System.IO.File]::ReadAllText($HELP, $enc)
Write-Output ('CHARS_MAIN=' + $sm.Length)
Write-Output ('CHARS_HELP=' + $sh.Length)
ExpectMin 'main:data-xp-cwd'        (CountOrdinal $sm 'data-xp-cwd')        2
ExpectMin 'main:xpsw-style'         (CountOrdinal $sm 'xpsw-style')         1
ExpectMin 'main:xpup-style'         (CountOrdinal $sm 'xpup-style')         1
ExpectMin 'main:xpwr-style'         (CountOrdinal $sm 'xpwr-style')         1
ExpectMin 'main:xpdesk-style'       (CountOrdinal $sm 'xpdesk-style')       1
Expect    'main:__xpUploadBridge'   (CountOrdinal $sm '__xpUploadBridge')   4
Expect    'main:__xpWinrar'         (CountOrdinal $sm '__xpWinrar')        11
Expect    'main:__xpDeskIcons'      (CountOrdinal $sm '__xpDeskIcons')      6
Expect    'main:xpframe'            (CountOrdinal $sm 'xpframe')            2
Expect    'main:下载到本地(L)'      (CountOrdinal $sm '下载到本地(L)')      2
Expect    'main:解压到当前文件夹'   (CountOrdinal $sm '解压到当前文件夹')   3
Expect    'help:WinRAR 压缩文件'    (CountOrdinal $sh 'WinRAR 压缩文件')    1
Expect    'help:7-Zip 压缩文件'     (CountOrdinal $sh '7-Zip 压缩文件')     1
Expect    'help:t.bytes?t.bytes'    (CountOrdinal $sh 't.bytes?t.bytes')    1

# 8. 基线副本移出公开目录
$left = Get-ChildItem $CK -Filter '*.bak' -Force
foreach ($b in $left) { Move-Item $b.FullName (Join-Path $BAK $b.Name) -Force }
$left2 = Get-ChildItem $CK -Filter '*.bak' -Force
Write-Output ('BAK_LEFT=' + (@($left2).Count))

if ($script:bad) { Write-Output 'RESULT: FAILED'; exit 1 }
Write-Output 'RESULT: ALL OK'
