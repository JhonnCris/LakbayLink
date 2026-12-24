<#
.SYNOPSIS
    Safely initializes LakbayLink's Neon PostgreSQL database (project: gentle-scene-12341909).
    - Single hidden prompt for the Neon DIRECT connection URI (never logged or committed).
    - Rejects pooled (`-pooler.`) endpoints for schema migrations.
    - Verifies actual CLIENT-SIDE TLS negotiation via native PostgreSQL 18 `psql \conninfo`
      (distinguishing client-to-Neon-proxy TLS from proxy-to-backend `pg_stat_ssl`).
    - Leaves your local `.env` (`lakbaylink_dev`) completely untouched.
    - Applies all 13 migrations non-destructively (never `migrate:fresh`).
    - Seeds production taxonomy (ZERO demo destinations, ZERO test accounts).
    - Idempotently transfers all 67 real Davao/Samal candidates as `draft`.
#>
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot

$psql = 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
$caBundle = 'C:\xampp\apache\bin\curl-ca-bundle.crt'

$secureUrl = Read-Host -Prompt 'Paste your Neon DIRECT connection URI (postgresql://...)' -AsSecureString
$bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureUrl)

try {
    $plainUrl = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr).Trim()
    if (-not ($plainUrl -match '^postgres(ql)?://')) {
        throw "Invalid PostgreSQL URI. Expected postgresql:// or postgres://"
    }
    if ($plainUrl -match '-pooler\.') {
        throw "ABORT: Detected a pooled Neon endpoint (-pooler). Use the DIRECT endpoint for migrations."
    }

    # Preserve channel_binding=require and enforce sslmode=require minimum
    if ($plainUrl -notmatch 'sslmode=') {
        $sep = if ($plainUrl.Contains('?')) { '&' } else { '?' }
        $plainUrl = "${plainUrl}${sep}sslmode=require"
    }

    # Test strict client-side TLS negotiation using psql \conninfo
    Write-Host "`n[1/4] Verifying client-side TLS negotiation via psql \conninfo (fail-closed)..." -ForegroundColor Cyan
    if (Test-Path $caBundle) {
        $env:PGSSLROOTCERT = $caBundle
    }
    $verifyFullUrl = $plainUrl -replace 'sslmode=[^&]+', 'sslmode=verify-full'
    $conninfoOut = & $psql $verifyFullUrl -v ON_ERROR_STOP=1 -c '\conninfo' 2>&1 | Out-String
    $effectiveSslMode = 'verify-full'

    if ($LASTEXITCODE -ne 0) {
        Write-Warning "verify-full check did not succeed; retrying with explicit sslmode=require (still encrypted TLS, never downgraded to prefer)."
        Remove-Item Env:PGSSLROOTCERT -ErrorAction SilentlyContinue
        $conninfoOut = & $psql $plainUrl -v ON_ERROR_STOP=1 -c '\conninfo' 2>&1 | Out-String
        $effectiveSslMode = 'require'
        if ($LASTEXITCODE -ne 0) {
            throw "ABORT (fail-closed): Client-side TLS connection to Neon failed.`n$conninfoOut"
        }
    }

    $sslConfirmed = ($conninfoOut -match '(?i)SSL connection\s*\(|TLSv1\.')
    Write-Host "Effective sslmode: $effectiveSslMode" -ForegroundColor Green
    Write-Host $conninfoOut.Trim()
    if (-not $sslConfirmed) {
        throw "ABORT (fail-closed): psql \conninfo did not confirm an encrypted SSL/TLS client connection."
    }

    # Pass verified connection settings scoped ONLY to this process (local .env untouched)
    $env:APP_ENV = 'production'
    $env:DB_CONNECTION = 'pgsql'
    $env:DB_URL = if ($effectiveSslMode -eq 'verify-full') { $verifyFullUrl } else { $plainUrl }
    $env:DB_SSLMODE = $effectiveSslMode

    # Supplementary server/backend metadata (pg_stat_ssl reflects proxy->backend leg on Neon)
    $metaPhp = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$row = DB::selectOne("SELECT current_database() AS db, current_user AS usr, version() AS ver");
$ssl = DB::selectOne("SELECT ssl, version AS tls_version, cipher FROM pg_stat_ssl WHERE pid = pg_backend_pid()");
echo json_encode([
    'database' => $row->db,
    'user' => $row->usr,
    'server_version' => $row->ver,
    'backend_pg_stat_ssl_supplementary' => (bool) ($ssl->ssl ?? false),
    'configured_laravel_sslmode' => config('database.connections.pgsql.sslmode'),
], JSON_PRETTY_PRINT) . PHP_EOL;
'@
    $tmpMeta = Join-Path $projectRoot 'storage/app/_n_meta.php'
    Set-Content -Path $tmpMeta -Value $metaPhp -Encoding UTF8
    php $tmpMeta
    if ($LASTEXITCODE -ne 0) { throw "Laravel PDO connection check failed." }

    Write-Host "`n[2/4] Applying all 13 migrations (non-destructive)..." -ForegroundColor Cyan
    php artisan migrate --force
    if ($LASTEXITCODE -ne 0) { throw "Migration failed." }

    Write-Host "`n[3/4] Seeding production taxonomy (ZERO demo destinations, ZERO test users)..." -ForegroundColor Cyan
    php artisan db:seed --class=DatabaseSeeder --force
    if ($LASTEXITCODE -ne 0) { throw "Production taxonomy seeding failed." }

    Write-Host "`n[4/4] Idempotently transferring 67 real Davao/Samal candidates as drafts & verifying Neon monitoring..." -ForegroundColor Cyan
    $stagePhp = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domains\Administration\ResourceMonitoringService;
use App\Domains\Administration\SourceCollectionService;
use App\Domains\Destinations\Models\Destination;
use Illuminate\Support\Facades\DB;

$collector = $app->make(SourceCollectionService::class);
$existingSource = DB::table('information_sources')
    ->where('name', 'LakbayLink Verified Research Batch (Davao & Samal)')
    ->first();

$srcId = $existingSource ? $existingSource->id : DB::table('information_sources')->insertGetId([
    'name' => 'LakbayLink Verified Research Batch (Davao & Samal)',
    'source_type' => 'official_tourism',
    'base_url' => 'https://tourism.davaocity.gov.ph',
    'reliability_tier' => 'authoritative',
    'is_active' => true,
    'created_at' => now(),
    'updated_at' => now(),
]);

$json = file_get_contents(database_path('seeders/data/real_davao_samal_candidates.json'));
$batch = $collector->collect((int) $srcId, $json, 'application/json');

$tables = DB::selectOne("SELECT count(*) AS cnt FROM information_schema.tables WHERE table_schema = 'public'")->cnt;
$migrations = DB::table('migrations')->count();
$fks = DB::selectOne("SELECT count(*) AS cnt FROM information_schema.table_constraints WHERE constraint_type = 'FOREIGN KEY' AND table_schema = 'public'")->cnt;
$uniques = DB::selectOne("SELECT count(*) AS cnt FROM information_schema.table_constraints WHERE constraint_type = 'UNIQUE' AND table_schema = 'public'")->cnt;
$demoCount = Destination::where('is_sample_data', true)->count();
$realDraft = Destination::where('is_sample_data', false)->where('publication_status', 'draft')->count();
$realPub = Destination::where('is_sample_data', false)->where('publication_status', 'published')->count();
$usersCount = DB::table('users')->count();

$monitor = $app->make(ResourceMonitoringService::class);
$overview = $monitor->collectOverview();
$snapCount = $monitor->recordSnapshot();

echo json_encode([
    'tables' => (int) $tables,
    'migrations_applied' => (int) $migrations,
    'foreign_keys' => (int) $fks,
    'unique_constraints' => (int) $uniques,
    'batch_collection' => $batch,
    'demo_destinations' => (int) $demoCount,
    'real_draft_destinations' => (int) $realDraft,
    'real_published_destinations' => (int) $realPub,
    'users_count' => (int) $usersCount,
    'pg_size_mb' => $overview['database']['size_mb'],
    'neon_storage_allowance_mb' => 1024,
    'neon_storage_utilization_pct' => $overview['database']['size_mb'] !== null ? round(($overview['database']['size_mb'] / 1024) * 100, 2) : null,
    'pg_connections' => $overview['database']['connections'],
    'largest_tables_top3' => array_slice($overview['database']['largest_tables'], 0, 3),
    'snapshot_metrics_recorded' => $snapCount,
], JSON_PRETTY_PRINT) . PHP_EOL;
'@
    $tmpStage = Join-Path $projectRoot 'storage/app/_n_stage.php'
    Set-Content -Path $tmpStage -Value $stagePhp -Encoding UTF8
    php $tmpStage
    if ($LASTEXITCODE -ne 0) { throw "Candidate transfer / verification failed." }

    Write-Host "`nNeon PostgreSQL initialization completed cleanly. Local .env untouched." -ForegroundColor Green
}
finally {
    Remove-Item (Join-Path $projectRoot 'storage/app/_n_meta.php') -ErrorAction SilentlyContinue
    Remove-Item (Join-Path $projectRoot 'storage/app/_n_stage.php') -ErrorAction SilentlyContinue
    foreach ($v in @('APP_ENV','DB_CONNECTION','DB_URL','DB_SSLMODE','PGSSLROOTCERT')) {
        Remove-Item "Env:$v" -ErrorAction SilentlyContinue
    }
    if ($bstr -ne [IntPtr]::Zero) {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    }
    $plainUrl = $null
    Pop-Location
}
