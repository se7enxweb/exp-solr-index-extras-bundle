<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\DependencyInjection;

use Se7enxweb\ExpSolrIndexExtrasBundle\Search\FieldNames;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * exp_solr_index_extras:
 *     exact_title_boost: 50          # score bonus of an exact title match (ExactTitleBoost, ExactFirstSearch)
 *     fulltext: { ancestor_names: false, related_names: false }   # also add these names to the full text
 *     ancestors: { skip_depth: 1 }   # leave out the tree root (depth 1) from ancestor names
 *     relations: { limit: 200 }      # most relations / reverse relations read per item
 *     publish_date: { timezone: '' } # '' = PHP default time zone
 *     content_types:
 *         article: { features: [ancestor_names, relation_names, exact_title, publish_date] }
 *         product: { features: [exact_title], title_field: product_name }
 *         '*':     { features: [exact_title] }      # every other content type
 */
class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('exp_solr_index_extras');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->floatNode('exact_title_boost')->defaultValue(50.0)->min(0.0)->end()
                ->arrayNode('fulltext')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('ancestor_names')->defaultFalse()->end()
                        ->booleanNode('related_names')->defaultFalse()->end()
                    ->end()
                ->end()
                ->arrayNode('ancestors')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('skip_depth')->defaultValue(1)->min(0)->end()
                    ->end()
                ->end()
                ->arrayNode('relations')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('limit')->defaultValue(200)->min(1)->end()
                    ->end()
                ->end()
                ->arrayNode('publish_date')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('timezone')->defaultValue('')->end()
                    ->end()
                ->end()
                ->arrayNode('content_types')
                    ->useAttributeAsKey('identifier')
                    ->arrayPrototype()
                        ->children()
                            ->arrayNode('features')
                                ->scalarPrototype()
                                    ->validate()
                                        ->ifNotInArray(FieldNames::FEATURES)
                                        ->thenInvalid('Unknown feature %s, use one of: ' . implode(', ', FieldNames::FEATURES))
                                    ->end()
                                ->end()
                            ->end()
                            ->scalarNode('title_field')->defaultNull()->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
