. "$PSScriptRoot\common.ps1"

$projectRoot = Get-ProjectRoot
$php = Get-PhpExe
$pidPath = Get-PidPath

Sync-OATutorRuntime

if (Test-Path $pidPath) {
    $existingPid = [int](Get-Content $pidPath)
    if (Get-Process -Id $existingPid -ErrorAction SilentlyContinue) {
        Write-Host "Product core is already running on http://127.0.0.1:$(Get-WebPort)"
        exit 0
    }
    Remove-Item $pidPath -Force -ErrorAction SilentlyContinue
}

$args = @(
    '-S', "127.0.0.1:$(Get-WebPort)",
    '-t', (Join-Path $projectRoot 'public'),
    (Join-Path $projectRoot 'scripts\dev\php-router.php')
)

$process = Start-Process -FilePath $php `
    -ArgumentList $args `
    -WorkingDirectory $projectRoot `
    -PassThru `
    -RedirectStandardOutput (Get-StdOutLog) `
    -RedirectStandardError (Get-StdErrLog) `
    -WindowStyle Hidden

$process.Id | Set-Content -Path $pidPath -Encoding ascii

Write-Host "Adaptive ITS Product Core is starting on http://127.0.0.1:$(Get-WebPort)"
Write-Host 'Teacher login: teacher.pyf / Teacher!123456a'
Write-Host 'Student login: arsenii.chebakov / Student!123456a'
