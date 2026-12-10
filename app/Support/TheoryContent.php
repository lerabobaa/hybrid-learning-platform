<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_AttrDef_CSS_Composite;
use HTMLPurifier_AttrDef_CSS_Length;
use HTMLPurifier_AttrDef_CSS_Multiple;
use HTMLPurifier_AttrDef_CSS_Number;
use HTMLPurifier_AttrDef_CSS_Percentage;
use HTMLPurifier_AttrDef_Enum;
use HTMLPurifier_AttrDef_URI;
use HTMLPurifier_Config;

class TheoryContent
{
    public const MAX_LENGTH = 200_000;

    public static function hasContent(string $html): bool
    {
        return filled(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html))))
            || preg_match('/<(?:img|iframe)\s[^>]*\bsrc="/', $html);
    }

    public static function sanitize(string $html): string
    {
        static $purifier;

        $purifier ??= self::purifier();

        return $purifier->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('HTML.AllowedElements', [
            'article', 'section', 'aside', 'header', 'footer', 'div', 'p', 'span',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'br', 'hr', 'blockquote', 'pre', 'code',
            'strong', 'b', 'em', 'i', 'u', 's', 'del', 'sub', 'sup', 'small', 'mark', 'kbd',
            'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'a', 'figure', 'figcaption', 'img', 'iframe',
            'table', 'caption', 'colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        ]);
        $config->set('HTML.AllowedAttributes', [
            '*.style', '*.lang', '*.dir', 'a.href', 'a.title',
            'img.src', 'img.alt', 'img.title', 'img.width', 'img.height',
            'iframe.src', 'iframe.title', 'iframe.allowfullscreen',
            'div.data-youtube-video', 'ol.start', 'li.value',
            'th.colspan', 'th.rowspan', 'th.scope', 'td.colspan', 'td.rowspan', 'col.span', 'colgroup.span',
        ]);
        $config->set('HTML.SafeIframe', true);
        $config->set('URI.SafeIframeRegexp', '#^https://www\.youtube(?:-nocookie)?\.com/embed/[\w-]{11}(?:\?|$)#D');
        $config->set('URI.AllowedSchemes', ['https' => true, 'http' => true, 'mailto' => true]);
        $definition = $config->getHTMLDefinition(true);
        foreach (['article', 'section', 'aside', 'header', 'footer', 'figure', 'figcaption'] as $tag) {
            $definition->addElement($tag, 'Block', 'Flow', 'Common');
        }
        $definition->addElement('mark', 'Inline', 'Inline', 'Common');
        $definition->addAttribute('div', 'data-youtube-video', 'Text');
        $definition->addAttribute('iframe', 'allowfullscreen', 'Bool');
        $src = new HTMLPurifier_AttrDef_URI(true);
        $src->required = true;
        $definition->addAttribute('iframe', 'src', $src);

        $css = $config->getCSSDefinition();
        $size = new HTMLPurifier_AttrDef_CSS_Composite([
            new HTMLPurifier_AttrDef_CSS_Length('0'),
            new HTMLPurifier_AttrDef_CSS_Percentage(true),
        ]);
        $css->info['border-radius'] = new HTMLPurifier_AttrDef_CSS_Multiple($size);
        $css->info['gap'] = new HTMLPurifier_AttrDef_CSS_Multiple($size, 2);
        $css->info['row-gap'] = $css->info['column-gap'] = $size;
        $css->info['display'] = new HTMLPurifier_AttrDef_Enum(['block', 'inline', 'inline-block', 'flex', 'inline-flex', 'table', 'table-cell']);
        $css->info['flex-direction'] = new HTMLPurifier_AttrDef_Enum(['row', 'row-reverse', 'column', 'column-reverse']);
        $css->info['flex-wrap'] = new HTMLPurifier_AttrDef_Enum(['nowrap', 'wrap', 'wrap-reverse']);
        $css->info['flex-grow'] = $css->info['flex-shrink'] = new HTMLPurifier_AttrDef_CSS_Number(true);
        $css->info['flex-basis'] = new HTMLPurifier_AttrDef_CSS_Composite([$size, new HTMLPurifier_AttrDef_Enum(['auto'])]);
        $css->info['justify-content'] = new HTMLPurifier_AttrDef_Enum(['start', 'end', 'flex-start', 'flex-end', 'center', 'space-between', 'space-around', 'space-evenly']);
        $css->info['align-items'] = new HTMLPurifier_AttrDef_Enum(['start', 'end', 'flex-start', 'flex-end', 'center', 'baseline', 'stretch']);

        return new HTMLPurifier($config);
    }
}
