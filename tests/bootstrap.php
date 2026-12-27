<?php
declare(strict_types=1);

$url = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL');
$parts = $url ? parse_url($url) : [];
$testDb = $url
    ? ($parts['host'] ?? '') === '127.0.0.1' && preg_match('~^/audit_[a-z0-9_]+$~D', $parts['path'] ?? '')
    : (bool)getenv('TRACELAB_SQLITE_PATH');
if (getenv('APP_ENV') !== 'test' || getenv('VERCEL') || !$testDb) {
    throw new RuntimeException('Requires a disposable test database.');
}
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Tracelabs\\')) {
        require dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 10)) . '.php';
    }
});

function verify(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException("FAIL $label");
    }
    echo "OK $label\n";
}

function workspace(): int
{
    $user = \Tracelabs\Models\User::create([
        'name' => 'Synthetic QA', 'role' => 'Lead Examiner', 'password' => bin2hex(random_bytes(20)),
        'email' => bin2hex(random_bytes(12)) . '@example.test',
    ]);
    return \Tracelabs\Models\Investigation::create(['user_id' => $user, 'title' => 'Synthetic QA']);
}

function ingest(int $id, string $bytes, string $name = 'test.csv'): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'qa');
    try {
        file_put_contents($tmp, $bytes);
        return \Tracelabs\Services\LogNormalizer::process($id, $tmp, $name);
    } finally {
        unlink($tmp);
    }
}
