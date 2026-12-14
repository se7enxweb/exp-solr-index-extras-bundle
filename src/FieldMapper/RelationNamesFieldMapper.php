<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content as SPIContent;
use Ibexa\Contracts\Core\Persistence\Content\Handler as ContentHandler;
use Ibexa\Contracts\Core\Search\Field;
use Ibexa\Contracts\Core\Search\FieldType\MultipleStringField;
use Ibexa\Contracts\Core\Search\FieldType\TextField;
use Ibexa\Contracts\Solr\FieldMapper\ContentTranslationFieldMapper;
use Se7enxweb\ExpSolrIndexExtrasBundle\Config\ContentTypeFeatures;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;

/**
 * Content document, per translation: names of the content this content relates to (relation fields, embeds,
 * links) and of the content that relates to it (reverse relations), in the translation's language.
 *
 * Tag: ibexa.search.solr.field.mapper.content.translation.
 *
 * Reverse relations change when ANOTHER item is published. Reindex the targets after such a change, e.g. with
 * "exp:solr-index-extras:inspect <id> --reindex --with-relations".
 */
class RelationNamesFieldMapper extends ContentTranslationFieldMapper
{
    /** @var ContentTypeFeatures */
    private $features;

    /** @var ContentHandler */
    private $contentHandler;

    /** @var NameLookup */
    private $names;

    /** @var bool */
    private $addToFullText;

    /** @var int */
    private $limit;

    public function __construct(
        ContentTypeFeatures $features,
        ContentHandler $contentHandler,
        NameLookup $names,
        bool $addToFullText,
        int $limit
    ) {
        $this->features = $features;
        $this->contentHandler = $contentHandler;
        $this->names = $names;
        $this->addToFullText = $addToFullText;
        $this->limit = $limit;
    }

    public function accept(SPIContent $content, string $languageCode): bool
    {
        return $this->features->isEnabled(
            (int) $content->versionInfo->contentInfo->contentTypeId,
            FieldNames::FEATURE_RELATION_NAMES
        );
    }

    public function mapFields(SPIContent $content, string $languageCode): array
    {
        $contentId = (int) $content->versionInfo->contentInfo->id;
        $versionNo = (int) $content->versionInfo->versionNo;

        $relatedIds = [];
        foreach ($this->contentHandler->loadRelationList($contentId, $this->limit, 0, $versionNo) as $relation) {
            $relatedIds[] = (int) $relation->destinationContentId;
        }
        $reverseIds = [];
        foreach ($this->contentHandler->loadReverseRelationList($contentId, 0, $this->limit) as $relation) {
            $reverseIds[] = (int) $relation->sourceContentId;
        }

        $fields = [];
        $related = $this->names->names(array_diff($relatedIds, [$contentId]), $languageCode);
        $reverse = $this->names->names(array_diff($reverseIds, [$contentId]), $languageCode);
        if ($related !== []) {
            $fields[] = new Field(FieldNames::RELATED_NAMES, $related, new MultipleStringField());
        }
        if ($reverse !== []) {
            $fields[] = new Field(FieldNames::REVERSE_RELATED_NAMES, $reverse, new MultipleStringField());
        }
        if ($this->addToFullText && $related !== []) {
            $fields[] = new Field(FieldNames::FULLTEXT, implode(' ', $related), new TextField());
        }

        return $fields;
    }
}
