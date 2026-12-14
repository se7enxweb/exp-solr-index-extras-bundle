<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\QueryType;

use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\ContentTypeIdentifier;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\FullText;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\LogicalAnd;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\Subtree;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\Visibility;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\SortClause\Score;
use Ibexa\Core\QueryType\QueryType;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion\ExactTitleBoost;

/**
 * Site search where an exact title match ranks first.
 *
 * Name: ExpSolrIndexExtras:ExactFirstSearch. Parameters:
 * - text (required): the search text
 * - boost: score bonus of an exact title match (default exp_solr_index_extras.exact_title_boost; 0 = no boost)
 * - content_types: list of content type identifiers to search in
 * - subtree: path string ("/1/2/54/") to search below
 * - limit (default 10), offset (default 0)
 *
 * In a controller: $queryTypeRegistry->getQueryType('ExpSolrIndexExtras:ExactFirstSearch')->getQuery(['text' => $q]);
 * In content view config: query type with the same name and parameters.
 */
class ExactFirstSearchQueryType implements QueryType
{
    /** @var float */
    private $defaultBoost;

    public function __construct(float $defaultBoost)
    {
        $this->defaultBoost = $defaultBoost;
    }

    public function getQuery(array $parameters = [])
    {
        $text = trim((string) ($parameters['text'] ?? ''));
        if ($text === '') {
            throw new \InvalidArgumentException('The "text" parameter is required.');
        }
        $boost = isset($parameters['boost']) ? (float) $parameters['boost'] : $this->defaultBoost;

        $query = new Query();
        $scoring = [new FullText($text)];
        if ($boost > 0) {
            $scoring[] = new ExactTitleBoost($text, $boost);
        }
        $query->query = count($scoring) === 1 ? $scoring[0] : new LogicalAnd($scoring);

        $filters = [new Visibility(Visibility::VISIBLE)];
        if (!empty($parameters['content_types'])) {
            $filters[] = new ContentTypeIdentifier(array_values((array) $parameters['content_types']));
        }
        if (!empty($parameters['subtree'])) {
            $filters[] = new Subtree((string) $parameters['subtree']);
        }
        $query->filter = count($filters) === 1 ? $filters[0] : new LogicalAnd($filters);
        $query->sortClauses = [new Score(Query::SORT_DESC)];
        $query->limit = isset($parameters['limit']) ? max(1, (int) $parameters['limit']) : 10;
        $query->offset = isset($parameters['offset']) ? max(0, (int) $parameters['offset']) : 0;

        return $query;
    }

    public function getSupportedParameters()
    {
        return ['text', 'boost', 'content_types', 'subtree', 'limit', 'offset'];
    }

    public static function getName()
    {
        return 'ExpSolrIndexExtras:ExactFirstSearch';
    }
}
