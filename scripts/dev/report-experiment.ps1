. "$PSScriptRoot\common.ps1"

$php = Get-PhpExe
$projectRoot = Get-ProjectRoot
& $php (Join-Path $projectRoot 'app\cli\build_reports.php')

