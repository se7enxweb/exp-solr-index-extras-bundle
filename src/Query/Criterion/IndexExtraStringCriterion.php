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
 * Base for criteria on the string fields of this bundle: EQ with one value, IN with a list.
 * Matching ignores case (the Solr "string" type lower-cases both sides).
 */
abstract class IndexExtraStringCriterion extends Criterion
{
    /**
     * @param string|string[] $value
     */
    public function __construct($value)
    {
        parent::__construct(null, is_array($value) ? Operator::IN : Operator::EQ, $value);
    }

    public function getSpecifications(): array
    {
        return [
            new Specifications(Operator::EQ, Specifications::FORMAT_SINGLE, Specifications::TYPE_STRING),
            new Specifications(Operator::IN, Specifications::FORMAT_ARRAY, Specifications::TYPE_STRING),
        ];
    }
}
