<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content as SPIContent;
use Ibexa\Contracts\Core\Search\Field;
use Ibexa\Contracts\Core\Search\FieldType\IntegerField;
use Ibexa\Contracts\Solr\FieldMapper\ContentFieldMapper;
use Se7enxweb\ExpSolrIndexExtrasBundle\Config\ContentTypeFeatures;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;

/**
 * Content and location documents: publish year and month as integers, for archive filters ("2026", "2026/03")
 * and facets without date math in every query.
 *
 * Tag: ibexa.search.solr.field.mapper.block (content document and every location document).
 * The time zone used to cut the timestamp into year and month is configurable (default: PHP's default).
 */
class PublishDateFieldMapper extends ContentFieldMapper
{
    /** @var ContentTypeFeatures */
    private $features;

    /** @var string */
    private $timezone;

    public function __construct(ContentTypeFeatures $features, string $timezone)
    {
        $this->features = $features;
        $this->timezone = $timezone;
    }

    public function accept(SPIContent $content): bool
    {
        return $content->versionInfo->contentInfo->publicationDate > 0 && $this->features->isEnabled(
            (int) $content->versionInfo->contentInfo->contentTypeId,
            FieldNames::FEATURE_PUBLISH_DATE
        );
    }

    public function mapFields(SPIContent $content): array
    {
        $zone = new \DateTimeZone($this->timezone !== '' ? $this->timezone : date_default_timezone_get());
        $date = (new \DateTimeImmutable('@' . (int) $content->versionInfo->contentInfo->publicationDate))->setTimezone($zone);

        return [
            new Field(FieldNames::PUBLISH_YEAR, (int) $date->format('Y'), new IntegerField()),
            new Field(FieldNames::PUBLISH_MONTH, (int) $date->format('n'), new IntegerField()),
        ];
    }
}
