<#
.SYNOPSIS
    Read-only diagnostic script for MonsterASP PostgreSQL 18 (`db90416`).
    - Prompts interactively for the password (hidden input).
    - NEVER modifies persistent data or runs migrate:fresh.
    - Checks TLS via BOTH native psql (`PGSSLMODE=require`) and Laravel PDO.
    - Inspects partial migration state, privileges, search_path, and captures the exact first SQL error (rolled back!).
#>
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot

$psql = 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
$securePw = Read-Host -Prompt 'Enter password for MonsterASP PostgreSQL user db90416' -AsSecureString
$bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePw)

try {
    $plainPw = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)

    $env:APP_ENV = 'production'
    $env:DB_CONNECTION = 'pgsql'
    $env:DB_HOST = 'db90416.public.databaseasp.net'
    $env:DB_PORT = '5432'
    $env:DB_DATABASE = 'db90416'
    $env:DB_USERNAME = 'db90416'
    $env:DB_PASSWORD = $plainPw
    $env:DB_SSLMODE = 'require'
    $env:PGPASSWORD = $plainPw
    $env:PGSSLMODE = 'require'

    Write-Host "`n[1/2] Native psql TLS check (PGSSLMODE=require)..." -ForegroundColor Cyan
    & $psql -h db90416.public.databaseasp.net -p 5432 -U db90416 -d db90416 -c "SELECT current_database(), current_user, current_schemas(true), inet_server_addr(), pg_stat_ssl.ssl, pg_stat_ssl.version, pg_stat_ssl.cipher FROM pg_stat_ssl WHERE pid = pg_backend_pid();"

    Write-Host "`n[2/2] Laravel PDO read-only inspection & rolled-back DDL error probe..." -ForegroundColor Cyan
    $diagPhp = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$pdoCfg = config('database.connections.pgsql');
$ssl = DB::selectOne("SELECT ssl, version AS tls_version, cipher FROM pg_stat_ssl WHERE pid = pg_backend_pid()");
$tables = DB::select("SELECT schemaname, tablename FROM pg_tables WHERE schemaname NOT IN ('pg_catalog','information_schema') ORDER BY schemaname, tablename");
$migrations = [];
try {
    $migrations = DB::table('migrations')->get()->toArray();
} catch (\Throwable $e) {
    $migrations = ['error' => $e->getMessage()];
}
$privs = DB::selectOne("
    SELECT current_schema() AS current_schema,
           current_schemas(true) AS search_path,
           has_schema_privilege(current_user, 'public', 'CREATE') AS can_create_public,
           has_schema_privilege(current_user, 'public', 'USAGE') AS can_use_public,
           (SELECT rolsuper FROM pg_roles WHERE rolname = current_user) AS is_super
");
$schemas = DB::select("SELECT schema_name, schema_owner FROM information_schema.schemata WHERE schema_name NOT LIKE 'pg_%' AND schema_name <> 'information_schema' ORDER BY schema_name");

// Replicate exact users table DDL inside a rolled-back transaction to reveal the FIRST error
$ddlProbe = ['status' => 'ok', 'steps' => []];
try {
    DB::beginTransaction();
    DB::statement('CREATE TABLE "_ll_diag_users" ("id" bigserial not null primary key, "name" varchar(255) not null, "email" varchar(255) not null, "email_verified_at" timestamp(0) without time zone null, "password" varchar(255) not null, "remember_token" varchar(100) null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null)');
    $ddlProbe['steps'][] = 'create_table: ok';
    DB::statement('ALTER TABLE "_ll_diag_users" ADD CONSTRAINT "_ll_diag_users_email_unique" UNIQUE ("email")');
    $ddlProbe['steps'][] = 'add_unique: ok';
    DB::rollBack();
} catch (\Throwable $e) {
    $ddlProbe['status'] = 'failed';
    $ddlProbe['error_code'] = $e->getCode();
    $ddlProbe['error_message'] = $e->getMessage();
    try { DB::rollBack(); } catch (\Throwable) {}
}

echo json_encode([
    'configured_sslmode' => $pdoCfg['sslmode'] ?? null,
    'config_cached' => is_file(base_path('bootstrap/cache/config.php')),
    'pg_stat_ssl' => $ssl,
    'schemas' => $schemas,
    'privileges' => $privs,
    'existing_tables' => $tables,
    'migrations_table_rows' => $migrations,
    'ddl_probe_rolled_back' => $ddlProbe,
], JSON_PRETTY_PRINT) . PHP_EOL;
'@
    $tmpDiag = Join-Path $projectRoot 'storage/app/_m_diag.php'
    Set-Content -Path $tmpDiag -Value $diagPhp -Encoding UTF8
    php $tmpDiag
}
finally {
    Remove-Item (Join-Path $projectRoot 'storage/app/_m_diag.php') -ErrorAction SilentlyContinue
    foreach ($v in @('APP_ENV','DB_CONNECTION','DB_HOST','DB_PORT','DB_DATABASE','DB_USERNAME','DB_PASSWORD','DB_SSLMODE','PGPASSWORD','PGSSLMODE')) {
        Remove-Item "Env:$v" -ErrorAction SilentlyContinue
    }
    if ($bstr -ne [IntPtr]::Zero) {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    }
    $plainPw = $null
    Pop-Location
}
