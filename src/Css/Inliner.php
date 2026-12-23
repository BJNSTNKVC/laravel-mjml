<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

class Inliner
{
    /**
     * Put CSS on the elements it matches, as MJML does.
     */
    public static function inline(string $html, string $css): string
    {
        $rules = Rule::parse($css);

        if ($rules === []) {
            return $html;
        }

        $document = new Document($html);

        foreach ($rules as $rule) {
            foreach ($document->select($rule->selector) as $element) {
                $element->apply($rule);
            }
        }

        return $document->toHtml();
    }
}
