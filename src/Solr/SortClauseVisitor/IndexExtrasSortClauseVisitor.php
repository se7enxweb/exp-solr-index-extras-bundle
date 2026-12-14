<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Solr\SortClauseVisitor;

use Ibexa\Contracts\Core\Repository\Values\Content\Query\SortClause;
use Ibexa\Contracts\Solr\Query\SortClauseVisitor;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\SortClause\ExactTitle;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\SortClause\PublishYearMonth;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;

/**
 * Sort clauses of this bundle -> Solr "sort" parameter parts.
 * Tags: ibexa.search.solr.query.content.sort_clause.visitor and ibexa.search.solr.query.location.sort_clause.visitor.
 */
class IndexExtrasSortClauseVisitor extends SortClauseVisitor
{
    public function canVisit(SortClause $sortClause): bool
    {
        return $sortClause instanceof ExactTitle || $sortClause instanceof PublishYearMonth;
    }

    public function visit(SortClause $sortClause): string
    {
        $direction = $this->getDirection($sortClause);
        if ($sortClause instanceof PublishYearMonth) {
            return FieldNames::SOLR_PUBLISH_YEAR . $direction . ',' . FieldNames::SOLR_PUBLISH_MONTH . $direction;
        }

        return FieldNames::SOLR_EXACT_TITLE . $direction;
    }
}
