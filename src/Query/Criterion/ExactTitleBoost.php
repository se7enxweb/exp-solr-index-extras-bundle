<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion;

use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\Operator;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\Operator\Specifications;

/**
 * Scoring only, never filters: adds $boost to the score of documents whose normalized title equals the search
 * text, so exact title matches rank first. Use it in Query::$query (not $filter, filters do not score) and AND it
 * with the FullText criterion of the same text:
 *
 *     $query->query = new LogicalAnd([new FullText($text), new ExactTitleBoost($text, 50.0)]);
 *
 * $boost null = the configured default (exp_solr_index_extras.exact_title_boost).
 */
class ExactTitleBoost extends Criterion
{
    /** @var float|null */
    public $boost;

    public function __construct(string $text, ?float $boost = null)
    {
        $this->boost = $boost;
        parent::__construct(null, Operator::EQ, $text);
    }

    public function getSpecifications(): array
    {
        return [new Specifications(Operator::EQ, Specifications::FORMAT_SINGLE, Specifications::TYPE_STRING)];
    }
}
