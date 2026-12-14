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
 * Base for criteria on the integer fields of this bundle: EQ, IN, GT, GTE, LT, LTE and BETWEEN.
 */
abstract class IndexExtraIntegerCriterion extends Criterion
{
    /**
     * @param string|null $operator one of Operator::*, null = EQ for a single value, IN for a list
     * @param int|int[] $value
     */
    public function __construct($value, ?string $operator = null)
    {
        parent::__construct(null, $operator, $value);
    }

    public function getSpecifications(): array
    {
        $single = Specifications::FORMAT_SINGLE;
        $int = Specifications::TYPE_INTEGER;

        return [
            new Specifications(Operator::EQ, $single, $int),
            new Specifications(Operator::IN, Specifications::FORMAT_ARRAY, $int),
            new Specifications(Operator::GT, $single, $int),
            new Specifications(Operator::GTE, $single, $int),
            new Specifications(Operator::LT, $single, $int),
            new Specifications(Operator::LTE, $single, $int),
            new Specifications(Operator::BETWEEN, Specifications::FORMAT_ARRAY, $int, 2),
        ];
    }
}
