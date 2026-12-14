<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Query\Criterion;

/**
 * Matches content whose normalized title equals the normalized value: new ExactTitle("the quick-brown fox!")
 * finds "The Quick Brown Fox". Case, accents, punctuation and extra spaces do not matter; extra words do.
 */
class ExactTitle extends IndexExtraStringCriterion
{
}
