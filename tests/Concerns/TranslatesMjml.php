<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Converter\Translation\Translation;
use Bjnstnkvc\Mjml\Converter\Translation\Translator;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Illuminate\Support\Str;

trait TranslatesMjml
{
    /**
     * Translate an email, or what goes in its body.
     */
    protected function translate(string $mjml, Syntax $syntax): Translation
    {
        $email = Str::contains($mjml, '<mjml') ? $mjml : "<mjml><mj-body>{$mjml}</mj-body></mjml>";
        $script = Script::read($email, $syntax);

        return Translator::translate(Parser::parse($script->contents), $script, $syntax);
    }

    /**
     * Write the body of a translated email without indentation.
     */
    protected function body(Translation $translation): string
    {
        return Str::of(Writer::translation($translation))
            ->match('~<mj-body>\n(.*)\n    </mj-body>~s')
            ->replaceMatches('~^ {8}~m', '')
            ->toString();
    }

    /**
     * Write the body of a translated email on one line.
     */
    protected function line(Translation $translation): string
    {
        return Str::of($this->body($translation))
            ->replaceMatches(['~>\n\s+~', '~\n\s*(?=</|css-class|>)~'], ['>', ''])
            ->toString();
    }
}
