# Contributing to exp-solr-index-extras-bundle

## Before you start

- For a bug, open an issue with the version, the platform and Solr versions, your `exp_solr_index_extras`
  configuration and the output of `php bin/console exp:solr-index-extras:inspect <content id>`.
- A new index field, criterion or sort clause is public interface: open an issue first.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp-solr-index-extras-bundle.git
cd exp-solr-index-extras-bundle
EXP_SOLR_INDEX_EXTRAS_AUTOLOAD=/path/to/project/vendor/autoload.php php tests/run.php
for f in $(find src tests -name '*.php'); do php -l "$f"; done
```

## Rules of the code

- PHP 7.4 syntax (no `match`, no constructor promotion, no union types, no enums, no readonly, no nullsafe
  operator), even though the platform itself needs PHP 8.3: the code stays easy to back-port.
- A new index field needs: a constant in `Search\FieldNames`, a feature key if it is optional, a line in
  doc/USAGE.md and a test in tests/run.php.
- Everything that reaches a Solr query is quoted with `IndexExtrasCriterionVisitor::quote()` or cast to int.
- License header (GPL-2.0-or-later) in every PHP file. American English. No emojis.

## Commits and pull requests

Commit titles start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and why.
