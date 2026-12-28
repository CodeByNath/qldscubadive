<?php

declare(strict_types=1);

// StudioStorageDiagnostic: the storage facts printed in the public CI run
// summary. Proves it writes nothing, always releases its own lock (never the
// store's), says "unknown" instead of guessing, and leaks no path, address,
// database name or error text. The real CLI entry point is run against a stub
// WordPress so its merged output is checked too.

define('DB_NAME', 'secret_database');
define('WP_MEMORY_LIMIT', '128M');
define('WP_MAX_MEMORY_LIMIT', '256M');

function wp_convert_hr_to_bytes(string $value): int
{
    $value = strtolower(trim($value));
    $bytes = (int) $value;
    foreach (['g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10] as $unit => $size) {
        if (str_contains($value, $unit)) {
            return $bytes * $size;
        }
    }
    return $bytes;
}

$__upload = [];
function wp_get_upload_dir(): array { return $GLOBALS['__upload']; }
function wp_upload_dir(): array { throw new RuntimeException('wp_upload_dir() can create directories'); }

final class DiagnosticWpdb
{
    public string $options = 'secret_options';
    public string $last_error = '';
    public bool $suppressed = false;
    public bool $failReads = false;
    public bool $throwWhileHeld = false;
    public string $acquire = '1';
    public ?string $packet = '16777216';
    public string $type = 'longtext';
    /** @var string[] every statement, with its values */
    public array $log = [];
    /** @var array<string, true> */
    public array $locks = [];

    public function suppress_errors(bool $on): bool { [$was, $this->suppressed] = [$this->suppressed, $on]; return $was; }
    public function esc_like(string $text): string { return addcslashes($text, '_%\\'); }
    public function prepare(string $sql, mixed ...$args): string { return vsprintf(str_replace('%s', "'%s'", $sql), $args); }

    private function failed(string $sql): bool
    {
        $this->log[] = $sql;
        if (!$this->suppressed) {
            throw new RuntimeException('a statement ran with error output on');
        }
        $this->last_error = $this->failReads ? 'secret_database is gone' : '';
        return $this->failReads;
    }

    public function get_var(string $sql): ?string
    {
        if ($this->failed($sql)) {
            return null;
        }
        preg_match("/'([^']+)'/", $sql, $name);
        if (str_starts_with($sql, 'SELECT GET_LOCK')) {
            if ($this->acquire === '1') {
                $this->locks[$name[1]] = true;
            }
            return $this->acquire;
        }
        if (str_starts_with($sql, 'SELECT IS_USED_LOCK')) {
            return $this->throwWhileHeld ? throw new RuntimeException('secret') : (isset($this->locks[$name[1]]) ? '1' : null);
        }
        if (str_starts_with($sql, 'SELECT RELEASE_LOCK')) {
            unset($this->locks[$name[1]]);
            return '1';
        }
        return $this->packet;
    }

    public function get_row(string $sql): ?object
    {
        if ($this->failed($sql)) {
            return null;
        }
        return str_starts_with($sql, 'SHOW COLUMNS')
            ? (object) ['Field' => 'option_value', 'Type' => $this->type]
            : (object) ['records' => '3', 'bytes' => '1000'];
    }
}

require_once __DIR__ . '/autoload.php';

use QSD\Platform\Modules\StudioHost\StudioRecordStore;
use QSD\Platform\Modules\StudioHost\StudioStorageDiagnostic;

$failures = [];
function check(bool $condition, string $label, mixed $detail = null): void
{
    global $failures;
    if ($condition) {
        echo "  ok — {$label}\n";
        return;
    }
    $failures[] = $label;
    echo '  FAIL — ' . $label . ($detail !== null ? ': ' . json_encode($detail) : '') . "\n";
}

$MiB  = 1 << 20;
$root = sys_get_temp_dir() . '/secret-path-' . bin2hex(random_bytes(6));
mkdir($root . '/uploads', 0777, true);
$run = static function (array $set = [], ?array $upload = null) use ($root): array {
    $GLOBALS['wpdb'] = new DiagnosticWpdb();
    foreach ($set as $name => $value) {
        $GLOBALS['wpdb']->$name = $value;
    }
    $GLOBALS['__upload'] = $upload ?? ['basedir' => $root . '/uploads', 'baseurl' => 'https://secret.example/uploads'];
    return StudioStorageDiagnostic::report(8 << 20);
};

echo "1) a healthy server\n";
$report = $run();
check($report['database'] === [
    'packetBytes' => 16 * $MiB, 'largestWriteBytes' => 12 * $MiB + 4096, 'largestWriteFits' => true, 'columnHoldsLargestRow' => true,
    'templateBytesRemaining' => 4 * $MiB - 1000, 'templatesRemaining' => 197, 'diskQuota' => 'unknown',
], 'database figures', $report['database']);
check($report['lock'] === ['acquired' => true, 'heldByThisConnection' => true, 'released' => true, 'excludesOtherSessions' => 'unknown'], 'lock taken, held and released', $report['lock']);
check($report['wordpressMemory'] === ['configuredBytes' => 128 * $MiB, 'configuredAdminBytes' => 256 * $MiB, 'provesWebLimit' => false], 'WordPress limits, marked as no proof of the web limit', $report['wordpressMemory']);
check($report['webMemory'] === 'unknown', 'web memory is unknown');
check($report['pictures'] === ['directoryExists' => false, 'writableByCliUser' => true, 'writableByWebServer' => 'unknown', 'addressIsHttps' => true], 'pictures', $report['pictures']);
check(!is_dir($root . '/uploads/qsd-studio'), 'the picture directory was not created');
check($wpdb->locks === [], 'no lock is left');
check($wpdb->suppressed === false, 'error output is put back as it was');
check(array_filter($wpdb->log, static fn(string $sql): bool => preg_match('/^(SELECT|SHOW) /', $sql) !== 1) === [], 'only SELECT and SHOW statements ran', $wpdb->log);
$storeLock = 'qsd_studio_' . md5(DB_NAME . $wpdb->options);
check(!str_contains(implode("\n", $wpdb->log), "'{$storeLock}'"), 'the store\'s own lock was not touched');
preg_match("/GET_LOCK\('([^']+)', 0\)/", implode("\n", $wpdb->log), $lock);
check(strlen($lock[1] ?? '') > 0 && strlen($lock[1]) <= 64, 'the lock name fits MySQL and does not wait', $lock);

echo "\n2) memory\n";
$needs = 60 * $MiB;
check(StudioStorageDiagnostic::memory('68M', 8 * $MiB)['fullListFitsInCli'] === true, 'exactly enough memory fits');
check(StudioStorageDiagnostic::memory('67M', 8 * $MiB)['fullListFitsInCli'] === false, 'less does not');
$unlimited = StudioStorageDiagnostic::memory('-1', 8 * $MiB);
check([$unlimited['limitBytes'], $unlimited['headroomBytes'], $unlimited['fullListFitsInCli']] === ['unlimited', 'unlimited', true], 'no limit is said to be unlimited', $unlimited);
$blank = StudioStorageDiagnostic::memory('', 8 * $MiB);
check([$blank['limitBytes'], $blank['headroomBytes'], $blank['fullListFitsInCli']] === ['unknown', 'unknown', 'unknown'], 'an unreadable limit is unknown', $blank);
check($blank['fullListNeeds'] === $needs, 'the need is what the list guard asks for');

echo "\n3) limits that are too small, and http\n";
$report = $run(['packet' => (string) $MiB, 'type' => 'text'], ['basedir' => $root . '/uploads', 'baseurl' => 'http://secret.example/uploads']);
check($report['database']['largestWriteFits'] === false && $report['database']['columnHoldsLargestRow'] === false, 'small packet and column are reported', $report['database']);
check($report['pictures']['addressIsHttps'] === false, 'an http address is reported');

echo "\n4) failures say unknown, not a guess\n";
$report = $run(['failReads' => true], []);
check(array_diff_key($report['database'], ['largestWriteBytes' => 1]) === array_fill_keys(['packetBytes', 'largestWriteFits', 'columnHoldsLargestRow', 'templateBytesRemaining', 'templatesRemaining', 'diskQuota'], 'unknown'), 'failed reads', $report['database']);
check(array_unique(array_values($report['lock'])) === ['unknown'], 'failed lock', $report['lock']);
check(array_unique(array_values($report['pictures'])) === ['unknown'], 'missing upload details', $report['pictures']);
check(!str_contains((string) json_encode($report), 'secret'), 'the error text is not reported');
$report = $run(['acquire' => '0']);
check($report['lock']['acquired'] === false && $report['lock']['released'] === 'unknown', 'a lock held elsewhere is not released', $report['lock']);
check(!str_contains(implode("\n", $wpdb->log), 'RELEASE_LOCK'), 'and no release was sent');
$report = $run(['throwWhileHeld' => true]);
check($report['lock'] === 'unknown' && $wpdb->locks === [], 'an exception while holding the lock still releases it', $report['lock']);

echo "\n5) the store's own limits are counted the way the store counts them\n";
$statement = implode("\n", $wpdb->log);
$source = (string) file_get_contents((new ReflectionClass(StudioRecordStore::class))->getFileName());
preg_match("/const TOMBSTONE = '([^']+)'/", $source, $tombstone);
check(isset($tombstone[1]) && str_contains($statement, $wpdb->esc_like($tombstone[1])), 'the deleted-template pattern matches the store');

echo "\n6) the command-line entry point\n";
$plugin = $root . '/wp-content/plugins/qsd-platform/app/cli';
mkdir($plugin, 0777, true);
copy(__DIR__ . '/../app/cli/studio-staging-diagnostic.php', $plugin . '/studio-staging-diagnostic.php');
file_put_contents($plugin . '/studio-website-contract.php', "<?php return ['cases' => 1, 'failed' => []];");
file_put_contents($plugin . '/website-conditions-contract.php', "<?php return ['cases' => 2, 'failed' => []];");
$stub = <<<'PHP'
<?php
namespace QSD\Platform\Modules\StudioHost;
final class StudioStagingDiagnostic { public static function report(): array { return ['releaseId' => 'release', 'gateActive' => true]; } }
final class StudioStorageDiagnostic { public static function report(int $baseline): array { return ['baseline' => $baseline > 0]; } }
namespace QSD\Platform\Modules\StudioHost\Website;
final class WebsiteDiagnostic { public static function report(array $contract, array $conditions): array { return [$contract, $conditions]; } }
PHP;
file_put_contents($root . '/wp-load.php', $stub);
$output = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($plugin . '/studio-staging-diagnostic.php'));
check(json_decode($output, true) === ['releaseId' => 'release', 'gateActive' => true, 'storage' => ['baseline' => true], 'website' => [['cases' => 1, 'failed' => []], ['cases' => 2, 'failed' => []]]], 'keeps the release fields and adds storage and website', $output);

foreach ([$plugin . '/studio-staging-diagnostic.php', $plugin . '/studio-website-contract.php', $plugin . '/website-conditions-contract.php', $root . '/wp-load.php'] as $file) {
    unlink($file);
}
foreach (['/wp-content/plugins/qsd-platform/app/cli', '/wp-content/plugins/qsd-platform/app', '/wp-content/plugins/qsd-platform', '/wp-content/plugins', '/wp-content', '/uploads', ''] as $dir) {
    rmdir($root . $dir);
}

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}
echo "\nStudio storage diagnostic checks passed.\n";
