<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\FieldMapper;

use Ibexa\Contracts\Core\Persistence\Content\Location;
use Ibexa\Contracts\Core\Persistence\Content\Location\Handler as LocationHandler;

/**
 * Finds the content ids of the ancestors of a location from its path string ("/1/2/54/60/").
 * Locations at a depth up to $skipDepth (1 = the tree root "Home" or "Exponential Platform") are left out.
 */
class AncestorResolver
{
    /** @var LocationHandler */
    private $locationHandler;

    /** @var int */
    private $skipDepth;

    public function __construct(LocationHandler $locationHandler, int $skipDepth)
    {
        $this->locationHandler = $locationHandler;
        $this->skipDepth = $skipDepth;
    }

    /**
     * @return int[] content ids, root first
     */
    public function ancestorContentIds(Location $location): array
    {
        $pathIds = array_values(array_filter(array_map('intval', explode('/', trim((string) $location->pathString, '/')))));
        // Drop the location itself; the path of location id 1 is the virtual root at depth 0.
        array_pop($pathIds);
        $ancestorIds = [];
        foreach ($pathIds as $depth => $locationId) {
            if ($depth > $this->skipDepth) {
                $ancestorIds[] = $locationId;
            }
        }
        if ($ancestorIds === []) {
            return [];
        }

        $contentIds = [];
        foreach ($this->locationHandler->loadList($ancestorIds) as $ancestor) {
            $contentIds[(int) $ancestor->id] = (int) $ancestor->contentId;
        }
        $ordered = [];
        foreach ($ancestorIds as $locationId) {
            if (isset($contentIds[$locationId])) {
                $ordered[] = $contentIds[$locationId];
            }
        }

        return $ordered;
    }
}
