# الترتيب الأبجدي العربي الصحيح (PHP وJavaScript وSQLite وMySQL)

ترتّب الأسماء بـ `sort()` أو `ORDER BY name`، فتخرج «أحمد» و«أمل» و«إياد» في مجموعة، ثم «ابتسام» و«احمد» و«امجد» في مجموعة أخرى بعدها. لأن الترتيب الافتراضي في كل لغات البرمجة هو ترتيب أرقام الحروف في Unicode، والألف بهمزة حرف مختلف عن الألف بلا همزة.

هذه المكتبة ترتب كما يتوقع القارئ العربي: الألف بأشكالها معاً ومرتبة بالحرف التالي، والتشكيل مُتجاهَل، والعربية قبل الإنجليزية. في الكود وفي قاعدة البيانات.

الشرح الكامل والمقارنة: https://qeeid.com/arabic-alphabetical-sorting-collator-php-javascript-sqlite/

## الفرق على 30 اسماً

| الطريقة | النتيجة |
|---|---|
| `sort()` في PHP وJavaScript، و`ORDER BY` في SQLite | مجموعتان للألف، و«عُلا» بعد «عمر»، والإنجليزية أولاً |
| MariaDB: bin و general_ci و unicode_ci و unicode_520_ci و uca1400_ai_ci | كلها أبقت مجموعتي الألف منفصلتين |
| هذه المكتبة (ICU بلغة ar) | ءامنة، آمنة، ابتسام، أحمد، احمد، امجد، أمل، إياد، بتول… ثم Ahmad وZaid |

## PHP (يحتاج إضافة intl)

```php
require 'src/ArabicCollator.php';
use Qeeid\ArabicCollation\ArabicCollator;

$c = new ArabicCollator();
$c->sort($names);
$c->sortBy($rows, 'name');
$c->group($names);   // ['ا' => [...], 'ب' => [...], ...] لقوائم الفهرس بالحروف
```

## في قاعدة البيانات: مفتاح ترتيب

SQLite وMySQL لا ترتبان العربية هكذا. احفظ مع كل اسم «مفتاح ترتيب» تحسبه ICU مرة واحدة عند الحفظ، ثم رتب به:

```php
$db->exec('CREATE TABLE people (id INTEGER PRIMARY KEY, name TEXT, sort_key BLOB)');
$db->exec('CREATE INDEX people_sort ON people(sort_key)');

$st = $db->prepare('INSERT INTO people (name, sort_key) VALUES (?, ?)');
$st->bindValue(1, $name);
$st->bindValue(2, $c->sortKey($name), PDO::PARAM_LOB);
$st->execute();

$db->query('SELECT name FROM people ORDER BY sort_key LIMIT 50');
```

ترتيب المفتاح بايتاً ببايت يطابق ترتيب ICU، فيبقى الاستعلام بسيطاً ويستعمل الفهرس ويعمل مع `LIMIT` للصفحات. وفي MySQL وMariaDB استعمل `VARBINARY(512)` (المثال في `examples/mysql.php`).

ولقائمة صغيرة في SQLite بلا عمود إضافي: `$c->registerSqlite($db)` ثم `ORDER BY name COLLATE ARABIC` (بلا فهرس).

## JavaScript

```js
import { sort, sortBy, group } from './js/index.js';

sort(names);
sortBy(users, u => u.name);
```

`Intl.Collator('ar')` موجودة في كل المتصفحات وNode، والاختبارات تتأكد أنها تعطي الترتيب نفسه الذي تعطيه PHP.

## ملاحظتان

- حدّث المفتاح مع الاسم: ضع حسابه في الدالة نفسها التي تحفظ الاسم.
- إن تغيرت نسخة ICU على السيرفر بعد ترقية PHP، فأعد حساب المفاتيح كلها مرة واحدة.

ومشكلة الهمزة نفسها في البحث لها حل آخر: [arabic-search-mysql](https://github.com/copissblog-alt/arabic-search-mysql) و[sqlite-fts5-arabic](https://github.com/copissblog-alt/sqlite-fts5-arabic).

## الاختبارات

```bash
php tests/run.php   # sort، sortBy، SQLite بالمفتاح وبـ COLLATE، الصفحات، الحروف
npm test            # نفس الترتيب في JavaScript
```

## الترخيص

MIT
