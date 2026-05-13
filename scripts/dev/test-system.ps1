. "$PSScriptRoot\common.ps1"

& "$PSScriptRoot\start-local.ps1" | Out-Null

$root = "http://127.0.0.1:$(Get-WebPort)/"
$loginPage = Invoke-WebRequest -Uri $root -UseBasicParsing
if ($loginPage.StatusCode -ne 200 -or $loginPage.Content -notmatch 'Adaptive ITS Login') {
    throw 'Login page check failed.'
}

$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$student = Invoke-WebRequest -Uri $root -Method Post -WebSession $session -Body @{
    action   = 'login'
    username = 'arsenii.chebakov'
    password = 'Student!123456a'
} -MaximumRedirection 5 -UseBasicParsing
if ($student.Content -notmatch 'OATutor Learning Runtime' -or $student.Content -notmatch 'Adaptive lesson assignment') {
    throw 'Student login flow failed.'
}

$telemetry = Invoke-WebRequest -Uri $root -Method Post -WebSession $session -Body @{
    action           = 'log_oatutor_interaction'
    interaction_type = 'hint_click'
    hash             = '#/system-smoke'
    title            = 'Smoke Check'
    heading          = 'Protocol interaction smoke check'
    label            = 'System smoke event'
    value            = 'hint'
} -UseBasicParsing
if ($telemetry.Content -notmatch '"ok"\s*:\s*true') {
    throw 'OATutor telemetry logging failed.'
}

$teacherSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$teacher = Invoke-WebRequest -Uri ($root + '?view=teacher&tab=overview') -Method Post -WebSession $teacherSession -Body @{
    action   = 'login'
    username = 'teacher.pyf'
    password = 'Teacher!123456a'
} -MaximumRedirection 5 -UseBasicParsing
if ($teacher.Content -notmatch 'Teaching Control Center') {
    throw 'Teacher login flow failed.'
}
if ($teacher.Content -notmatch 'OATutor policy mode' -or $teacher.Content -notmatch 'Student path lock' -or $teacher.Content -notmatch 'OATutor interaction feed') {
    throw 'Teacher OATutor controls are missing.'
}
if ($teacher.Content -notmatch 'System smoke event') {
    throw 'Teacher OATutor interaction feed did not capture telemetry.'
}

$researchSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$research = Invoke-WebRequest -Uri ($root + '?view=research') -Method Post -WebSession $researchSession -Body @{
    action   = 'login'
    username = 'research.pyf'
    password = 'Research!123456a'
} -MaximumRedirection 5 -UseBasicParsing
if ($research.Content -notmatch 'Research Lab') {
    throw 'Researcher login flow failed.'
}

Write-Host 'System smoke checks passed.'
