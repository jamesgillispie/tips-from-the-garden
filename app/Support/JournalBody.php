<?php

namespace App\Support;

use DOMDocument;
use Illuminate\Support\Str;

class JournalBody
{
    /** Split rendered Markdown between complete blocks, keeping quotes and lists intact. */
    public static function splitForPhotos(string $html): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<meta charset="utf-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $before = $after = '';
        $paragraphs = 0;

        foreach ($document->getElementsByTagName('body')->item(0)->childNodes as $node) {
            if ($paragraphs < 2) {
                $before .= $document->saveHTML($node);
            } else {
                $after .= $document->saveHTML($node);
            }

            if ($node->nodeName === 'p') {
                $paragraphs++;
            }
        }

        return [$before, $after];
    }

    public static function openingLine(string $html): string
    {
        // Some entries open with a Markdown heading. Prefer the first line of prose.
        preg_match('~<p>(.*?)</p>~s', $html, $paragraph);
        $text = html_entity_decode(strip_tags($paragraph[1] ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::before(trim($text), "\n"), 160);
    }
}
