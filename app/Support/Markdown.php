<?php

namespace App\Support;

use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Notes, scope, diagnosis and work performed are stored as plain text and shown as Markdown.
 *
 * Safe for anything a user typed: raw HTML is escaped (shown as text, never run), and
 * javascript:/vbscript:/data: links are dropped. Single line breaks stay line breaks, so notes
 * written before Markdown look the same as before. GitHub flavour adds tables, ~~strike~~,
 * task lists (- [ ] / - [x]) and bare URLs becoming links.
 */
class Markdown
{
    private static ?GithubFlavoredMarkdownConverter $converter = null;

    /**
     * The text as HTML, ready to print with {!! !!}. '' for empty text.
     */
    public static function toHtml($text): string
    {
        $text = (string) $text;
        if (trim($text) === '') {
            return '';
        }

        $html = (string) self::converter()->convert($text);

        // Links open in a new tab, so the record stays open.
        return preg_replace('/<a href="(?!#)/', '<a target="_blank" rel="noopener noreferrer" href="', $html);
    }

    /**
     * The text with Markdown marks removed, on one line, for table cells and summaries.
     */
    public static function toPlain($text): string
    {
        $plain = html_entity_decode(strip_tags(self::toHtml($text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $plain));
    }

    private static function converter(): GithubFlavoredMarkdownConverter
    {
        return self::$converter ??= new GithubFlavoredMarkdownConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }
}
