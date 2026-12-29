<?php

namespace App\Domain\Recommendations;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PriceHistory
{
    /** Latest known EOD revision per security, before any price filter. */
    public function latestQuotes(CarbonImmutable $cutoff): Builder
    {
        return DB::table('price_bars')->where('provider', 'tiingo')->where('known_at', '<=', $cutoff)
            ->where('session_date', '<=', $this->lastSession($cutoff))
            ->select('id', 'security_id', 'session_date', 'close')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY session_date DESC, revision DESC, id DESC) as latest_rank');
    }

    private function lastSession(CarbonImmutable $cutoff): string
    {
        $market = $cutoff->setTimezone('America/New_York');

        return ($market->hour < 16 ? $market->subDay() : $market)->toDateString();
    }

    /** @return array{bars: list<array<string, mixed>>, ids: list<int>}|null */
    public function read(int $security, CarbonImmutable $cutoff, string $from, int $limit, bool $latest = true): ?array
    {
        $lastSession = $this->lastSession($cutoff);
        $ranked = DB::table('price_bars')->where('security_id', $security)->where('provider', 'tiingo')
            ->where('known_at', '<=', $cutoff)->whereBetween('session_date', [$from, $lastSession])
            ->select('id', 'session_date', 'close', 'split_factor', 'dividend', 'volume')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY session_date ORDER BY revision DESC, id DESC) as observation_rank');
        $rows = DB::query()->fromSub($ranked, 'observations')->where('observation_rank', 1)
            ->orderBy('session_date', $latest ? 'desc' : 'asc')->limit($limit)->get()->sortBy('session_date');
        $bars = [];
        $ids = [];
        $previous = null;
        foreach ($rows as $row) {
            $date = CarbonImmutable::parse($row->session_date);
            if ($row->split_factor === null || $row->dividend === null || ((float) $row->split_factor !== 1.0 && (float) $row->dividend !== 0.0) || ($previous && $previous->diffInDays($date) > 7)) {
                return null;
            }
            $bars[] = ['date' => $row->session_date, 'close' => (string) $row->close, 'split' => (string) $row->split_factor, 'dividend' => (string) $row->dividend, 'volume' => (int) $row->volume];
            $ids[] = (int) $row->id;
            $previous = $date;
        }

        if (count($bars) > 1) {
            $first = CarbonImmutable::parse($bars[0]['date']);
            $last = CarbonImmutable::parse($bars[array_key_last($bars)]['date']);
            $weekdays = (int) $first->diffInWeekdays($last) + 1;
            if (count($bars) < (int) ceil($weekdays * 0.85)) {
                return null;
            }
        }

        return ['bars' => $bars, 'ids' => $ids];
    }
}
