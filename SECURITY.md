# Security policy

## Reporting a vulnerability

Please report security problems **privately**, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp-solr-index-extras-bundle/security/advisories/new> (private vulnerability
  report), or
- email: info@se7enx.com, subject starting with `[exp-solr-index-extras-bundle security]`.

Include the version, a description, steps to reproduce and the impact you see.

## What happens next

We acknowledge a report within 3 working days, assess it within 10, and publish a fix for a confirmed high or
critical issue within 30 days, as a new version (never by changing an existing tag) with a GitHub security advisory.

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x (latest minor) | Yes |

## Scope notes

Every value this bundle puts into a Solr query is quoted and escaped (strings) or cast to an integer, so search
input cannot change the query structure. The index fields hold names that are already visible to anyone who may
read the content; permission filtering stays with the search engine as before.
