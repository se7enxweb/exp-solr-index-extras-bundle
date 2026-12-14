<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Config;

use Ibexa\Contracts\Core\Persistence\Content\Type\Handler as ContentTypeHandler;

/**
 * Answers "is feature X enabled for this content type?" from the bundle configuration
 * (exp_solr_index_extras.content_types). The key "*" applies to every content type that has no own entry.
 */
class ContentTypeFeatures
{
    /** @var ContentTypeHandler|null */
    private $contentTypeHandler;

    /** @var array<string, array{features: string[], title_field: ?string}> */
    private $contentTypes;

    /** @var array<int, ?string> content type id => identifier */
    private $identifiers = [];

    /**
     * @param array<string, array{features: string[], title_field: ?string}> $contentTypes
     */
    public function __construct(?ContentTypeHandler $contentTypeHandler, array $contentTypes)
    {
        $this->contentTypeHandler = $contentTypeHandler;
        $this->contentTypes = $contentTypes;
    }

    public function isEnabled(int $contentTypeId, string $feature): bool
    {
        $settings = $this->settings($contentTypeId);

        return $settings !== null && in_array($feature, $settings['features'], true);
    }

    /** Field identifier that holds the title, or null to use the content name. */
    public function titleField(int $contentTypeId): ?string
    {
        $settings = $this->settings($contentTypeId);

        return $settings !== null ? $settings['title_field'] : null;
    }

    public function identifier(int $contentTypeId): ?string
    {
        if (!array_key_exists($contentTypeId, $this->identifiers)) {
            try {
                if ($this->contentTypeHandler === null) {
                    throw new \RuntimeException('No content type handler');
                }
                $this->identifiers[$contentTypeId] = $this->contentTypeHandler->load($contentTypeId)->identifier;
            } catch (\Exception $e) {
                $this->identifiers[$contentTypeId] = null;
            }
        }

        return $this->identifiers[$contentTypeId];
    }

    /**
     * @return array{features: string[], title_field: ?string}|null
     */
    private function settings(int $contentTypeId): ?array
    {
        $identifier = $this->identifier($contentTypeId);
        if ($identifier !== null && isset($this->contentTypes[$identifier])) {
            return $this->contentTypes[$identifier];
        }

        return $this->contentTypes['*'] ?? null;
    }
}
