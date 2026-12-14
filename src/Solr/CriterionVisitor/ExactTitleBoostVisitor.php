<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Solr\CriterionVisitor;

use Ibexa\Contracts\Core\Repository\Values\Content\Query\CriterionInterface;
use Ibexa\Contracts\Solr\Query\CriterionVisitor;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion\ExactTitleBoost;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;
use Se7enxweb\ExpSolrIndexExtrasBundle\Text\TitleNormalizer;

/**
 * ExactTitleBoost -> (exp_exact_title_s:"<normalized>"^=<boost> OR *:*^=0)
 *
 * The "^=" constant-score syntax gives an exact title match a fixed bonus and every other document zero, so the
 * clause never removes a hit: ANDed with a FullText criterion it only re-orders what the full text found.
 */
class ExactTitleBoostVisitor extends CriterionVisitor
{
    /** @var TitleNormalizer */
    private $normalizer;

    /** @var float */
    private $defaultBoost;

    public function __construct(TitleNormalizer $normalizer, float $defaultBoost)
    {
        $this->normalizer = $normalizer;
        $this->defaultBoost = $defaultBoost;
    }

    public function canVisit(CriterionInterface $criterion): bool
    {
        return $criterion instanceof ExactTitleBoost;
    }

    public function visit(CriterionInterface $criterion, ?CriterionVisitor $subVisitor = null): string
    {
        /** @var ExactTitleBoost $criterion */
        $text = is_array($criterion->value) ? (string) reset($criterion->value) : (string) $criterion->value;
        $normalized = $this->normalizer->normalize($text);
        if ($normalized === '') {
            return '*:*';
        }
        $boost = $criterion->boost !== null ? $criterion->boost : $this->defaultBoost;

        return sprintf(
            '(%s:%s^=%s OR *:*^=0)',
            FieldNames::SOLR_EXACT_TITLE,
            IndexExtrasCriterionVisitor::quote($normalized),
            rtrim(rtrim(sprintf('%.4F', max(0.0, $boost)), '0'), '.')
        );
    }
}
