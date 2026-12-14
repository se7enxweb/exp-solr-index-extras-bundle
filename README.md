# exp-solr-index-extras-bundle

Extra Solr index fields for **Exponential Platform**, and the query pieces to use them:

| Index field (Solr name) | Holds | Query with |
|---|---|---|
| `exp_ancestor_names_ms` | names of the folders above the item (all locations on the content document, the own path on a location document) | `AncestorName` |
| `exp_related_names_ms` | names of the content the item relates to (relation fields, embeds, links) | `RelatedName` |
| `exp_reverse_related_names_ms` | names of the content that relates to the item | `ReverseRelatedName` |
| `exp_exact_title_s` | the title normalized to one string (lower case, accents folded, punctuation removed) | `ExactTitle`, sort `ExactTitle`, `ExactTitleBoost` |
| `exp_publish_year_i`, `exp_publish_month_i` | publish year and month | `PublishYear`, `PublishMonth`, sort `PublishYearMonth` |

The **exact-title boost** puts an item whose title *is* the search text above items that only mention the words
more often: a search for "mountain bike" lists "Mountain Bike" first, not "Mountain Bike Maintenance Guide for
Mountain Bike Owners".

## What the platform already does

The Solr engine of Exponential Platform has the extension points this bundle plugs into, and some relevance
settings you should try first:

- **Field type index data**: every field type returns its search fields from `getIndexData()`; mark a field
  definition *searchable* and its text goes into the full text field.
- **Field mappers**: services extending `ContentFieldMapper`, `ContentTranslationFieldMapper` or
  `LocationFieldMapper` (namespace `Ibexa\Contracts\Solr\FieldMapper`), tagged
  `ibexa.search.solr.field.mapper.content`, `.content.translation`, `.location`, `.block` or `.block.translation`,
  add fields to the documents. This bundle is a set of such mappers.
- **Boosting**: `ibexa_solr.connections.<name>.boost_factors` (per content type, field definition and meta field)
  and the `$boost` array of the `FullText` criterion (per field, at query time); `indexing_depth` for how deep the
  names of related content go into the full text.
- **Custom fields without code**: the `CustomField` criterion and sort clause query any Solr field by name.
- **Reindex**: `php bin/console exponential:reindex` (whole index, `--content-ids`, `--subtree`, `--content-type`).

## Install

```bash
composer require se7enxweb/exp-solr-index-extras-bundle
```

Register the bundle in `config/bundles.php` (Symfony Flex does this for you):

```php
Se7enxweb\ExpSolrIndexExtrasBundle\ExpSolrIndexExtrasBundle::class => ['all' => true],
```

Copy `config/exp_solr_index_extras.yaml.dist` to `config/packages/exp_solr_index_extras.yaml`, list your content
types, clear the cache and reindex:

```bash
php bin/console cache:clear
php bin/console exponential:reindex
```

The search engine must be Solr (`SEARCH_ENGINE=solr`); no Solr schema change is needed, the fields use the
engine's dynamic field suffixes.

## Configure

```yaml
exp_solr_index_extras:
    exact_title_boost: 50
    content_types:
        article: { features: [ancestor_names, relation_names, exact_title, publish_date] }
        product: { features: [exact_title], title_field: product_name }
        '*':     { features: [exact_title] }
```

All options with comments: [config/exp_solr_index_extras.yaml.dist](config/exp_solr_index_extras.yaml.dist).

## Use

```php
use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\FullText;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\LogicalAnd;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion\AncestorName;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion\ExactTitleBoost;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion\PublishYear;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\SortClause\PublishYearMonth;

// Exact title matches first
$query = new Query();
$query->query = new LogicalAnd([new FullText('mountain bike'), new ExactTitleBoost('mountain bike')]);

// Everything below a folder named "Guides" from 2026, newest month first
$query = new Query();
$query->filter = new LogicalAnd([new AncestorName('Guides'), new PublishYear(2026)]);
$query->sortClauses = [new PublishYearMonth()];
```

Or the ready query type: `ExpSolrIndexExtras:ExactFirstSearch` with the parameters `text`, `boost`,
`content_types`, `subtree`, `limit`, `offset`.

Check what an item gets indexed with, and reindex it with what it relates to:

```bash
php bin/console exp:solr-index-extras:inspect 57
php bin/console exp:solr-index-extras:inspect --subtree=60 --reindex --with-relations
```

More in [doc/USAGE.md](doc/USAGE.md) and [doc/INSTALL.md](doc/INSTALL.md).

## Compatibility

| | |
|---|---|
| Exponential Platform | 5.x (platform kernel with the Solr search engine `ibexa/solr` 5.x) |
| PHP | 8.3 - 8.6 (the platform's range; the bundle's own code is PHP 7.4 syntax) |
| Symfony | 6.4, 7.x |
| Solr | 8.11 and 9.x, with the configuration generated by the Solr engine package |

**Older installs**: platform 3.x/4.x (Symfony 5.4) have the same mapper tags and criterion visitor classes under
older namespaces; port the classes by changing the `use` lines and dropping the parameter types the older
abstract classes do not declare. For the legacy kernel, the Exponential extensions `exp_find_index_extras` and
`exp_find_relevance` cover the same ground with the legacy search plugin.

## License

GNU General Public License v2.0 or later, see [LICENSE](LICENSE).
