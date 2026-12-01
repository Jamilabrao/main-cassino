<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$mode = $argv[1] ?? '';

if ($mode === 'mark-migrations') {
    $batch = (int) DB::table('migrations')->max('batch');
    $batch = max(1, $batch);

    foreach (glob('/var/www/html/database/migrations/*.php') as $file) {
        $name = basename($file, '.php');
        $exists = DB::table('migrations')->where('migration', $name)->exists();
        if (!$exists) {
            DB::table('migrations')->insert([
                'migration' => $name,
                'batch' => $batch,
            ]);
        }
    }

    echo "migrations ok\n";
    exit(0);
}

if ($mode !== 'admin') {
    fwrite(STDERR, "Uso: bootstrap.php mark-migrations|admin\n");
    exit(1);
}

if (DB::table('users')->count() > 0) {
    fwrite(STDERR, "Ja existe usuario. Nenhum dado foi alterado.\n");
    exit(1);
}

$email = trim((string) getenv('ADMIN_EMAIL'));
$password = (string) getenv('ADMIN_PASSWORD');
$name = trim((string) getenv('ADMIN_NAME'));
$siteName = trim((string) getenv('SITE_NAME'));
$siteUrl = rtrim(trim((string) getenv('SITE_URL')), '/');
$tenant = (string) getenv('TENANT_TOKEN');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $siteName === '' || !str_starts_with($siteUrl, 'http') || strlen($tenant) < 16) {
    fwrite(STDERR, "Dados de instalacao incompletos.\n");
    exit(1);
}

DB::table('config')->limit(1)->update([
    'website_name' => $siteName,
    'websiteurl' => $siteUrl,
    'description' => $siteName . ' - cassino online',
    'keywords' => 'cassino, apostas',
    'tenant_id' => Hash::make($tenant),
    'wallet_ggr' => 0,
    'logomarca' => '',
    'favicon' => '',
    'fb_pixel_id' => null,
    'gtm_id' => null,
    'cf_key' => null,
    'cf_secret' => null,
]);

$username = Str::lower(Str::slug(strstr($email, '@', true) ?: 'admin', ''));
if ($username === '') {
    $username = 'admin';
}

$userId = DB::table('users')->insertGetId([
    'name' => $name !== '' ? $name : 'Admin',
    'email' => $email,
    'username' => $username,
    'password' => Hash::make($password),
    'ddi' => '55',
    'birth_date' => '1990-01-01',
    'code' => Str::upper(Str::random(7)),
    'user_demo' => 0,
    'wallet' => 0,
    'wallet_bonus' => 0,
    'rank' => 'user',
    'created_at' => now(),
    'updated_at' => now(),
]);

$roleIds = DB::table('roles')->whereIn('name', ['Admin', 'SuperAdmin', 'Dev'])->pluck('id');
foreach ($roleIds as $roleId) {
    DB::table('model_has_roles')->insert([
        'role_id' => $roleId,
        'model_type' => 'App\\Models\\User',
        'model_id' => $userId,
    ]);
}

echo "admin criado\n";
