<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content\Handler as ContentHandler;

/**
 * Loads content names for a list of content ids in one call, in a given language with the main name as fallback.
 */
class NameLookup
{
    /** @var ContentHandler */
    private $contentHandler;

    public function __construct(ContentHandler $contentHandler)
    {
        $this->contentHandler = $contentHandler;
    }

    /**
     * @param int[] $contentIds
     *
     * @return string[] unique names, in the order of $contentIds
     */
    public function names(array $contentIds, ?string $languageCode = null): array
    {
        $contentIds = array_values(array_unique(array_map('intval', $contentIds)));
        if ($contentIds === []) {
            return [];
        }

        $translated = [];
        if ($languageCode !== null) {
            try {
                foreach ($this->contentHandler->loadVersionInfoList($contentIds) as $versionInfo) {
                    $id = (int) $versionInfo->contentInfo->id;
                    if (isset($versionInfo->names[$languageCode]) && $versionInfo->names[$languageCode] !== '') {
                        $translated[$id] = (string) $versionInfo->names[$languageCode];
                    }
                }
            } catch (\Exception $e) {
                // Fall back to the main names below.
            }
        }

        $infos = $this->contentHandler->loadContentInfoList($contentIds);
        $names = [];
        foreach ($contentIds as $id) {
            $name = $translated[$id] ?? (isset($infos[$id]) ? (string) $infos[$id]->name : '');
            if ($name !== '') {
                $names[$name] = true;
            }
        }

        return array_keys($names);
    }
}
