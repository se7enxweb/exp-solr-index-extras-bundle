<?php
/**
 * This file is part of the se7enxweb/exp-solr-index-extras-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpSolrIndexExtrasBundle\Text;

/**
 * Turns a title into the form stored in the exact-title field and used for matching it:
 * lower case, accents folded to ASCII where possible, punctuation removed, white space collapsed.
 *
 * "  The Quick-Brown Fox!  " and "the quick brown fox" both become "the quick brown fox".
 * The same normalizer runs at index time and at query time, so both sides always agree.
 */
class TitleNormalizer
{
    /** @var \Transliterator|null|false false = not checked yet */
    private $transliterator = false;

    public function normalize(string $title): string
    {
        $text = $this->fold($title);
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        // Everything that is not a letter or a digit separates words.
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function fold(string $text): string
    {
        if ($this->transliterator === false) {
            $this->transliterator = null;
            if (class_exists('Transliterator')) {
                $instance = \Transliterator::create('Any-Latin; Latin-ASCII');
                if ($instance instanceof \Transliterator) {
                    $this->transliterator = $instance;
                }
            }
        }
        if ($this->transliterator instanceof \Transliterator) {
            $folded = $this->transliterator->transliterate($text);

            return is_string($folded) ? $folded : $text;
        }

        return $text;
    }
}
