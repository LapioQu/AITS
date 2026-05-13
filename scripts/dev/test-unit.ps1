. "$PSScriptRoot\common.ps1"

$php = Get-PhpExe
$projectRoot = Get-ProjectRoot
$files = Get-ChildItem -Path (Join-Path $projectRoot 'app'), (Join-Path $projectRoot 'public'), (Join-Path $projectRoot 'scripts\dev\php-router.php') -Recurse -Filter *.php -File
foreach ($file in $files) {
    & $php -l $file.FullName
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }
}
Write-Host 'PHP lint passed.'

