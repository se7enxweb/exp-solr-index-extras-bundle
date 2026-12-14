<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Command;

use Ibexa\Contracts\Core\Persistence\Handler as PersistenceHandler;
use Ibexa\Contracts\Core\Search\Handler as SearchHandler;
use Ibexa\Contracts\Solr\FieldMapper\ContentFieldMapper;
use Ibexa\Contracts\Solr\FieldMapper\ContentTranslationFieldMapper;
use Ibexa\Contracts\Solr\FieldMapper\LocationFieldMapper;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows the extra index fields this bundle computes for content items (as JSON), and optionally reindexes them.
 *
 *   php bin/console exp:solr-index-extras:inspect 57 58
 *   php bin/console exp:solr-index-extras:inspect --subtree=60 --reindex --with-relations
 *
 * --with-relations also reindexes the content the items relate to, whose reverse-related names changed.
 * A full or ranged reindex of everything is the platform's own reindex command.
 */
class InspectCommand extends Command
{
    /** @var PersistenceHandler */
    private $persistence;

    /** @var SearchHandler */
    private $searchHandler;

    /** @var iterable<ContentFieldMapper|ContentTranslationFieldMapper|LocationFieldMapper> */
    private $mappers;

    /**
     * @param iterable<ContentFieldMapper|ContentTranslationFieldMapper|LocationFieldMapper> $mappers
     */
    public function __construct(PersistenceHandler $persistence, SearchHandler $searchHandler, iterable $mappers)
    {
        $this->persistence = $persistence;
        $this->searchHandler = $searchHandler;
        $this->mappers = $mappers;
        parent::__construct('exp:solr-index-extras:inspect');
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Shows the extra Solr fields of content items as JSON and optionally reindexes them')
            ->addArgument('content-ids', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'Content ids')
            ->addOption('subtree', null, InputOption::VALUE_REQUIRED, 'Location id: all content in this subtree')
            ->addOption('reindex', null, InputOption::VALUE_NONE, 'Reindex the items in the search engine')
            ->addOption('with-relations', null, InputOption::VALUE_NONE, 'With --reindex: also reindex related content')
            ->addOption('quiet-json', null, InputOption::VALUE_NONE, 'Do not print the JSON (use with --reindex)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $ids = array_map('intval', (array) $input->getArgument('content-ids'));
        if ($input->getOption('subtree') !== null) {
            foreach ($this->persistence->locationHandler()->loadSubtreeIds((int) $input->getOption('subtree')) as $contentId) {
                $ids[] = (int) $contentId;
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            $output->writeln('<error>Give content ids or --subtree=<location id>.</error>');

            return 1;
        }

        $contentHandler = $this->persistence->contentHandler();
        $report = [];
        $toIndex = [];
        foreach ($ids as $id) {
            try {
                $info = $contentHandler->loadContentInfo($id);
                $content = $contentHandler->load($id, $info->currentVersionNo);
            } catch (\Exception $e) {
                $report[$id] = ['error' => $e->getMessage()];
                continue;
            }
            $toIndex[$id] = $content;
            $report[$id] = $this->describe($content);
            if ($input->getOption('with-relations')) {
                foreach ($contentHandler->loadRelationList($id, 1000, 0, (int) $info->currentVersionNo) as $relation) {
                    $toIndex[(int) $relation->destinationContentId] = null;
                }
            }
        }

        if (!$input->getOption('quiet-json')) {
            $output->writeln((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        if ($input->getOption('reindex')) {
            $count = 0;
            foreach ($toIndex as $id => $content) {
                try {
                    if ($content === null) {
                        $info = $contentHandler->loadContentInfo($id);
                        $content = $contentHandler->load($id, $info->currentVersionNo);
                    }
                    $this->searchHandler->indexContent($content);
                    foreach ($this->persistence->locationHandler()->loadLocationsByContent($id) as $location) {
                        $this->searchHandler->indexLocation($location);
                    }
                    ++$count;
                } catch (\Exception $e) {
                    $output->writeln(sprintf('<error>Content %d: %s</error>', $id, $e->getMessage()));
                }
            }
            if (method_exists($this->searchHandler, 'commit')) {
                $this->searchHandler->commit(true);
            }
            $output->writeln(sprintf('<info>Reindexed %d content item(s).</info>', $count));
        }

        return 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(\Ibexa\Contracts\Core\Persistence\Content $content): array
    {
        $languages = $content->versionInfo->languageCodes;
        $result = ['name' => $content->versionInfo->contentInfo->name, 'content' => [], 'locations' => []];
        foreach ($this->mappers as $mapper) {
            if ($mapper instanceof ContentFieldMapper && $mapper->accept($content)) {
                $this->collect($result['content'], $mapper->mapFields($content));
            } elseif ($mapper instanceof ContentTranslationFieldMapper) {
                foreach ($languages as $language) {
                    if ($mapper->accept($content, $language)) {
                        $this->collect($result['content'], $mapper->mapFields($content, $language), $language);
                    }
                }
            } elseif ($mapper instanceof LocationFieldMapper) {
                foreach ($this->persistence->locationHandler()->loadLocationsByContent($content->versionInfo->contentInfo->id) as $location) {
                    if ($mapper->accept($location)) {
                        $key = 'location ' . $location->id;
                        if (!isset($result['locations'][$key])) {
                            $result['locations'][$key] = [];
                        }
                        $this->collect($result['locations'][$key], $mapper->mapFields($location));
                    }
                }
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $target
     * @param \Ibexa\Contracts\Core\Search\Field[] $fields
     */
    private function collect(array &$target, array $fields, ?string $language = null): void
    {
        foreach ($fields as $field) {
            $key = $field->getName() . ($language !== null ? ' [' . $language . ']' : '');
            $target[$key] = $field->getValue();
        }
    }
}
