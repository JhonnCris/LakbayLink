<#
.SYNOPSIS
    Interactively configures LakbayLink's local `.env` for PostgreSQL 18 without exposing passwords in chat or logs.
#>
$ErrorActionPreference = 'Stop'

$envPath = Join-Path (Split-Path -Parent $PSScriptRoot) '.env'
if (-not (Test-Path $envPath)) {
    throw "Missing .env file at $envPath"
}

$psql = 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
$securePw = Read-Host -Prompt 'Enter password for PostgreSQL role lakbaylink_role' -AsSecureString
$bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePw)

try {
    $plainPw = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)

    # Test connectivity to both lakbaylink_dev and lakbaylink_test before editing .env
    $env:PGPASSWORD = $plainPw
    foreach ($db in @('lakbaylink_dev', 'lakbaylink_test')) {
        $check = & $psql -U lakbaylink_role -h 127.0.0.1 -p 5432 -d $db -tAc 'SELECT current_database();'
        if ($LASTEXITCODE -ne 0) {
            throw "Failed to connect to database '$db' as 'lakbaylink_role'. Ensure role & databases exist first."
        }
        Write-Host "Verified connectivity to: $($check.Trim())" -ForegroundColor Green
    }

    # Safely update .env DB_* lines (backup first, git-ignored)
    $bakPath = "$envPath.bak.sqlite"
    if (-not (Test-Path $bakPath)) {
        Copy-Item $envPath $bakPath -Force
    }

    $lines = Get-Content $envPath | Where-Object {
        $_ -notmatch '^\s*#?\s*DB_(CONNECTION|HOST|PORT|DATABASE|USERNAME|PASSWORD)='
    }
    $escapedPw = $plainPw -replace '"', '\"'
    $dbBlock = @(
        'DB_CONNECTION=pgsql',
        'DB_HOST=127.0.0.1',
        'DB_PORT=5432',
        'DB_DATABASE=lakbaylink_dev',
        'DB_USERNAME=lakbaylink_role',
        "DB_PASSWORD=`"$escapedPw`""
    )
    Set-Content -Path $envPath -Value ($lines + $dbBlock)
    Write-Host "`nUpdated .env for PostgreSQL 18 (backup saved to .env.bak.sqlite)." -ForegroundColor Green
    Write-Host "You can now return to chat and reply: done" -ForegroundColor Cyan
}
finally {
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    if ($bstr -ne [IntPtr]::Zero) {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    }
    $plainPw = $null
}
