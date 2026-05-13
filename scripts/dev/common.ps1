Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Get-ProjectRoot {
    return (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
}

function Get-PhpExe {
    $command = Get-Command php -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }

    $package = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages" -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -like 'PHP.PHP.8.3*' -or $_.Name -like 'PHP.PHP.8.4*' } |
        Sort-Object Name -Descending |
        Select-Object -First 1

    if (-not $package) {
        throw 'PHP 8.3+ was not found.'
    }

    return (Join-Path $package.FullName 'php.exe')
}

function Get-WebPort {
    return 8181
}

function Get-PidPath {
    return Join-Path (Get-ProjectRoot) 'var\pids\php-server.pid'
}

function Get-StdOutLog {
    return Join-Path (Get-ProjectRoot) 'var\logs\php-server.log'
}

function Get-StdErrLog {
    return Join-Path (Get-ProjectRoot) 'var\logs\php-server-error.log'
}

function Sync-OATutorRuntime {
    $projectRoot = Get-ProjectRoot
    $source = Join-Path $projectRoot 'vendor\OATutor-gh-pages'
    $target = Join-Path $projectRoot 'public\OATutor'
    $bridgeSource = Join-Path $projectRoot 'app\support\oatutor-bridge.js'
    $bridgeTarget = Join-Path $target 'aits-bridge.js'
    $indexPath = Join-Path $target 'index.html'

    if (-not (Test-Path $source)) {
        throw "OATutor upstream runtime was not found at $source"
    }

    if (-not (Test-Path $target)) {
        New-Item -ItemType Directory -Path $target -Force | Out-Null
    }

    & robocopy $source $target /MIR /XD .git /NFL /NDL /NJH /NJS /NP | Out-Null
    if ($LASTEXITCODE -gt 7) {
        throw "Failed to sync OATutor runtime. Robocopy exit code: $LASTEXITCODE"
    }

    Copy-Item $bridgeSource $bridgeTarget -Force

    $index = Get-Content $indexPath -Raw
    if ($index -notmatch 'aits-bridge\.js') {
        $index = $index -replace '</body>', '<script src="/OATutor/aits-bridge.js"></script></body>'
        Set-Content -Path $indexPath -Value $index -Encoding utf8
    }
}
