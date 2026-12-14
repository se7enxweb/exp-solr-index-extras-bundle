<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * Plain PHP tests (no test framework needed): php tests/run.php
 * Needs the platform classes (ibexa/solr, the platform kernel, Symfony); the autoloader is looked up in this
 * package's vendor/, in the project the package is installed into, or given by
 * EXP_SOLR_INDEX_EXTRAS_AUTOLOAD=/path/to/vendor/autoload.php.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

use Ibexa\Contracts\Core\Persistence\Content;
use Ibexa\Contracts\Core\Persistence\Content\ContentInfo;
use Ibexa\Contracts\Core\Persistence\Content\Type\Handler as ContentTypeHandler;
use Ibexa\Contracts\Core\Persistence\Content\VersionInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\LogicalAnd;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\Operator;
use Se7enxweb\ExpSolrIndexExtrasBundle\Config\ContentTypeFeatures;
use Se7enxweb\ExpSolrIndexExtrasBundle\DependencyInjection\Configuration;
use Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper\PublishDateFieldMapper;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\SortClause;
use Se7enxweb\ExpSolrIndexExtrasBundle\QueryType\ExactFirstSearchQueryType;
use Se7enxweb\ExpSolrIndexExtrasBundle\Solr\CriterionVisitor\ExactTitleBoostVisitor;
use Se7enxweb\ExpSolrIndexExtrasBundle\Solr\CriterionVisitor\IndexExtrasCriterionVisitor;
use Se7enxweb\ExpSolrIndexExtrasBundle\Solr\SortClauseVisitor\IndexExtrasSortClauseVisitor;
use Se7enxweb\ExpSolrIndexExtrasBundle\Text\TitleNormalizer;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

$candidates = array_filter([
    getenv('EXP_SOLR_INDEX_EXTRAS_AUTOLOAD') ?: null,
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../autoload.php',
]);
$loaded = false;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        require $candidate;
        $loaded = true;
        break;
    }
}
if (!$loaded) {
    fwrite(STDERR, "No autoloader found; set EXP_SOLR_INDEX_EXTRAS_AUTOLOAD.\n");
    exit(2);
}
if (!class_exists(TitleNormalizer::class)) {
    spl_autoload_register(static function ($class) {
        $prefix = 'Se7enxweb\\ExpSolrIndexExtrasBundle\\';
        if (strpos($class, $prefix) === 0) {
            $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}

$failures = 0;
$count = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures, $count;
    ++$count;
    if (!$ok) {
        ++$failures;
    }
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok || $detail === '' ? '' : ' -- ' . $detail) . "\n";
}

// Title normalizer
$n = new TitleNormalizer();
check('normalize: case, punctuation, spaces', $n->normalize("  The Quick-Brown   Fox!  ") === 'the quick brown fox', $n->normalize("  The Quick-Brown   Fox!  "));
check('normalize: both sides agree', $n->normalize('the quick brown fox') === $n->normalize('THE QUICK, BROWN FOX'));
check('normalize: accents fold (intl)', !class_exists('Transliterator') || $n->normalize('Crème Brûlée') === 'creme brulee', $n->normalize('Crème Brûlée'));
check('normalize: digits kept', $n->normalize('Route 66 (Guide)') === 'route 66 guide');
check('normalize: empty', $n->normalize(' -- ') === '');

// Criterion visitor
$v = new IndexExtrasCriterionVisitor($n);
check('visit AncestorName EQ', $v->visit(new Criterion\AncestorName('Bikes')) === 'exp_ancestor_names_ms:"Bikes"');
check('visit RelatedName IN', $v->visit(new Criterion\RelatedName(['A', 'B "x"'])) === '(exp_related_names_ms:"A" OR exp_related_names_ms:"B \\"x\\"")', $v->visit(new Criterion\RelatedName(['A', 'B "x"'])));
check('visit ReverseRelatedName', $v->visit(new Criterion\ReverseRelatedName('Catalog')) === 'exp_reverse_related_names_ms:"Catalog"');
check('visit ExactTitle normalizes', $v->visit(new Criterion\ExactTitle('The Quick-Brown Fox!')) === 'exp_exact_title_s:"the quick brown fox"');
check('visit PublishYear EQ', $v->visit(new Criterion\PublishYear(2026)) === 'exp_publish_year_i:2026');
check('visit PublishYear IN', $v->visit(new Criterion\PublishYear([2024, 2026])) === 'exp_publish_year_i:(2024 OR 2026)');
check('visit PublishMonth BETWEEN', $v->visit(new Criterion\PublishMonth([6, 8], Operator::BETWEEN)) === 'exp_publish_month_i:[6 TO 8]');
check('visit PublishYear GTE', $v->visit(new Criterion\PublishYear(2025, Operator::GTE)) === 'exp_publish_year_i:[2025 TO *]');
check('visit PublishYear LT', $v->visit(new Criterion\PublishYear(2025, Operator::LT)) === 'exp_publish_year_i:[* TO 2025}');
check('canVisit own only', $v->canVisit(new Criterion\ExactTitle('x')) && !$v->canVisit(new LogicalAnd([new Criterion\ExactTitle('x'), new Criterion\PublishYear(1)])));
$threw = false;
try {
    new Criterion\PublishYear('twenty');
} catch (\InvalidArgumentException $e) {
    $threw = true;
}
check('integer criterion refuses a non-number', $threw);

// Boost visitor
$b = new ExactTitleBoostVisitor($n, 50.0);
check('boost default', $b->visit(new Criterion\ExactTitleBoost('Quick fox')) === '(exp_exact_title_s:"quick fox"^=50 OR *:*^=0)', $b->visit(new Criterion\ExactTitleBoost('Quick fox')));
check('boost explicit', $b->visit(new Criterion\ExactTitleBoost('Quick fox', 7.5)) === '(exp_exact_title_s:"quick fox"^=7.5 OR *:*^=0)');
check('boost empty text = match all', $b->visit(new Criterion\ExactTitleBoost('!!')) === '*:*');
check('boost canVisit', $b->canVisit(new Criterion\ExactTitleBoost('x')) && !$b->canVisit(new Criterion\ExactTitle('x')));

// Sort clause visitor
$s = new IndexExtrasSortClauseVisitor();
check('sort ExactTitle asc', $s->visit(new SortClause\ExactTitle()) === 'exp_exact_title_s asc');
check('sort PublishYearMonth desc', $s->visit(new SortClause\PublishYearMonth()) === 'exp_publish_year_i desc,exp_publish_month_i desc');
check('sort direction', $s->visit(new SortClause\ExactTitle(Query::SORT_DESC)) === 'exp_exact_title_s desc');

// Query type
$qt = new ExactFirstSearchQueryType(50.0);
$q = $qt->getQuery(['text' => 'quick fox', 'content_types' => ['article'], 'limit' => 5]);
check('query type: FullText AND boost', $q->query instanceof LogicalAnd && count($q->query->criteria) === 2 && $q->query->criteria[1] instanceof Criterion\ExactTitleBoost);
check('query type: filters + limit', $q->filter instanceof LogicalAnd && $q->limit === 5);
$q0 = $qt->getQuery(['text' => 'quick fox', 'boost' => 0]);
check('query type: boost 0 = plain full text', !$q0->query instanceof LogicalAnd);
check('query type: name', ExactFirstSearchQueryType::getName() === 'ExpSolrIndexExtras:ExactFirstSearch');

// Configuration
$processor = new Processor();
$config = $processor->processConfiguration(new Configuration(), [[
    'content_types' => ['article' => ['features' => ['exact_title', 'publish_date']], '*' => ['features' => ['exact_title']]],
]]);
check('config defaults', $config['exact_title_boost'] === 50.0 && $config['ancestors']['skip_depth'] === 1 && $config['relations']['limit'] === 200);
check('config content types', $config['content_types']['article']['features'] === ['exact_title', 'publish_date'] && $config['content_types']['article']['title_field'] === null);
$threw = false;
try {
    $processor->processConfiguration(new Configuration(), [['content_types' => ['x' => ['features' => ['nope']]]]]);
} catch (InvalidConfigurationException $e) {
    $threw = true;
}
check('config refuses unknown feature', $threw);

// Content type features + publish date mapper (no database: the identifier lookup is replaced)
$features = new class(null, $config['content_types']) extends ContentTypeFeatures {
    public function identifier(int $contentTypeId): ?string
    {
        return $contentTypeId === 1 ? 'article' : 'folder';
    }
};
check('features: own entry', $features->isEnabled(1, 'publish_date') && !$features->isEnabled(1, 'ancestor_names'));
check('features: "*" fallback', $features->isEnabled(2, 'exact_title') && !$features->isEnabled(2, 'publish_date'));

$content = new Content();
$content->versionInfo = new VersionInfo();
$content->versionInfo->contentInfo = new ContentInfo();
$content->versionInfo->contentInfo->contentTypeId = 1;
$content->versionInfo->contentInfo->publicationDate = gmmktime(12, 0, 0, 3, 15, 2026);
$mapper = new PublishDateFieldMapper($features, 'UTC');
$fields = $mapper->accept($content) ? $mapper->mapFields($content) : [];
check('publish date: year + month', count($fields) === 2 && $fields[0]->getValue() === 2026 && $fields[1]->getValue() === 3);
$content->versionInfo->contentInfo->publicationDate = gmmktime(23, 30, 0, 12, 31, 2025);
$fields = (new PublishDateFieldMapper($features, 'Asia/Tokyo'))->mapFields($content);
check('publish date: time zone moves the year', $fields[0]->getValue() === 2026 && $fields[1]->getValue() === 1);
$content->versionInfo->contentInfo->contentTypeId = 2;
check('publish date: not enabled for folder', !$mapper->accept($content));

echo "\n" . ($count - $failures) . '/' . $count . " passed\n";
exit($failures === 0 ? 0 : 1);
