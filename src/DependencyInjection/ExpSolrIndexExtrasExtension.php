<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class ExpSolrIndexExtrasExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter('exp_solr_index_extras.exact_title_boost', (float) $config['exact_title_boost']);
        $container->setParameter('exp_solr_index_extras.fulltext.ancestor_names', $config['fulltext']['ancestor_names']);
        $container->setParameter('exp_solr_index_extras.fulltext.related_names', $config['fulltext']['related_names']);
        $container->setParameter('exp_solr_index_extras.ancestors.skip_depth', $config['ancestors']['skip_depth']);
        $container->setParameter('exp_solr_index_extras.relations.limit', $config['relations']['limit']);
        $container->setParameter('exp_solr_index_extras.publish_date.timezone', (string) $config['publish_date']['timezone']);
        $container->setParameter('exp_solr_index_extras.content_types', $config['content_types']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }
}
