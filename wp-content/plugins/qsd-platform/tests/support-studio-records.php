<?php

declare(strict_types=1);

// Shared test doubles for the Studio record tests: the WordPress REST and access
// functions the controller uses, and an in-memory options table behind $wpdb.
// Loaded by tests, never run on its own.

$__home = 'https://qsd.test';
function home_url(string $path = ''): string { return $GLOBALS['__home'] . $path; }
/** @var array<int, array> what was scheduled, with its arguments */
$__scheduled = [];
function wp_schedule_single_event(int $time, string $hook, array $arguments = []): bool { $GLOBALS['__scheduled'][] = [$hook, $arguments]; return true; }

function wp_verify_nonce(string $nonce, string $action): int|false { return $nonce === 'good-nonce' && $action === 'wp_rest' ? 1 : false; }
$__can = true;
/** Whether that user is also an administrator of the website. */
$__admin = false;
function current_user_can(string $cap): bool { global $__can, $__admin; return $__can && ($cap === 'manage_qsd' || ($cap === 'manage_options' && $__admin)); }

$__user = 0;
function get_current_user_id(): int { return $GLOBALS['__user']; }

function wp_convert_hr_to_bytes(string $value): int
{
    return (int) $value * match (strtolower(substr($value, -1))) { 'g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10, default => 1 };
}

class WP_REST_Response
{
    public function __construct(public mixed $data, public int $status = 200) {}
}

class WP_REST_Request
{
    public function __construct(private array $url = [], private string $body = '', private array $headers = []) {}
    public function get_url_params(): array { return $this->url; }
    public function get_body(): string { return $this->body; }
    public function get_header(string $name): ?string { return $this->headers[$name] ?? null; }
}

class StudioWpdb
{
    public string $options = 'wp_options';
    public string $last_error = '';
    /** @var array<string, string> */
    public array $rows = [];
    public bool $failWrites = false;
    public bool $failReads = false;
    public bool $locked = false;
    /** Runs once, before the second batch of the next list. */
    public ?Closure $betweenBatches = null;
    private int $batches = 0;
    /** Runs once, after rows are measured and before they are read. */
    public ?Closure $beforeRead = null;
    /** Row bytes handed to PHP by list reads. */
    public int $bytesRead = 0;
    /** Fails the next statement that starts this way. */
    public string $failOn = '';
    /** Runs once, in the middle of the next record write. */
    public ?Closure $duringWrite = null;

    /** @var string[] every statement prepared, to show which site's table it names */
    public array $statements = [];

    public function prepare(string $query, mixed ...$args): array
    {
        $this->statements[] = $query;
        return [$query, $args];
    }
    public function esc_like(string $text): string { return addcslashes($text, '_%\\'); }

    /** A row stored by another connection, so not part of the transaction under way. */
    public function storedElsewhere(string $name, string $value): void
    {
        $this->rows[$name] = $value;
        if ($this->snapshot !== null) {
            $this->snapshot[$name] = $value;
        }
    }

    /** The rows as they were when the transaction under way began. */
    private ?array $snapshot = null;

    public function get_var(array $query): ?string
    {
        if (str_starts_with($query[0], 'SELECT RELEASE_LOCK')) {
            $this->locked = false;
            return '1';
        }
        if (str_starts_with($query[0], 'SELECT GET_LOCK')) {
            if ($this->locked) {
                return '0';
            }
            $this->locked = true;
            return '1';
        }
        $this->last_error = $this->failReads ? 'gone away' : '';
        if (!$this->failReads && str_contains($query[0], 'SUM(OCTET_LENGTH(option_value))')) {
            return (string) array_sum(array_map('strlen', $this->live($query[1][0], '%' . "\0")));
        }
        return $this->failReads ? null : ($this->rows[$query[1][0]] ?? null);
    }

    /** @return array<string, string> live template rows, by name */
    private function live(string $like, string $notLike): array
    {
        $prefix = stripcslashes(substr($like, 0, -1));
        $tail = stripcslashes(substr($notLike, 1));
        $rows = array_filter(
            $this->rows,
            static fn(string $value, string $name): bool => str_starts_with($name, $prefix) && !str_ends_with($value, $tail),
            ARRAY_FILTER_USE_BOTH
        );
        ksort($rows);
        return $rows;
    }

    public function get_results(array $query): array
    {
        $this->last_error = $this->failReads ? 'gone away' : '';
        if ($this->failReads) {
            return [];
        }
        if (str_contains($query[0], 'option_name IN (')) {
            $found = array_intersect_key($this->rows, array_flip($query[1]));
            return array_map(static fn(string $name, string $value): object => (object) ['option_name' => $name, 'option_value' => $value], array_keys($found), $found);
        }
        if (count($query[1]) === 1) {
            $prefix = stripcslashes(substr($query[1][0], 0, -1));
            $names = array_filter(array_keys($this->rows), static fn(string $name): bool => str_starts_with($name, $prefix));
            sort($names);
            return array_map(fn(string $name): object => (object) ['option_name' => $name, 'option_value' => $this->rows[$name]], $names);
        }
        if (str_contains($query[0], 'AS is_published')) {
            [$unpublished, $like, $notLike] = $query[1];
            $rows = $this->live($like, $notLike);
            return array_map(static fn(string $name, string $value): object => (object) [
                'option_name' => $name, 'is_published' => str_ends_with($value, stripcslashes(substr($unpublished, 1))) ? '0' : '1',
            ], array_keys($rows), $rows);
        }
        // The read of rows already measured: pairs of a name and the most bytes it may have.
        if (str_contains($query[0], 'OCTET_LENGTH(option_value) <=')) {
            if ($hook = $this->beforeRead) {
                $this->beforeRead = null;
                $hook();
            }
            $out = [];
            foreach (array_chunk($query[1], 2) as [$name, $most]) {
                if (isset($this->rows[$name]) && strlen($this->rows[$name]) <= $most) {
                    $out[] = (object) ['option_name' => $name, 'option_value' => $this->rows[$name]];
                }
            }
            $this->bytesRead += array_sum(array_map(static fn(object $row): int => strlen($row->option_value), $out));
            return $out;
        }
        [$like, $after, $notLike, $limit] = $query[1];
        if ($this->betweenBatches !== null && ++$this->batches === 2) {
            [$hook, $this->betweenBatches, $this->batches] = [$this->betweenBatches, null, 0];
            $hook();
        }
        $out = [];
        foreach ($this->live($like, $notLike) as $name => $value) {
            if (strcmp($name, $after) > 0 && count($out) < $limit) {
                $out[] = (object) ['option_name' => $name, 'bytes' => (string) strlen($value)];
            }
        }
        return $out;
    }

    public function get_row(array $query): ?object
    {
        $rows = $this->live(...$query[1]);
        return (object) ['records' => (string) count($rows), 'bytes' => (string) array_sum(array_map('strlen', $rows))];
    }

    public function query(array|string $query): int|bool
    {
        if ($query === 'START TRANSACTION') {
            $this->snapshot = $this->rows;
            return true;
        }
        if ($query === 'COMMIT' || $query === 'ROLLBACK') {
            if ($this->snapshot !== null && ($query === 'ROLLBACK' || $this->failOn === 'COMMIT')) {
                $this->rows = $this->snapshot;
            }
            $this->snapshot = null;
            [$failed, $this->failOn] = [$this->failOn === $query, $this->failOn === $query ? '' : $this->failOn];
            return !$failed;
        }
        [$sql, $args] = $query;
        if ($this->failWrites || ($this->failOn !== '' && str_starts_with($sql, $this->failOn))) {
            $this->failOn = '';
            return false;
        }
        if (str_starts_with($sql, 'DELETE')) {
            $had = isset($this->rows[$args[0]]);
            unset($this->rows[$args[0]]);
            return $had ? 1 : 0;
        }
        if ($hook = $this->duringWrite) {
            $this->duringWrite = null;
            $hook();
        }
        if (str_starts_with($sql, 'INSERT IGNORE')) {
            [$name, $value] = $args;
            if (isset($this->rows[$name])) {
                return 0;
            }
            $this->rows[$name] = $value;
            return 1;
        }
        [$value, $name, $expected] = $args;
        if (($this->rows[$name] ?? null) !== $expected) {
            return 0;
        }
        $this->rows[$name] = $value;
        return 1;
    }
}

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
