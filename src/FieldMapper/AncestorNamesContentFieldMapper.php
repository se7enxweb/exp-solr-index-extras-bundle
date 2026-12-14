<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content as SPIContent;
use Ibexa\Contracts\Core\Persistence\Content\Location\Handler as LocationHandler;
use Ibexa\Contracts\Core\Search\Field;
use Ibexa\Contracts\Core\Search\FieldType\MultipleStringField;
use Ibexa\Contracts\Core\Search\FieldType\TextField;
use Ibexa\Contracts\Solr\FieldMapper\ContentFieldMapper;
use Se7enxweb\ExpSolrIndexExtrasBundle\Config\ContentTypeFeatures;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;

/**
 * Content document: the names of the ancestors of ALL locations of the content ("Products", "Bikes" ...).
 *
 * Tag: ibexa.search.solr.field.mapper.content (content documents only). The location documents get the
 * ancestors of their own location from AncestorNamesLocationFieldMapper.
 */
class AncestorNamesContentFieldMapper extends ContentFieldMapper
{
    /** @var ContentTypeFeatures */
    private $features;

    /** @var LocationHandler */
    private $locationHandler;

    /** @var AncestorResolver */
    private $ancestors;

    /** @var NameLookup */
    private $names;

    /** @var bool */
    private $addToFullText;

    public function __construct(
        ContentTypeFeatures $features,
        LocationHandler $locationHandler,
        AncestorResolver $ancestors,
        NameLookup $names,
        bool $addToFullText
    ) {
        $this->features = $features;
        $this->locationHandler = $locationHandler;
        $this->ancestors = $ancestors;
        $this->names = $names;
        $this->addToFullText = $addToFullText;
    }

    public function accept(SPIContent $content): bool
    {
        return $this->features->isEnabled(
            (int) $content->versionInfo->contentInfo->contentTypeId,
            FieldNames::FEATURE_ANCESTOR_NAMES
        );
    }

    public function mapFields(SPIContent $content): array
    {
        $contentIds = [];
        foreach ($this->locationHandler->loadLocationsByContent($content->versionInfo->contentInfo->id) as $location) {
            foreach ($this->ancestors->ancestorContentIds($location) as $contentId) {
                $contentIds[] = $contentId;
            }
        }
        $names = $this->names->names($contentIds);
        if ($names === []) {
            return [];
        }

        $fields = [new Field(FieldNames::ANCESTOR_NAMES, $names, new MultipleStringField())];
        if ($this->addToFullText) {
            $fields[] = new Field(FieldNames::FULLTEXT, implode(' ', $names), new TextField());
        }

        return $fields;
    }
}
