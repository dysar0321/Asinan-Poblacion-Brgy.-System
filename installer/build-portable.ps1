# Builds the portable Barangay System package: one folder (and a zip of it)
# that holds the app, PHP, MariaDB and the launcher. Copy it to any 64-bit
# Windows 10/11 PC and double-click START.bat; no XAMPP or other install needed.
#
# Run on any Windows PC with internet access, from the repository root:
#   powershell -ExecutionPolicy Bypass -File installer\build-portable.ps1
#
# Output: dist\BarangaySystem\ and dist\BarangaySystem-portable.zip
#
# The newest PHP 8.3 and MariaDB 11.4 LTS releases are downloaded by default.
# To pin exact files instead, pass -PhpZipUrl and/or -MariaDbZipUrl.

param(
    [string]$PhpBranch     = '8.3',
    [string]$MariaDbBranch = '11.4',
    [string]$PhpZipUrl     = '',
    [string]$MariaDbZipUrl = '',
    [string]$VcRedistUrl   = 'https://aka.ms/vs/17/release/vc_redist.x64.exe',
    [string]$OutDir        = '',
    [switch]$NoZip
)

$ErrorActionPreference = 'Stop'
$ProgressPreference    = 'SilentlyContinue'   # Invoke-WebRequest is very slow with the progress bar
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$RepoRoot = Split-Path -Parent $PSScriptRoot
$AppSrc   = Join-Path $RepoRoot 'barangay-system'
$Launcher = Join-Path $PSScriptRoot 'launcher'
if (-not $OutDir) { $OutDir = Join-Path $RepoRoot 'dist' }
$Cache    = Join-Path $OutDir '_downloads'
$Pkg      = Join-Path $OutDir 'BarangaySystem'

function Step([string]$m) { Write-Host "==> $m" -ForegroundColor Cyan }

function Get-File([string]$url, [string]$dest, [string]$sha256 = '') {
    if (-not (Test-Path $dest)) {
        Write-Host "    downloading $url"
        $tmp = "$dest.part"
        Invoke-WebRequest -Uri $url -OutFile $tmp -UseBasicParsing -UserAgent 'barangay-portable-build'
        Move-Item $tmp $dest -Force
    }
    if ($sha256) {
        $got = (Get-FileHash $dest -Algorithm SHA256).Hash
        if ($got -ne $sha256.ToUpper()) { Remove-Item $dest; throw "Checksum mismatch for $url" }
        Write-Host '    checksum OK'
    }
}

function Expand-Single([string]$zip, [string]$dest) {
    # Extracts a zip and, if it wraps everything in one top folder, flattens it.
    $tmp = "$dest.extract"
    if (Test-Path $tmp) { Remove-Item $tmp -Recurse -Force }
    Expand-Archive -Path $zip -DestinationPath $tmp
    $items = @(Get-ChildItem $tmp)
    $src = if ($items.Count -eq 1 -and $items[0].PSIsContainer) { $items[0].FullName } else { $tmp }
    if (Test-Path $dest) { Remove-Item $dest -Recurse -Force }
    Move-Item $src $dest
    if (Test-Path $tmp) { Remove-Item $tmp -Recurse -Force }
}

if (-not (Test-Path $AppSrc)) { throw "App folder not found: $AppSrc" }
New-Item -ItemType Directory -Force -Path $Cache | Out-Null
if (Test-Path $Pkg) { Remove-Item $Pkg -Recurse -Force }

# -- PHP -----------------------------------------------------------------------
Step "PHP $PhpBranch (Windows, 64-bit, non-thread-safe)"
$phpSha = ''
if (-not $PhpZipUrl) {
    $rel = Invoke-RestMethod -Uri 'https://windows.php.net/downloads/releases/releases.json' -UseBasicParsing
    $branch = $rel.$PhpBranch
    if (-not $branch) { throw "PHP branch $PhpBranch not found on windows.php.net" }
    $build = $branch.PSObject.Properties | Where-Object { $_.Name -match '^nts-vs\d+-x64$' } | Select-Object -First 1
    if (-not $build) { throw "No nts x64 build listed for PHP $PhpBranch" }
    $PhpZipUrl = 'https://windows.php.net/downloads/releases/' + $build.Value.zip.path
    $phpSha    = $build.Value.zip.sha256
    Write-Host "    PHP $($branch.version)"
}
$phpZip = Join-Path $Cache ([IO.Path]::GetFileName($PhpZipUrl))
Get-File $PhpZipUrl $phpZip $phpSha

# -- MariaDB -------------------------------------------------------------------
Step "MariaDB $MariaDbBranch (Windows zip)"
$dbSha = ''
if (-not $MariaDbZipUrl) {
    $api  = Invoke-RestMethod -Uri "https://downloads.mariadb.org/rest-api/mariadb/$MariaDbBranch/latest/" -UseBasicParsing
    $rels = $api.releases.PSObject.Properties | Select-Object -First 1
    $file = $rels.Value.files | Where-Object { $_.file_name -match 'winx64\.zip$' -and $_.file_name -notmatch 'debug' } | Select-Object -First 1
    if (-not $file) { throw "No Windows zip found for MariaDB $MariaDbBranch" }
    $MariaDbZipUrl = $file.file_download_url
    if ($file.checksum -and $file.checksum.sha256sum) { $dbSha = $file.checksum.sha256sum }
    Write-Host "    MariaDB $($rels.Name)"
}
$dbZip = Join-Path $Cache ([IO.Path]::GetFileName(([Uri]$MariaDbZipUrl).AbsolutePath))
Get-File $MariaDbZipUrl $dbZip $dbSha

# -- Visual C++ runtime installer (only used if the target PC lacks it) ----------
Step 'Microsoft Visual C++ runtime installer'
$vc = Join-Path $Cache 'vc_redist.x64.exe'
Get-File $VcRedistUrl $vc

# -- Assemble --------------------------------------------------------------------
Step "Assembling $Pkg"
$sys = Join-Path $Pkg 'system'
New-Item -ItemType Directory -Force -Path $sys | Out-Null

Copy-Item (Join-Path $Launcher '*.bat')        $Pkg
Copy-Item (Join-Path $Launcher 'settings.ini') $Pkg
Copy-Item (Join-Path $Launcher 'READ-ME-FIRST.txt') $Pkg
Copy-Item (Join-Path $Launcher 'system\*')     $sys -Recurse
Copy-Item $vc $sys

Expand-Single $phpZip (Join-Path $sys 'php')
Expand-Single $dbZip  (Join-Path $sys 'mariadb')

# Trim MariaDB: debug symbols, the test suite and headers are not needed to run it.
$db = Join-Path $sys 'mariadb'
foreach ($d in @('mysql-test', 'sql-bench', 'include')) {
    $p = Join-Path $db $d
    if (Test-Path $p) { Remove-Item $p -Recurse -Force }
}
Get-ChildItem $db -Recurse -Include '*.pdb', '*.lib' | Remove-Item -Force
# Trim PHP the same way.
Get-ChildItem (Join-Path $sys 'php') -Recurse -Include '*.pdb' | Remove-Item -Force

# The app itself, without developer-only files.
$app = Join-Path $Pkg 'app'
New-Item -ItemType Directory -Force -Path $app | Out-Null
$skip = @('tests', 'vendor', 'composer.json', 'composer.lock', 'phpunit.xml', 'tailwind.config.js', '.gitignore', '.phpunit.result.cache')
Get-ChildItem $AppSrc -Force | Where-Object { $skip -notcontains $_.Name } | ForEach-Object {
    Copy-Item $_.FullName $app -Recurse -Force
}
# Never ship this machine's config or uploaded photos.
Remove-Item (Join-Path $app 'config\local.php') -ErrorAction SilentlyContinue
$uploads = Join-Path $app 'assets\uploads'
if (Test-Path $uploads) { Get-ChildItem $uploads -Force | Where-Object { $_.Name -ne '.gitkeep' } | Remove-Item -Recurse -Force }
else { New-Item -ItemType Directory -Path $uploads | Out-Null }

$commit = ''
try { $commit = (& git -C $RepoRoot rev-parse --short HEAD 2>$null) } catch { }
Set-Content -Path (Join-Path $Pkg 'VERSION.txt') -Value @(
    "Built:   $(Get-Date -Format 'yyyy-MM-dd HH:mm')",
    "Commit:  $commit",
    "PHP:     $([IO.Path]::GetFileName($PhpZipUrl))",
    "MariaDB: $([IO.Path]::GetFileName($dbZip))"
)

$size = [math]::Round(((Get-ChildItem $Pkg -Recurse | Measure-Object Length -Sum).Sum / 1MB), 1)
Write-Host "    package folder: $size MB"

if (-not $NoZip) {
    Step 'Zipping'
    $zip = Join-Path $OutDir 'BarangaySystem-portable.zip'
    if (Test-Path $zip) { Remove-Item $zip -Force }
    Compress-Archive -Path $Pkg -DestinationPath $zip -CompressionLevel Optimal
    $zsize = [math]::Round(((Get-Item $zip).Length / 1MB), 1)
    Write-Host "    $zip ($zsize MB)"
}

Step 'Done'
