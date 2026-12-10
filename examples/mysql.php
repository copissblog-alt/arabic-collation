<?php
// MySQL / MariaDB: none of utf8mb4_bin, general_ci, unicode_ci, unicode_520_ci or uca1400_ai_ci
// keeps أ and ا together. Store an ICU sort key next to the name and order by it.
//
//   ALTER TABLE people ADD sort_key VARBINARY(512) NULL, ADD INDEX people_sort (sort_key);

require __DIR__ . '/../src/ArabicCollator.php';
use Qeeid\ArabicCollation\ArabicCollator;

$db = new PDO('mysql:host=localhost;dbname=app;charset=utf8mb4', 'user', 'pass');
$c = new ArabicCollator();

// Save: compute the key in the same function that saves the name
function save_person(PDO $db, ArabicCollator $c, string $name): void {
    $st = $db->prepare('INSERT INTO people (name, sort_key) VALUES (?, ?)');
    $st->bindValue(1, $name);
    $st->bindValue(2, $c->sortKey($name), PDO::PARAM_LOB);
    $st->execute();
}

// Backfill once (and again after an ICU upgrade, since rules can change between versions)
$up = $db->prepare('UPDATE people SET sort_key = ? WHERE id = ?');
foreach ($db->query('SELECT id, name FROM people') as $row) {
    $up->bindValue(1, $c->sortKey($row['name']), PDO::PARAM_LOB);
    $up->bindValue(2, $row['id'], PDO::PARAM_INT);
    $up->execute();
}

// List, page by page
$page = $db->query('SELECT name FROM people ORDER BY sort_key LIMIT 50 OFFSET 0')->fetchAll(PDO::FETCH_COLUMN);
