<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Query\SortClause;

use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\SortClause;

/**
 * Sorts by publish year, then publish month (newest first by default). Combine it with a further sort clause
 * (e.g. ExactTitle or the built-in ContentName) to order items inside one month.
 */
class PublishYearMonth extends SortClause
{
    public function __construct(string $sortDirection = Query::SORT_DESC)
    {
        parent::__construct('exp_publish_year_month', $sortDirection);
    }
}
