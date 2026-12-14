<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Search;

/**
 * Names of the index fields this bundle writes. The Solr engine appends the type suffix from the field type
 * (StringField "_s", MultipleStringField "_ms", IntegerField "_i"), so the names in Solr are e.g. "exp_exact_title_s".
 */
final class FieldNames
{
    public const ANCESTOR_NAMES = 'exp_ancestor_names';
    public const RELATED_NAMES = 'exp_related_names';
    public const REVERSE_RELATED_NAMES = 'exp_reverse_related_names';
    public const EXACT_TITLE = 'exp_exact_title';
    public const PUBLISH_YEAR = 'exp_publish_year';
    public const PUBLISH_MONTH = 'exp_publish_month';

    /** Names as stored in Solr (with the type suffix), used by the query visitors. */
    public const SOLR_ANCESTOR_NAMES = 'exp_ancestor_names_ms';
    public const SOLR_RELATED_NAMES = 'exp_related_names_ms';
    public const SOLR_REVERSE_RELATED_NAMES = 'exp_reverse_related_names_ms';
    public const SOLR_EXACT_TITLE = 'exp_exact_title_s';
    public const SOLR_PUBLISH_YEAR = 'exp_publish_year_i';
    public const SOLR_PUBLISH_MONTH = 'exp_publish_month_i';

    /** The full text field of the Solr engine; values added here are found by a FullText criterion. */
    public const FULLTEXT = 'meta_content__text';

    /** Feature keys used in the configuration (content_types.<identifier>.features). */
    public const FEATURE_ANCESTOR_NAMES = 'ancestor_names';
    public const FEATURE_RELATION_NAMES = 'relation_names';
    public const FEATURE_EXACT_TITLE = 'exact_title';
    public const FEATURE_PUBLISH_DATE = 'publish_date';

    public const FEATURES = [
        self::FEATURE_ANCESTOR_NAMES,
        self::FEATURE_RELATION_NAMES,
        self::FEATURE_EXACT_TITLE,
        self::FEATURE_PUBLISH_DATE,
    ];

    private function __construct()
    {
    }
}
