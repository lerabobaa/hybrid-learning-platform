<?php

namespace App\Support\MathAi;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Renders Markdown that contains LaTeX formulas ($…$, $$…$$).
 *
 * Formulas are cut out before Markdown runs (so backslashes and underscores survive), then put back as escaped text
 * for KaTeX to render in the browser. Raw HTML in the source is escaped and unsafe links are dropped.
 */
class MathMarkdown
{
    private const FORMULA = '/\$\$.+?\$\$|(?<![\\\\$])\$(?!\s)[^$\n]+?(?<![\s\\\\])\$/s';

    public static function render(string $source): HtmlString
    {
        if (trim($source) === '') {
            return new HtmlString('');
        }

        $formulas = [];
        $token = 'MATHAIFORMULA'.Str::random(8).'X';

        $text = preg_replace_callback(self::FORMULA, function (array $match) use (&$formulas, $token) {
            $formulas[] = $match[0];

            return $token.(count($formulas) - 1).'X';
        }, $source);

        $html = Str::markdown($text, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        $html = preg_replace_callback('/'.$token.'(\d+)X/', fn (array $match) => e($formulas[(int) $match[1]]), $html);

        return new HtmlString(trim($html));
    }
}
