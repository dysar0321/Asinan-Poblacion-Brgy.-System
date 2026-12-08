# Barangay System portable launcher.
#
# Runs entirely from the folder it lives in: a bundled MariaDB server and the
# PHP built-in web server. Nothing is installed into Windows except, once, the
# Microsoft Visual C++ runtime if the PC does not already have it.
#
# Called by START.bat, STOP.bat and IMPORT-BACKUP.bat. Works with the
# Windows PowerShell 5.1 that ships with Windows 10 and 11.

param(
    [ValidateSet('start', 'stop', 'import', 'status')]
    [string]$Action = 'start',
    [string]$File,
    [switch]$NoBrowser,
    [switch]$NoShortcut,
    [switch]$Yes
)

$ErrorActionPreference = 'Stop'
$ProgressPreference    = 'SilentlyContinue'

# -- Paths --------------------------------------------------------------------
$SysDir   = $PSScriptRoot
$Root     = Split-Path -Parent $SysDir
$PhpDir   = Join-Path $SysDir 'php'
$DbDir    = Join-Path $SysDir 'mariadb'
$AppDir   = Join-Path $Root 'app'
$DataDir  = Join-Path $Root 'data'
$DbData   = Join-Path $DataDir 'mysql'
$LogDir   = Join-Path $DataDir 'logs'
$RunDir   = Join-Path $DataDir 'run'
$TmpDir   = Join-Path $DataDir 'tmp'
$SessDir  = Join-Path $DataDir 'sessions'
$BakDir   = Join-Path $DataDir 'backups'
$Secrets  = Join-Path $DataDir 'secrets.ini'
$Marker   = Join-Path $DataDir 'schema-loaded.txt'
$Settings = Join-Path $Root 'settings.ini'

function Say([string]$msg)  { Write-Host "  $msg" }
function Ok([string]$msg)   { Write-Host "  [OK] $msg" -ForegroundColor Green }
function Warn([string]$msg) { Write-Host "  [!]  $msg" -ForegroundColor Yellow }
function Fail([string]$msg) { Write-Host ""; Write-Host "  [X]  $msg" -ForegroundColor Red; exit 1 }

function Fwd([string]$p) { return $p -replace '\\', '/' }

function Find-Exe([string]$dir, [string[]]$names) {
    foreach ($n in $names) {
        $p = Join-Path $dir $n
        if (Test-Path $p) { return $p }
    }
    Fail "Missing program in ${dir}: $($names -join ' / '). The package looks incomplete; copy it again."
}

function Invoke-Native([string]$exe, [string[]]$argList) {
    # Windows PowerShell 5.1 turns any stderr line into a terminating error when
    # ErrorActionPreference is Stop, so native tools run with Continue here.
    $old = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $out = & $exe @argList 2>&1 | ForEach-Object { "$_" }
        return [pscustomobject]@{ Code = $LASTEXITCODE; Output = ($out -join "`n") }
    } finally { $ErrorActionPreference = $old }
}

function Read-KeyValueFile([string]$path) {
    $map = @{}
    if (Test-Path $path) {
        foreach ($line in Get-Content $path) {
            $t = $line.Trim()
            if ($t -eq '' -or $t.StartsWith('#') -or $t.StartsWith(';') -or $t.StartsWith('[')) { continue }
            $i = $t.IndexOf('=')
            if ($i -gt 0) { $map[$t.Substring(0, $i).Trim().ToUpper()] = $t.Substring($i + 1).Trim() }
        }
    }
    return $map
}

function Test-Port([int]$port) {
    $c = New-Object System.Net.Sockets.TcpClient
    try {
        $iar = $c.BeginConnect('127.0.0.1', $port, $null, $null)
        if (-not $iar.AsyncWaitHandle.WaitOne(500)) { return $false }
        $c.EndConnect($iar)
        return $true
    } catch { return $false } finally { $c.Close() }
}

function New-Password {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'.ToCharArray()
    $rng   = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $bytes = New-Object byte[] 24
    $rng.GetBytes($bytes)
    return -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

function Get-OurProcess([string]$dir, [string[]]$names) {
    Get-Process -Name $names -ErrorAction SilentlyContinue |
        Where-Object { $_.Path -and $_.Path.StartsWith($dir, [StringComparison]::OrdinalIgnoreCase) }
}

# -- Settings -----------------------------------------------------------------
$cfg       = Read-KeyValueFile $Settings
$WebPort   = if ($cfg['WEB_PORT']) { [int]$cfg['WEB_PORT'] } else { 8080 }
$DbPort    = if ($cfg['DB_PORT'])  { [int]$cfg['DB_PORT'] }  else { 3307 }
$AllowLan  = ($cfg['ALLOW_LAN'] -match '^(yes|true|1)$')
$OpenBrow  = -not $NoBrowser -and ($cfg['OPEN_BROWSER'] -notmatch '^(no|false|0)$')
$Shortcut  = -not $NoShortcut -and ($cfg['DESKTOP_SHORTCUT'] -notmatch '^(no|false|0)$')
$Url       = "http://localhost:$WebPort/"

$Php    = Join-Path $PhpDir 'php.exe'
$DbBin  = Join-Path $DbDir 'bin'

# -- Visual C++ runtime (needed by PHP and MariaDB) ---------------------------
function Ensure-VcRuntime {
    $sys = Join-Path $env:SystemRoot 'System32'
    if ((Test-Path (Join-Path $sys 'vcruntime140.dll')) -and (Test-Path (Join-Path $sys 'vcruntime140_1.dll'))) { return }
    $redist = Join-Path $SysDir 'vc_redist.x64.exe'
    if (-not (Test-Path $redist)) { Fail 'The Microsoft Visual C++ runtime is missing and vc_redist.x64.exe is not in the package.' }
    Say 'Installing the Microsoft Visual C++ runtime (one time only, Windows may ask for permission)...'
    $p = Start-Process -FilePath $redist -ArgumentList '/install', '/passive', '/norestart' -Wait -PassThru
    if (@(0, 1638, 3010) -notcontains $p.ExitCode) { Fail "Visual C++ runtime install failed (code $($p.ExitCode))." }
    Ok 'Visual C++ runtime installed'
}

# -- Database -----------------------------------------------------------------
function Get-Secrets {
    $s = Read-KeyValueFile $Secrets
    if (-not $s['ROOT_PASSWORD']) { return $null }
    return $s
}

function Set-DbPassword {
    # Passed through the environment so it never appears on a command line.
    $s = Get-Secrets
    if ($s) { $env:MYSQL_PWD = $s['ROOT_PASSWORD'] }
}

function Invoke-Db([string]$sql, [string]$database = '') {
    $client  = Find-Exe $DbBin @('mariadb.exe', 'mysql.exe')
    $cliArgs = @('--no-defaults', '-uroot', '-h127.0.0.1', "-P$DbPort", '--default-character-set=utf8mb4')
    if ($database) { $cliArgs += $database }
    $cliArgs += @('-e', $sql)
    Set-DbPassword
    $r = Invoke-Native $client $cliArgs
    if ($r.Code -ne 0) { throw "Database command failed: $($r.Output)" }
    return $r.Output
}

function Start-Db {
    $running = Get-OurProcess $DbDir @('mariadbd', 'mysqld')
    if ($running) { Ok 'Database already running'; return }
    if (Test-Port $DbPort) { Fail "Port $DbPort is already used by another program (maybe XAMPP). Change DB_PORT in settings.ini." }

    $server = Find-Exe $DbBin @('mariadbd.exe', 'mysqld.exe')

    if (-not (Test-Path (Join-Path $DbData 'mysql'))) {
        Say 'First run: creating the database files...'
        $pw = New-Password
        $install = Find-Exe $DbBin @('mariadb-install-db.exe', 'mysql_install_db.exe')
        if (Test-Path $DbData) { Remove-Item $DbData -Recurse -Force }
        $r = Invoke-Native $install @("--datadir=$DbData", "--password=$pw", "--port=$DbPort")
        if ($r.Code -ne 0) { Fail "Could not create the database: $($r.Output)" }
        # The generated my.ini holds an absolute path; we pass every option ourselves instead.
        Remove-Item (Join-Path $DbData 'my.ini') -ErrorAction SilentlyContinue
        Set-Content -Path $Secrets -Encoding ASCII -Value @(
            '# Generated on first run. Keep this file private.',
            "ROOT_PASSWORD=$pw",
            "APP_PASSWORD=$(New-Password)"
        )
        Ok 'Database files created'
    }

    $dbArgs = @(
        '--no-defaults',
        "--datadir=`"$DbData`"",
        "--port=$DbPort",
        '--bind-address=127.0.0.1',
        '--character-set-server=utf8mb4',
        '--collation-server=utf8mb4_unicode_ci',
        '--innodb-buffer-pool-size=128M',
        '--max-allowed-packet=64M',
        "--log-error=`"$(Join-Path $LogDir 'mariadb-error.log')`""
    )
    $proc = Start-Process -FilePath $server -ArgumentList $dbArgs -WindowStyle Hidden -PassThru
    Set-Content -Path (Join-Path $RunDir 'mariadb.pid') -Value $proc.Id

    $admin = Find-Exe $DbBin @('mariadb-admin.exe', 'mysqladmin.exe')
    Set-DbPassword
    for ($i = 0; $i -lt 60; $i++) {
        Start-Sleep -Seconds 1
        if ($proc.HasExited) { break }
        if ((Invoke-Native $admin @('--no-defaults', '-uroot', '-h127.0.0.1', "-P$DbPort", 'ping')).Code -eq 0) { Ok "Database started (port $DbPort)"; return }
    }
    $log = Join-Path $LogDir 'mariadb-error.log'
    if (Test-Path $log) { Get-Content $log -Tail 15 | ForEach-Object { Write-Host "    $_" } }
    Fail "The database did not start. See $log"
}

function Initialize-Schema {
    if (Test-Path $Marker) { return }
    Say 'First run: loading the barangay database tables...'
    $schema = Join-Path $AppDir 'sql\schema.sql'
    Invoke-Db "source $(Fwd $schema)" | Out-Null
    $app = (Get-Secrets)['APP_PASSWORD']
    Invoke-Db (@(
        "CREATE USER IF NOT EXISTS 'barangay_app'@'localhost' IDENTIFIED BY '$app';",
        "CREATE USER IF NOT EXISTS 'barangay_app'@'127.0.0.1' IDENTIFIED BY '$app';",
        "GRANT ALL PRIVILEGES ON barangay_db.* TO 'barangay_app'@'localhost';",
        "GRANT ALL PRIVILEGES ON barangay_db.* TO 'barangay_app'@'127.0.0.1';",
        'FLUSH PRIVILEGES;'
    ) -join ' ') | Out-Null
    Set-Content -Path $Marker -Value "Schema loaded $(Get-Date -Format s)"
    Ok 'Database tables created (login: admin / admin123, change it right away)'
}

function Write-AppConfig {
    $app = (Get-Secrets)['APP_PASSWORD']
    $php = @(
        '<?php',
        '// Generated by the portable launcher on every start. Do not edit; change settings.ini instead.',
        "define('DB_HOST', '127.0.0.1');",
        "define('DB_PORT', '$DbPort');",
        "define('DB_NAME', 'barangay_db');",
        "define('DB_USER', 'barangay_app');",
        "define('DB_PASS', '$app');"
    )
    [System.IO.File]::WriteAllLines((Join-Path $AppDir 'config\local.php'), $php)
}

function Stop-Db {
    $procs = Get-OurProcess $DbDir @('mariadbd', 'mysqld')
    if (-not $procs) { return }
    if (Get-Secrets) {
        Set-DbPassword
        $admin = Find-Exe $DbBin @('mariadb-admin.exe', 'mysqladmin.exe')
        Invoke-Native $admin @('--no-defaults', '-uroot', '-h127.0.0.1', "-P$DbPort", 'shutdown') | Out-Null
        for ($i = 0; $i -lt 30 -and (Get-OurProcess $DbDir @('mariadbd', 'mysqld')); $i++) { Start-Sleep -Seconds 1 }
    }
    $left = Get-OurProcess $DbDir @('mariadbd', 'mysqld')
    if ($left) { Warn 'Database did not stop cleanly; forcing it.'; $left | Stop-Process -Force }
    Ok 'Database stopped'
}

# -- Web server ---------------------------------------------------------------
function Write-PhpIni {
    $tpl = Get-Content (Join-Path $SysDir 'php.ini.template') -Raw
    $ini = $tpl.Replace('{{EXT_DIR}}', (Fwd (Join-Path $PhpDir 'ext'))).
                Replace('{{TMP_DIR}}', (Fwd $TmpDir)).
                Replace('{{SESSION_DIR}}', (Fwd $SessDir)).
                Replace('{{LOG_DIR}}', (Fwd $LogDir))
    $path = Join-Path $RunDir 'php.ini'
    [System.IO.File]::WriteAllText($path, $ini)
    return $path
}

function Start-Web {
    if (Get-OurProcess $PhpDir @('php')) { Ok 'Web server already running'; return }
    if (Test-Port $WebPort) { Fail "Port $WebPort is already used by another program. Change WEB_PORT in settings.ini." }
    $ini    = Write-PhpIni
    $router = Join-Path $SysDir 'router.php'
    $bind   = if ($AllowLan) { '0.0.0.0' } else { '127.0.0.1' }
    $webArgs = @('-c', "`"$ini`"", '-S', "${bind}:$WebPort", '-t', "`"$AppDir`"", "`"$router`"")
    $proc = Start-Process -FilePath $Php -ArgumentList $webArgs -WorkingDirectory $AppDir -WindowStyle Hidden -PassThru
    Set-Content -Path (Join-Path $RunDir 'php.pid') -Value $proc.Id
    for ($i = 0; $i -lt 20; $i++) {
        Start-Sleep -Milliseconds 500
        if ($proc.HasExited) { break }
        if (Test-Port $WebPort) {
            Ok "Web server started ($Url)"
            if ($AllowLan) { Say "Other PCs on the network can open http://<this-PC's-IP>:$WebPort/" }
            return
        }
    }
    Fail "The web server did not start. Check $(Join-Path $LogDir 'php-error.log')"
}

function Stop-Web {
    $procs = Get-OurProcess $PhpDir @('php')
    if ($procs) { $procs | Stop-Process -Force; Ok 'Web server stopped' }
}

function New-DesktopShortcut {
    try {
        $desk = [Environment]::GetFolderPath('Desktop')
        $sh   = New-Object -ComObject WScript.Shell
        $lnk  = $sh.CreateShortcut((Join-Path $desk 'Barangay System.lnk'))
        $lnk.TargetPath       = Join-Path $Root 'START.bat'
        $lnk.WorkingDirectory = $Root
        $lnk.IconLocation     = "$env:SystemRoot\System32\shell32.dll,13"
        $lnk.Description      = 'Start the Barangay Resident Information System'
        $lnk.Save()
    } catch { Warn "Could not create the desktop shortcut: $($_.Exception.Message)" }
}

function Ensure-Dirs {
    foreach ($d in @($DataDir, $LogDir, $RunDir, $TmpDir, $SessDir, $BakDir, (Join-Path $AppDir 'assets\uploads'))) {
        if (-not (Test-Path $d)) { New-Item -ItemType Directory -Path $d | Out-Null }
    }
}

# -- Actions ------------------------------------------------------------------
Write-Host ''
Write-Host '  Barangay Resident Information System' -ForegroundColor Cyan
Write-Host ''

if (-not (Test-Path $AppDir) -or -not (Test-Path $Php)) { Fail 'This folder is incomplete. Copy the whole BarangaySystem folder again.' }
if ($Root -match '[^\x20-\x7E]') { Warn 'The folder path has special characters. If something fails, move the folder to C:\BarangaySystem.' }

switch ($Action) {
    'start' {
        Ensure-Dirs
        Ensure-VcRuntime
        Start-Db
        Initialize-Schema
        Write-AppConfig
        Start-Web
        if ($Shortcut) { New-DesktopShortcut }
        if ($OpenBrow) { Start-Process $Url }
        Write-Host ''
        Say "The system is running at $Url"
        Say 'It keeps running after this window closes. Use STOP.bat before shutting down or copying the folder.'
    }
    'stop' {
        Stop-Web
        Stop-Db
        Say 'Everything is stopped. It is now safe to copy or back up this folder.'
    }
    'status' {
        $db  = [bool](Get-OurProcess $DbDir @('mariadbd', 'mysqld'))
        $web = [bool](Get-OurProcess $PhpDir @('php'))
        Say "Database:   $(if ($db) { 'running' } else { 'stopped' })"
        Say "Web server: $(if ($web) { "running at $Url" } else { 'stopped' })"
    }
    'import' {
        if (-not $File) { Fail 'Drag a .sql backup file onto IMPORT-BACKUP.bat to import it.' }
        $File = (Resolve-Path $File).Path
        Ensure-Dirs
        Ensure-VcRuntime
        Start-Db
        Initialize-Schema
        if (-not $Yes) {
            Warn "This REPLACES the current records with the backup: $File"
            $ans = Read-Host '  Type YES to continue'
            if ($ans -cne 'YES') { Say 'Cancelled. Nothing was changed.'; exit 0 }
        }
        $dump = Find-Exe $DbBin @('mariadb-dump.exe', 'mysqldump.exe')
        $safety = Join-Path $BakDir "before-import-$(Get-Date -Format yyyyMMdd-HHmmss).sql"
        Set-DbPassword
        $r = Invoke-Native $dump @('--no-defaults', '-uroot', '-h127.0.0.1', "-P$DbPort", '--default-character-set=utf8mb4', '--routines', "--result-file=$safety", 'barangay_db')
        if ($r.Code -eq 0) { Ok "Saved a copy of the current data to $safety" } else { Fail 'Could not save a safety copy of the current data, so nothing was imported.' }
        try {
            Invoke-Db "source $(Fwd $File)" 'barangay_db' | Out-Null
        } catch { Fail "Import failed: $($_.Exception.Message)`n  Your previous data is saved in $safety" }
        Ok 'Backup imported'
        Say 'Remember to also copy the old assets\uploads folder (photos, logo, seal, signatures) into app\assets\uploads.'
    }
}

exit 0
