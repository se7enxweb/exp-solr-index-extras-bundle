<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Extra Solr index fields for Exponential Platform: ancestor names, relation names, a normalized exact title and the
 * publish year/month, with criteria, sort clauses and an exact-title boost to query them.
 */
class ExpSolrIndexExtrasBundle extends Bundle
{
}
