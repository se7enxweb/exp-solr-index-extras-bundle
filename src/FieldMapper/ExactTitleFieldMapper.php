<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content as SPIContent;
use Ibexa\Contracts\Core\Persistence\Content\Type\Handler as ContentTypeHandler;
use Ibexa\Contracts\Core\Search\Field;
use Ibexa\Contracts\Core\Search\FieldType\StringField;
use Ibexa\Contracts\Solr\FieldMapper\ContentTranslationFieldMapper;
use Se7enxweb\ExpSolrIndexExtrasBundle\Config\ContentTypeFeatures;
use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;
use Se7enxweb\ExpSolrIndexExtrasBundle\Text\TitleNormalizer;

/**
 * Content and location documents, per translation: the normalized title as ONE untokenized string, so a query
 * can ask "is the title exactly this?" and the exact-title boost can lift such hits above partial matches.
 *
 * Tag: ibexa.search.solr.field.mapper.block.translation (content document and every location document).
 * The title is the content name, or the field named in content_types.<identifier>.title_field.
 */
class ExactTitleFieldMapper extends ContentTranslationFieldMapper
{
    /** @var ContentTypeFeatures */
    private $features;

    /** @var ContentTypeHandler */
    private $contentTypeHandler;

    /** @var TitleNormalizer */
    private $normalizer;

    public function __construct(
        ContentTypeFeatures $features,
        ContentTypeHandler $contentTypeHandler,
        TitleNormalizer $normalizer
    ) {
        $this->features = $features;
        $this->contentTypeHandler = $contentTypeHandler;
        $this->normalizer = $normalizer;
    }

    public function accept(SPIContent $content, string $languageCode): bool
    {
        return $this->features->isEnabled(
            (int) $content->versionInfo->contentInfo->contentTypeId,
            FieldNames::FEATURE_EXACT_TITLE
        );
    }

    public function mapFields(SPIContent $content, string $languageCode): array
    {
        $title = $this->title($content, $languageCode);
        $normalized = $this->normalizer->normalize($title);

        return $normalized === '' ? [] : [new Field(FieldNames::EXACT_TITLE, $normalized, new StringField())];
    }

    private function title(SPIContent $content, string $languageCode): string
    {
        $contentTypeId = (int) $content->versionInfo->contentInfo->contentTypeId;
        $fieldIdentifier = $this->features->titleField($contentTypeId);
        if ($fieldIdentifier !== null) {
            $definitionId = null;
            foreach ($this->contentTypeHandler->load($contentTypeId)->fieldDefinitions as $definition) {
                if ($definition->identifier === $fieldIdentifier) {
                    $definitionId = $definition->id;
                    break;
                }
            }
            foreach ($content->fields as $field) {
                if ($field->fieldDefinitionId === $definitionId && $field->languageCode === $languageCode
                    && is_scalar($field->value->data) && (string) $field->value->data !== '') {
                    return (string) $field->value->data;
                }
            }
        }

        $names = $content->versionInfo->names;

        return (string) ($names[$languageCode] ?? $content->versionInfo->contentInfo->name);
    }
}
