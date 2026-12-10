<?php
declare(strict_types=1);
require __DIR__ . '/../src/ArabicCollator.php';
use Qeeid\ArabicCollation\ArabicCollator;

$pass = 0; $fail = 0;
function ok(bool $c, string $m): void { global $pass, $fail; if ($c) { $pass++; } else { $fail++; echo "FAIL: $m\n"; } }

$names = json_decode(file_get_contents(__DIR__ . '/names.json'), true);
$expected = json_decode(file_get_contents(__DIR__ . '/expected.json'), true);
$c = new ArabicCollator();

$sorted = $c->sort($names);
ok($sorted === $expected, 'sort: ' . implode('، ', $sorted));

// naive sort for comparison: alef groups split
$naive = $names; sort($naive);
ok(array_search('احمد', $naive) > array_search('إياد', $naive), 'naive sort() splits the alef group');

// sortBy rows
$rows = array_map(fn ($n) => ['name' => $n], $names);
ok(array_column($c->sortBy($rows, 'name'), 'name') === $expected, 'sortBy');

// SQLite: sort key column == Collator order; and registered collation too
$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE people (id INTEGER PRIMARY KEY, name TEXT, sort_key BLOB)');
$db->exec('CREATE INDEX people_sort ON people(sort_key)');
$ins = $db->prepare('INSERT INTO people (name, sort_key) VALUES (?, ?)');
foreach ($names as $n) { $ins->bindValue(1, $n); $ins->bindValue(2, $c->sortKey($n), PDO::PARAM_LOB); $ins->execute(); }
$byKey = $db->query('SELECT name FROM people ORDER BY sort_key')->fetchAll(PDO::FETCH_COLUMN);
ok($byKey === $expected, 'SQLite ORDER BY sort_key');
$plain = $db->query('SELECT name FROM people ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
ok($plain !== $expected, 'SQLite ORDER BY name is code-point order');
$c->registerSqlite($db);
$coll = $db->query('SELECT name FROM people ORDER BY name COLLATE ARABIC')->fetchAll(PDO::FETCH_COLUMN);
ok($coll === $expected, 'SQLite COLLATE ARABIC');
$page = $db->query('SELECT name FROM people ORDER BY sort_key LIMIT 5 OFFSET 2')->fetchAll(PDO::FETCH_COLUMN);
ok($page === array_slice($expected, 2, 5), 'paging with LIMIT');

// letters and groups
foreach (['أحمد' => 'ا', 'احمد' => 'ا', 'إياد' => 'ا', 'آمنة' => 'ا', 'ءامنة' => 'ا', 'عُلا' => 'ع', 'Ahmad' => 'A', 'zaid' => 'Z', '2024' => '#'] as $in => $want) {
    ok(ArabicCollator::letter((string) $in) === $want, "letter($in)");
}
$g = $c->group($names);
ok(count($g['ا']) === 8, 'alef group has 8 names: ' . implode('، ', $g['ا']));
ok(array_key_first($g) === '#' && array_key_last($g) === 'Z', 'group order');

echo 'ICU ', INTL_ICU_VERSION, "\npassed $pass, failed $fail\n";
exit($fail ? 1 : 0);
