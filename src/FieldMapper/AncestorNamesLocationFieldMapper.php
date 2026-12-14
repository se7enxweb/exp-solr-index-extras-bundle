<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content\Handler as ContentHandler;
use Ibexa\Contracts\Core\Persistence\Content\Location as SPILocation;
use Ibexa\Contracts\Core\Search\Field;
use Ibexa\Contracts\Core\Search\FieldType\MultipleStringField;
use Ibexa\Contracts\Solr\FieldMapper\LocationFieldMapper;
use Se7enxweb\ExpSolrIndexExtrasBundle\Config\ContentTypeFeatures;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;

/**
 * Location document: the names of the ancestors of this one location.
 *
 * Tag: ibexa.search.solr.field.mapper.location (location documents only).
 */
class AncestorNamesLocationFieldMapper extends LocationFieldMapper
{
    /** @var ContentTypeFeatures */
    private $features;

    /** @var ContentHandler */
    private $contentHandler;

    /** @var AncestorResolver */
    private $ancestors;

    /** @var NameLookup */
    private $names;

    public function __construct(
        ContentTypeFeatures $features,
        ContentHandler $contentHandler,
        AncestorResolver $ancestors,
        NameLookup $names
    ) {
        $this->features = $features;
        $this->contentHandler = $contentHandler;
        $this->ancestors = $ancestors;
        $this->names = $names;
    }

    public function accept(SPILocation $location): bool
    {
        try {
            $contentInfo = $this->contentHandler->loadContentInfo($location->contentId);
        } catch (\Exception $e) {
            return false;
        }

        return $this->features->isEnabled((int) $contentInfo->contentTypeId, FieldNames::FEATURE_ANCESTOR_NAMES);
    }

    public function mapFields(SPILocation $location): array
    {
        $names = $this->names->names($this->ancestors->ancestorContentIds($location));

        return $names === [] ? [] : [new Field(FieldNames::ANCESTOR_NAMES, $names, new MultipleStringField())];
    }
}
