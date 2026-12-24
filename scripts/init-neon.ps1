<#
.SYNOPSIS
    Safely initializes LakbayLink's Neon PostgreSQL database (project: gentle-scene-12341909).
    - Prompts interactively for the DIRECT Neon PostgreSQL connection URI (hidden input, never logged or committed).
    - Leaves your local `.env` (`lakbaylink_dev`) completely untouched.
    - Enforces TLS (fail-closed) before any writes.
    - Runs all 13 migrations non-destructively (never `migrate:fresh`).
    - Seeds production taxonomy (ZERO demo destinations, ZERO test accounts).
    - Idempotently transfers all 67 real Davao/Samal candidates as `draft`.
#>
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot

$secureUrl = Read-Host -Prompt 'Paste your Neon DIRECT connection URI (postgresql://...?sslmode=require)' -AsSecureString
$bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureUrl)

try {
    $plainUrl = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr).Trim()
    if (-not ($plainUrl -match '^postgres(ql)?://')) {
        throw "Invalid PostgreSQL URI. Expected postgresql:// or postgres://"
    }
    if ($plainUrl -match '-pooler\.') {
        Write-Warning "Detected a POOLED Neon endpoint (-pooler). For schema migrations, Neon recommends using the DIRECT endpoint."
    }

    # Ensure sslmode=require is present in URI
    if ($plainUrl -notmatch 'sslmode=') {
        $sep = if ($plainUrl.Contains('?')) { '&' } else { '?' }
        $plainUrl = "${plainUrl}${sep}sslmode=require"
    }

    $env:APP_ENV = 'production'
    $env:DB_CONNECTION = 'pgsql'
    $env:DB_URL = $plainUrl
    $env:DB_SSLMODE = 'require'

    Write-Host "`n[1/4] Verifying Neon TLS connectivity & server version (fail-closed)..." -ForegroundColor Cyan
    $verifyPhp = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$row = DB::selectOne("SELECT current_database() AS db, current_user AS usr, version() AS ver");
$ssl = DB::selectOne("SELECT ssl, version AS tls_version, cipher FROM pg_stat_ssl WHERE pid = pg_backend_pid()");
$sslActive = (bool) ($ssl->ssl ?? false);

echo json_encode([
    'database' => $row->db,
    'user' => $row->usr,
    'server_version' => $row->ver,
    'ssl_active' => $sslActive,
    'tls_version' => $ssl->tls_version ?? null,
    'cipher' => $ssl->cipher ?? null,
], JSON_PRETTY_PRINT) . PHP_EOL;

if (! $sslActive) {
    fwrite(STDERR, "ABORT (fail-closed): TLS is NOT active on this PostgreSQL connection.\n");
    exit(1);
}
'@
    $tmpVerify = Join-Path $projectRoot 'storage/app/_n_verify.php'
    Set-Content -Path $tmpVerify -Value $verifyPhp -Encoding UTF8
    php $tmpVerify
    if ($LASTEXITCODE -ne 0) { throw "Neon TLS preflight failed. No migrations were executed." }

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
    Remove-Item (Join-Path $projectRoot 'storage/app/_n_verify.php') -ErrorAction SilentlyContinue
    Remove-Item (Join-Path $projectRoot 'storage/app/_n_stage.php') -ErrorAction SilentlyContinue
    foreach ($v in @('APP_ENV','DB_CONNECTION','DB_URL','DB_SSLMODE')) {
        Remove-Item "Env:$v" -ErrorAction SilentlyContinue
    }
    if ($bstr -ne [IntPtr]::Zero) {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    }
    $plainUrl = $null
    Pop-Location
}
