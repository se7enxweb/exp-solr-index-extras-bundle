<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion;

/**
 * Matches the publish month (1-12), e.g. new PublishMonth(3) or new PublishMonth([6, 8], Operator::BETWEEN).
 */
class PublishMonth extends IndexExtraIntegerCriterion
{
}
