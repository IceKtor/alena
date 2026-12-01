param(
    [string]$ProjectRoot = 'C:\OSPanel\home\alena.local',
    [string]$MetadataPath = '',
    [switch]$NoPause
)
$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = [Text.UTF8Encoding]::new($false)
$OutputEncoding = [Console]::OutputEncoding
$exitCode = 0
$log = $null
try {
    $root = (Resolve-Path -LiteralPath $ProjectRoot).Path.TrimEnd('\')
    if (!(Test-Path -LiteralPath (Join-Path $root 'index.php') -PathType Leaf)) { throw 'index.php was not found in the project directory.' }
    $git = (Get-Command git.exe -ErrorAction SilentlyContinue).Source
    if (!$git) { $git = Join-Path $env:ProgramFiles 'Git\cmd\git.exe' }
    if (!(Test-Path -LiteralPath $git)) { throw 'Install Git for Windows first.' }
    if (!$MetadataPath) { $MetadataPath = Join-Path $env:LOCALAPPDATA 'AlenaSync\alena.local.git' }
    $meta = [IO.Path]::GetFullPath($MetadataPath)
    if (Test-Path -LiteralPath (Join-Path $root '.git')) {
        $meta = (& $git -C $root rev-parse --absolute-git-dir | Out-String).Trim()
        if ($LASTEXITCODE) { throw 'Cannot read project Git metadata.' }
    }
    $run = Get-Date -Format 'yyyyMMdd-HHmmss-fff'
    $backup = Join-Path (Split-Path -Parent $meta) ('sync-backups\' + $run)
    New-Item -ItemType Directory -Path $backup -Force | Out-Null
    $log = Join-Path $backup 'sync.log'
    function Say([string]$message) { Write-Host $message; Add-Content -LiteralPath $log -Value $message -Encoding UTF8 }
    function Git {
        $previousPreference = $ErrorActionPreference
        $ErrorActionPreference = 'Continue'
        try {
            $result = & $git "--git-dir=$meta" "--work-tree=$root" @args 2>&1
            $code = $LASTEXITCODE
        } finally { $ErrorActionPreference = $previousPreference }
        foreach ($line in $result) { if ($line -is [Management.Automation.ErrorRecord]) { $line.ToString() } else { [string]$line } }
        if ($code) { throw ('Git command failed (' + $code + '): ' + ($result -join "`n")) }
    }
    if (!(Test-Path -LiteralPath (Join-Path $meta 'HEAD'))) {
        & $git init --bare --initial-branch=development $meta | Out-Null
        if ($LASTEXITCODE) { throw 'Cannot initialise Git metadata.' }
        Git config core.bare false | Out-Null
        Git config core.worktree $root | Out-Null
        Git config core.autocrlf true | Out-Null
        Git remote add origin https://github.com/IceKtor/alena.git | Out-Null
    }
    $origin = (Git config --get remote.origin.url | Out-String).Trim()
    if ($origin -notin @('https://github.com/IceKtor/alena.git','https://github.com/IceKtor/alena','git@github.com:IceKtor/alena.git')) { throw 'Origin must point to IceKtor/alena.' }
    if ((Git symbolic-ref --quiet HEAD | Out-String).Trim() -ne 'refs/heads/development') { throw 'Select development before syncing. Other branches are not changed.' }
    Say 'Fetching development from GitHub...'
    Git fetch --no-tags origin refs/heads/development:refs/remotes/origin/development | ForEach-Object { Say $_ }
    $target = (Git rev-parse refs/remotes/origin/development | Out-String).Trim()
    $head = & $git "--git-dir=$meta" rev-parse --verify --quiet HEAD
    if ($LASTEXITCODE) { $head = '' }
    if ($head) {
        Git merge-base --is-ancestor $head $target | Out-Null
        $changed = @(Git -c core.quotepath=false diff --name-only --no-renames $head $target)
    } else {
        $changed = @(Git -c core.quotepath=false ls-tree -r --name-only $target)
    }
    # Export into a temporary directory, never decode binary files through PowerShell text output.
    $archive = Join-Path $backup 'incoming.zip'
    $stage = Join-Path $backup 'incoming'
    Git archive --format=zip "--output=$archive" $target | Out-Null
    Expand-Archive -LiteralPath $archive -DestinationPath $stage
    $written = [Collections.Generic.List[object]]::new()
    $skipped = [Collections.Generic.List[string]]::new()
    try {
        foreach ($relative in $changed) {
            if (!$relative) { continue }
            $dest = [IO.Path]::GetFullPath((Join-Path $root $relative))
            if (!$dest.StartsWith($root + '\', [StringComparison]::OrdinalIgnoreCase)) { throw "Unsafe path: $relative" }
            # Local settings and user uploads are never deployment targets.
            if ($relative -eq 'server/config.local.php' -or $relative -match '^(\.osp|uploads)/') { continue }
            $incoming = Join-Path $stage $relative
            $exists = Test-Path -LiteralPath $dest -PathType Leaf
            $saved = Join-Path (Join-Path $backup 'before') $relative
            $isDocument = $relative -match '^docs/'
            if ($isDocument -and $exists) {
                # Word may hold the file open. Preserve local document bytes and offer incoming copy.
                $modified = !$head
                if ($head) {
                    & $git "--git-dir=$meta" "--work-tree=$root" diff --quiet --no-textconv --no-ext-diff $head -- $relative
                    $modified = $LASTEXITCODE -ne 0
                }
                if ($modified) { $skipped.Add($relative); Say "Kept local document: $relative (new copy is in $incoming)"; continue }
            }
            try {
                if ($exists) {
                    New-Item -ItemType Directory -Path (Split-Path -Parent $saved) -Force | Out-Null
                    Copy-Item -LiteralPath $dest -Destination $saved
                }
                if (Test-Path -LiteralPath $incoming -PathType Leaf) {
                    New-Item -ItemType Directory -Path (Split-Path -Parent $dest) -Force | Out-Null
                    Copy-Item -LiteralPath $incoming -Destination $dest -Force
                } elseif ($exists) {
                    Remove-Item -LiteralPath $dest -Force
                }
                $written.Add(@{Path=$dest; Existed=$exists; Saved=$saved})
            } catch {
                if ($isDocument) { $skipped.Add($relative); Say "Kept open document: $relative (new copy is in $incoming)"; continue }
                throw
            }
        }
        # Advance only after successful file writes. Skipped documents stay local modifications.
        Git reset --mixed --quiet $target | Out-Null
    } catch {
        for ($i=$written.Count-1; $i -ge 0; $i--) {
            $item=$written[$i]
            if ($item.Existed) { Copy-Item -LiteralPath $item.Saved -Destination $item.Path -Force }
            elseif (Test-Path -LiteralPath $item.Path -PathType Leaf) { Remove-Item -LiteralPath $item.Path -Force }
        }
        throw
    }
    Say "UPDATED: $target"
    Say "Files updated: $($written.Count). Local documents kept: $($skipped.Count)."
    Say "Backup and log: $backup"
    if (Test-Path -LiteralPath (Join-Path $root 'sql/profile-features.sql')) {
        Say 'Database: import sql/profile-features.sql into the EXISTING database in phpMyAdmin (safe to repeat).'
    }
    Say 'Then reload the site with Ctrl+F5.'
} catch {
    $exitCode = 1
    Write-Host ('SYNC FAILED: ' + $_.Exception.Message) -ForegroundColor Red
    if ($log) { Add-Content -LiteralPath $log -Value $_.Exception.ToString() -Encoding UTF8; Write-Host "Log: $log" }
}
if (!$NoPause -and $env:ALENA_SYNC_NO_PAUSE -ne '1') { Read-Host 'Press Enter to close' | Out-Null }
exit $exitCode
