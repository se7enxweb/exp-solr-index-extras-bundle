<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Solr\CriterionVisitor;

use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\Operator;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\CriterionInterface;
use Ibexa\Contracts\Solr\Query\CriterionVisitor;
use Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;
use Se7enxweb\ExpSolrIndexExtrasBundle\Text\TitleNormalizer;

/**
 * Turns the field criteria of this bundle into Solr query syntax.
 *
 * Registered twice, with the tags ibexa.search.solr.query.content.criterion.visitor and
 * ibexa.search.solr.query.location.criterion.visitor, so the criteria work in findContent() and findLocations().
 */
class IndexExtrasCriterionVisitor extends CriterionVisitor
{
    private const FIELDS = [
        Criterion\AncestorName::class => FieldNames::SOLR_ANCESTOR_NAMES,
        Criterion\RelatedName::class => FieldNames::SOLR_RELATED_NAMES,
        Criterion\ReverseRelatedName::class => FieldNames::SOLR_REVERSE_RELATED_NAMES,
        Criterion\ExactTitle::class => FieldNames::SOLR_EXACT_TITLE,
        Criterion\PublishYear::class => FieldNames::SOLR_PUBLISH_YEAR,
        Criterion\PublishMonth::class => FieldNames::SOLR_PUBLISH_MONTH,
    ];

    /** @var TitleNormalizer */
    private $normalizer;

    public function __construct(TitleNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    public function canVisit(CriterionInterface $criterion): bool
    {
        return isset(self::FIELDS[get_class($criterion)]);
    }

    public function visit(CriterionInterface $criterion, ?CriterionVisitor $subVisitor = null): string
    {
        /** @var \Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion $criterion */
        $field = self::FIELDS[get_class($criterion)];
        $values = is_array($criterion->value) ? array_values($criterion->value) : [$criterion->value];

        if ($criterion instanceof Criterion\IndexExtraIntegerCriterion) {
            return $this->visitInteger($field, (string) $criterion->operator, array_map('intval', $values));
        }

        $terms = [];
        foreach ($values as $value) {
            $value = (string) $value;
            if ($criterion instanceof Criterion\ExactTitle) {
                $value = $this->normalizer->normalize($value);
            }
            $terms[] = $field . ':' . self::quote($value);
        }

        return count($terms) === 1 ? $terms[0] : '(' . implode(' OR ', $terms) . ')';
    }

    /**
     * @param int[] $values
     */
    private function visitInteger(string $field, string $operator, array $values): string
    {
        switch ($operator) {
            case Operator::EQ:
                return $field . ':' . $values[0];
            case Operator::IN:
                return $field . ':(' . implode(' OR ', $values) . ')';
            case Operator::GT:
                return $field . ':{' . $values[0] . ' TO *]';
            case Operator::GTE:
                return $field . ':[' . $values[0] . ' TO *]';
            case Operator::LT:
                return $field . ':[* TO ' . $values[0] . '}';
            case Operator::LTE:
                return $field . ':[* TO ' . $values[0] . ']';
            case Operator::BETWEEN:
                return $field . ':[' . $values[0] . ' TO ' . $values[1] . ']';
        }

        throw new \InvalidArgumentException('Unsupported operator: ' . $operator);
    }

    /** Wraps a value in double quotes for Solr, escaping backslashes and quotes. */
    public static function quote(string $value): string
    {
        return '"' . addcslashes($value, '"\\') . '"';
    }
}
