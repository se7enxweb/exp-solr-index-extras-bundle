# Changelog

## 1.0.0

- Added: field mappers for ancestor names (content and location documents), related and reverse-related names
  (per translation), a normalized exact-title string (content and location documents, per translation) and the
  publish year and month, enabled per content type in `exp_solr_index_extras.content_types`.
- Added: criteria AncestorName, RelatedName, ReverseRelatedName, ExactTitle, PublishYear, PublishMonth with their
  Solr visitors, for content and location search.
- Added: sort clauses ExactTitle and PublishYearMonth with their Solr visitor.
- Added: ExactTitleBoost criterion (score only, never filters) and the query type
  `ExpSolrIndexExtras:ExactFirstSearch`, so exact title matches rank first.
- Added: console command `exp:solr-index-extras:inspect` (shows the extra fields as JSON, reindexes items with
  `--reindex`, their relation targets with `--with-relations`, a whole subtree with `--subtree`).
