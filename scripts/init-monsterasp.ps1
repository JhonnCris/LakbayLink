<#
.SYNOPSIS
    Safely initializes LakbayLink's MonsterASP PostgreSQL 18 database (`db90416`).
    - Prompts interactively for the password (hidden input, never logged or committed).
    - Leaves your local `.env` (`lakbaylink_dev`) completely untouched.
    - Runs migrations + production taxonomy seed (ZERO demo data, ZERO test accounts).
    - Idempotently stages all 67 real Davao/Samal candidates as `draft`.
    - Never runs `migrate:fresh` or any destructive reset.
#>
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot

$securePw = Read-Host -Prompt 'Enter password for MonsterASP PostgreSQL user db90416' -AsSecureString
$bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePw)

try {
    $plainPw = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)

    # Scoped ONLY to this PowerShell process — local .env is NOT modified
    $env:APP_ENV = 'production'
    $env:DB_CONNECTION = 'pgsql'
    $env:DB_HOST = 'db90416.public.databaseasp.net'
    $env:DB_PORT = '5432'
    $env:DB_DATABASE = 'db90416'
    $env:DB_USERNAME = 'db90416'
    $env:DB_PASSWORD = $plainPw
    $env:DB_SSLMODE = 'require'

    Write-Host "`n[1/4] Verifying remote TLS connectivity & exact target database..." -ForegroundColor Cyan
    $verifyPhp = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$row = DB::selectOne("SELECT current_database() AS db, version() AS ver, current_user AS usr");
if ($row->db !== 'db90416') {
    fwrite(STDERR, "ABORT: Expected database db90416, got {$row->db}\n");
    exit(1);
}
$ssl = DB::selectOne("SELECT ssl, version AS tls_version, cipher FROM pg_stat_ssl WHERE pid = pg_backend_pid()");
echo json_encode([
    'database' => $row->db,
    'user' => $row->usr,
    'server_version' => $row->ver,
    'ssl_active' => (bool) ($ssl->ssl ?? false),
    'tls_version' => $ssl->tls_version ?? null,
    'cipher' => $ssl->cipher ?? null,
], JSON_PRETTY_PRINT) . PHP_EOL;
'@
    $tmpVerify = Join-Path $projectRoot 'storage/app/_m_verify.php'
    Set-Content -Path $tmpVerify -Value $verifyPhp -Encoding UTF8
    php $tmpVerify
    if ($LASTEXITCODE -ne 0) { throw "Remote database verification failed." }

    Write-Host "`n[2/4] Applying all migrations (non-destructive)..." -ForegroundColor Cyan
    php artisan migrate --force
    if ($LASTEXITCODE -ne 0) { throw "Migration failed." }

    Write-Host "`n[3/4] Seeding production taxonomy (ZERO demo destinations, ZERO test users)..." -ForegroundColor Cyan
    php artisan db:seed --class=DatabaseSeeder --force
    if ($LASTEXITCODE -ne 0) { throw "Production taxonomy seeding failed." }

    Write-Host "`n[4/4] Idempotently transferring 67 real Davao/Samal candidates as drafts & verifying monitoring..." -ForegroundColor Cyan
    $stagePhp = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domains\Administration\ResourceMonitoringService;
use App\Domains\Administration\SourceCollectionService;
use App\Domains\Destinations\Models\Destination;
use Illuminate\Support\Facades\DB;

$dbName = DB::selectOne('SELECT current_database() AS db')->db;
if ($dbName !== 'db90416') {
    fwrite(STDERR, "ABORT: Unexpected target database {$dbName}\n");
    exit(1);
}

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
    'database' => $dbName,
    'tables' => (int) $tables,
    'migrations_applied' => (int) $migrations,
    'batch_collection' => $batch,
    'demo_destinations' => (int) $demoCount,
    'real_draft_destinations' => (int) $realDraft,
    'real_published_destinations' => (int) $realPub,
    'users_count' => (int) $usersCount,
    'pg_size_mb' => $overview['database']['size_mb'],
    'pg_allowance_mb' => 1024,
    'pg_utilization_pct' => $overview['database']['size_mb'] !== null ? round(($overview['database']['size_mb'] / 1024) * 100, 2) : null,
    'pg_connections' => $overview['database']['connections'],
    'largest_tables_top3' => array_slice($overview['database']['largest_tables'], 0, 3),
    'snapshot_metrics_recorded' => $snapCount,
], JSON_PRETTY_PRINT) . PHP_EOL;
'@
    $tmpStage = Join-Path $projectRoot 'storage/app/_m_stage.php'
    Set-Content -Path $tmpStage -Value $stagePhp -Encoding UTF8
    php $tmpStage
    if ($LASTEXITCODE -ne 0) { throw "Candidate transfer / verification failed." }

    Write-Host "`nMonsterASP db90416 initialization completed cleanly. Local .env untouched." -ForegroundColor Green
}
finally {
    Remove-Item (Join-Path $projectRoot 'storage/app/_m_verify.php') -ErrorAction SilentlyContinue
    Remove-Item (Join-Path $projectRoot 'storage/app/_m_stage.php') -ErrorAction SilentlyContinue
    foreach ($v in @('APP_ENV','DB_CONNECTION','DB_HOST','DB_PORT','DB_DATABASE','DB_USERNAME','DB_PASSWORD','DB_SSLMODE')) {
        Remove-Item "Env:$v" -ErrorAction SilentlyContinue
    }
    if ($bstr -ne [IntPtr]::Zero) {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    }
    $plainPw = $null
    Pop-Location
}
