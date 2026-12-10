<?php
declare(strict_types=1);

namespace Qeeid\ArabicCollation;

/**
 * Sort Arabic text as a reader expects (ICU 'ar' collation): أحمد and احمد and إياد together
 * under alef, harakat ignored, Arabic before Latin. Requires the intl extension.
 *
 * Databases (SQLite, MySQL/MariaDB) sort by code point; store sortKey($name) in a binary
 * column next to the name and ORDER BY it — simple, indexable, works with LIMIT.
 */
final class ArabicCollator
{
    private \Collator $c;

    public function __construct(string $locale = 'ar')
    {
        if (! class_exists(\Collator::class)) {
            throw new \RuntimeException('The intl extension is required (apt install php-intl)');
        }
        $this->c = new \Collator($locale);
    }

    /** @param list<string> $items @return list<string> */
    public function sort(array $items): array
    {
        $this->c->sort($items);
        return $items;
    }

    /**
     * Sort rows by a field or callback.
     * @template T
     * @param list<T> $rows
     * @param string|callable(T):string $by
     * @return list<T>
     */
    public function sortBy(array $rows, string|callable $by): array
    {
        $get = is_string($by) ? fn ($r) => (string) (is_array($r) ? $r[$by] : $r->$by) : $by;
        $keyed = array_map(fn ($r) => [$this->sortKey($get($r)), $r], $rows);
        usort($keyed, fn ($a, $b) => strcmp($a[0], $b[0]));
        return array_column($keyed, 1);
    }

    public function compare(string $a, string $b): int
    {
        return $this->c->compare($a, $b);
    }

    /** Binary key whose byte order equals ICU order. Store as BLOB / VARBINARY. */
    public function sortKey(string $s): string
    {
        return (string) $this->c->getSortKey($s);
    }

    /** Index letter for a heading list: أحمد، احمد، إياد -> ا ; عُلا -> ع ; Ahmad -> A ; 2024 -> # */
    public static function letter(string $s): string
    {
        $s = (string) preg_replace('/^[\x{064B}-\x{0652}\x{0670}\x{0640}\s]+/u', '', $s);
        $first = mb_substr($s, 0, 1);
        if ($first === '') {
            return '#';
        }
        $first = strtr($first, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ء' => 'ا']);
        if (preg_match('/\p{Arabic}/u', $first)) {
            return $first;
        }
        if (preg_match('/\p{L}/u', $first)) {
            return mb_strtoupper($first);
        }
        return '#';
    }

    /**
     * Group a sorted list under index letters.
     * @param list<string> $items
     * @return array<string, list<string>>
     */
    public function group(array $items): array
    {
        $out = [];
        foreach ($this->sort($items) as $item) {
            $out[self::letter($item)][] = $item;
        }
        return $out;
    }

    /** SQLite: register "ARABIC" so queries can use ORDER BY name COLLATE ARABIC (no index). */
    public function registerSqlite(\PDO $db): void
    {
        $fn = fn (string $a, string $b): int => $this->c->compare($a, $b);
        if (method_exists($db, 'createCollation')) {           // PHP 8.4 Pdo\Sqlite
            $db->createCollation('ARABIC', $fn);
        } else {
            $db->sqliteCreateCollation('ARABIC', $fn);
        }
    }
}
