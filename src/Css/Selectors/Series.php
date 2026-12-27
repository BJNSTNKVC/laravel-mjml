<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors;

use Bjnstnkvc\Mjml\Exceptions\InvalidSelector;
use Illuminate\Support\Str;

class Series
{
    /**
     * Pattern of a series.
     */
    private const string PATTERN = '~^(?:(?<step>[+-]?\d*)n(?:\s*(?<sign>[+-])\s*(?<offset>\d+))?|(?<position>[+-]?\d+))$~Di';

    /**
     * Highest number that makes a difference.
     */
    private const int LIMIT = 1_000_000;

    /**
     * Create a new series.
     *
     * @param  int  $step  Distance between two positions.
     * @param  int  $offset  Position the series starts from.
     */
    private function __construct(
        public readonly int $step,
        public readonly int $offset,
    ) {
        //
    }

    /**
     * Read a series of positions.
     */
    public static function parse(string $series): self
    {
        $series = match (Str::lower($series)) {
            'odd' => '2n+1',
            'even' => '2n',
            default => $series,
        };

        if (preg_match(self::PATTERN, $series, $match, PREG_UNMATCHED_AS_NULL) !== 1) {
            throw new InvalidSelector($series);
        }

        if ($match['position'] !== null) {
            return new self(0, self::number($match['position']));
        }

        $step = in_array($match['step'], ['', '+', '-'], true) ? "{$match['step']}1" : (string) $match['step'];

        return new self(self::number($step), self::number("{$match['sign']}{$match['offset']}"));
    }

    /**
     * Whether a position is part of the series.
     */
    public function includes(int $position): bool
    {
        $distance = $position - $this->offset;

        if ($this->step === 0) {
            return $distance === 0;
        }

        return $distance % $this->step === 0 && intdiv($distance, $this->step) >= 0;
    }

    /**
     * Read a number, up to the limit on either side.
     */
    private static function number(string $number): int
    {
        return max(-self::LIMIT, min(self::LIMIT, (int) $number));
    }
}
