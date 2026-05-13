. "$PSScriptRoot\common.ps1"

$pidPath = Get-PidPath
if (Test-Path $pidPath) {
    $targetPid = [int](Get-Content $pidPath)
    $process = Get-Process -Id $targetPid -ErrorAction SilentlyContinue
    if ($process) {
        Stop-Process -Id $targetPid -Force
    }
    Remove-Item $pidPath -Force -ErrorAction SilentlyContinue
}

Write-Host 'Adaptive ITS Product Core stopped.'
