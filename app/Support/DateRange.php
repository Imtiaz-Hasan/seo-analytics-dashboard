<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * An inclusive [from, to] date range, plus helpers for the "previous period"
 * used in period-over-period comparisons on the dashboard.
 */
class DateRange
{
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {
    }

    /** Last N days, ending today minus the Search Console reporting lag. */
    public static function lastDays(int $days, int $lagDays = 3): self
    {
        $to = CarbonImmutable::today()->subDays($lagDays);

        return new self($to->subDays($days - 1), $to);
    }

    public static function make(string $from, string $to): self
    {
        return new self(
            CarbonImmutable::parse($from)->startOfDay(),
            CarbonImmutable::parse($to)->startOfDay(),
        );
    }

    public function days(): int
    {
        return $this->from->diffInDays($this->to) + 1;
    }

    /** The equally sized window immediately before this one. */
    public function previous(): self
    {
        $length = $this->days();

        return new self(
            $this->from->subDays($length),
            $this->from->subDay(),
        );
    }

    public function label(): string
    {
        return $this->from->toDateString().' to '.$this->to->toDateString();
    }
}
