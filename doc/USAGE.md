# Using exp-solr-index-extras-bundle

## Index fields and features

| Feature key | Mapper (tag) | Solr fields |
|---|---|---|
| `ancestor_names` | `AncestorNamesContentFieldMapper` (`ibexa.search.solr.field.mapper.content`) and `AncestorNamesLocationFieldMapper` (`...field.mapper.location`) | `exp_ancestor_names_ms` |
| `relation_names` | `RelationNamesFieldMapper` (`...field.mapper.content.translation`) | `exp_related_names_ms`, `exp_reverse_related_names_ms` |
| `exact_title` | `ExactTitleFieldMapper` (`...field.mapper.block.translation`) | `exp_exact_title_s` |
| `publish_date` | `PublishDateFieldMapper` (`...field.mapper.block`) | `exp_publish_year_i`, `exp_publish_month_i` |

Content documents get all of them; location documents get the ancestor names of their own location, the exact
title and the publish date. So the criteria below work in `findContent()` and in `findLocations()` (relation
names: content search only).

With `fulltext.ancestor_names` / `fulltext.related_names` the names are also added to the full text field, so a
plain full text search for "Guides" finds the items inside the folder "Guides".

## Criteria

| Criterion | Operators | Example |
|---|---|---|
| `AncestorName` | EQ, IN | `new AncestorName('Guides')` |
| `RelatedName` | EQ, IN | `new RelatedName(['Mountain Bike', 'Road Bike'])` |
| `ReverseRelatedName` | EQ, IN | `new ReverseRelatedName('Trail Etiquette')` |
| `ExactTitle` | EQ, IN | `new ExactTitle('mountain-bike!')` (normalized like the index) |
| `PublishYear` | EQ, IN, GT, GTE, LT, LTE, BETWEEN | `new PublishYear([2025, 2026], Operator::BETWEEN)` |
| `PublishMonth` | same | `new PublishMonth(3)` |

Namespace: `Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion`. String matching ignores case.

## Sort clauses

- `SortClause\ExactTitle($direction = ASC)`: by the normalized title.
- `SortClause\PublishYearMonth($direction = DESC)`: by publish year, then month.

## Exact title first

`ExactTitleBoost($text, $boost = null)` adds a constant `$boost` (default `exact_title_boost`) to the score of
items whose normalized title equals `$text`, and 0 to all others: it never removes a hit. Put it in
`Query::$query` next to the `FullText` criterion (filters do not score):

```php
$query->query = new LogicalAnd([new FullText($text), new ExactTitleBoost($text)]);
$query->sortClauses = [new Score(Query::SORT_DESC)];
```

Solr receives `(exp_exact_title_s:"mountain bike"^=50 OR *:*^=0)`.

The query type `ExpSolrIndexExtras:ExactFirstSearch` builds exactly that, with visibility, optional
content type and subtree filters:

```php
$query = $queryTypeRegistry->getQueryType('ExpSolrIndexExtras:ExactFirstSearch')->getQuery([
    'text' => $request->query->get('q', ''),
    'content_types' => ['article'],
    'subtree' => '/1/2/',
    'limit' => 20,
]);
$result = $searchService->findContent($query);
```

How big should the boost be? Look at the scores of a typical search (`$hit->score`): the boost must be larger
than the gap between the exact item and the top hit without it. 50 covers typical full text scores of short
texts; use 0 to switch it off for a comparison.

## Console

```bash
# extra fields of items, as JSON (nothing is written)
php bin/console exp:solr-index-extras:inspect 57 58
# a whole subtree, reindexed, including the content the items relate to
php bin/console exp:solr-index-extras:inspect --subtree=60 --reindex --with-relations --quiet-json
```

The platform's own `exponential:reindex` stays the tool for whole or ranged reindexing.

## Pitfalls

- Reverse-related names and ancestor names change when ANOTHER item changes (a relation is added, a folder is
  renamed or moved). Reindex the affected items (`--with-relations`, `--subtree`) after such changes.
- Fields that are not configured for a content type are simply absent: `AncestorName` finds nothing there.
- `ExactTitleBoost` in `Query::$filter` does nothing useful: filters are not scored.
- Sorting by `Score` is needed for the boost to show (it is the default when no sort clause is given).
- Writing the Solr query by hand (outside the platform's criteria): wrap it in parentheses,
  `({!edismax v='mountain bike' qf='meta_content__text_t'} AND (exp_exact_title_s:"mountain bike"^=50 OR *:*^=0))`.
  A `q` that *starts* with `{!edismax v=...}` is handed to that parser whole and the rest is ignored. The
  platform's `LogicalAnd` adds the parentheses for you.
