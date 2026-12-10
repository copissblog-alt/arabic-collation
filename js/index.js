// Sort Arabic text as a reader expects: alef forms together, harakat ignored, Arabic before Latin.

export const collator = new Intl.Collator('ar');

export const sort = items => [...items].sort(collator.compare);

/** sortBy(rows, 'name') or sortBy(rows, r => r.name) */
export function sortBy(rows, by) {
  const get = typeof by === 'function' ? by : r => r[by];
  return [...rows].sort((a, b) => collator.compare(String(get(a)), String(get(b))));
}

/** Index letter for headings: أحمد/احمد/إياد -> ا, عُلا -> ع, Ahmad -> A, 2024 -> # */
export function letter(s) {
  const t = String(s).replace(/^[ً-ْٰـ\s]+/u, '');
  let first = [...t][0] ?? '';
  if (!first) return '#';
  first = first.replace(/[أإآٱء]/u, 'ا');
  if (/\p{Script=Arabic}/u.test(first)) return first;
  if (/\p{L}/u.test(first)) return first.toUpperCase();
  return '#';
}

/** Sorted items grouped under index letters, in order: Map { 'ا' => [...], 'ب' => [...] } */
export function group(items) {
  const out = new Map();
  for (const item of sort(items)) {
    const k = letter(item);
    if (!out.has(k)) out.set(k, []);
    out.get(k).push(item);
  }
  return out;
}
