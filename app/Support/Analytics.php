<?php

namespace App\Support;

use App\Models\Content;
use App\Models\MediaItem;
use App\Models\Message;
use App\Models\Page;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard analytics engine.
 *
 * Produces aggregated, filter-aware metrics for the Overview module from the
 * application's real tables (contents, messages, media, pages). Nothing is
 * fabricated or randomised — when a period has no data the payload reports
 * genuine zeros and empty flags instead of invented values.
 *
 * Time semantics:
 *  - Contents are placed on their editorial `date` column (falling back to the
 *    creation date when it is empty), because that is the date the content
 *    belongs to on the site.
 *  - Messages and media are event streams, so they use `created_at`.
 *
 * Both the dashboard view and the JSON/CSV endpoint share this class so the two
 * never drift apart.
 */
class Analytics
{
    /** Cache TTL (seconds) for an identical analytics request. */
    public const CACHE_TTL = 60;

    /** Hard ceiling on the analysable range to protect the database. */
    private const MAX_DAYS = 1096;

    /**
     * Normalise an incoming request into a validated parameter set.
     */
    public function params(Request $request): array
    {
        $preset = (string) $request->query('preset', '30d');
        [$from, $to] = $this->resolveRange($preset, $request->query('from'), $request->query('to'));

        $type = (string) $request->query('type', 'all');
        if ($type !== 'all' && ! array_key_exists($type, Content::TYPES)) {
            $type = 'all';
        }

        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'published', 'draft'], true)) {
            $status = 'all';
        }

        $granularity = (string) $request->query('granularity', '');
        if (! in_array($granularity, ['day', 'week', 'month'], true)) {
            $granularity = $this->autoGranularity($from, $to);
        }

        return [
            'preset' => $preset,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'type' => $type,
            'status' => $status,
            'granularity' => $granularity,
            'compare' => $request->boolean('compare', true),
        ];
    }

    /**
     * Build the analytics payload with a short-lived cache in front of it.
     */
    public function cached(array $params): array
    {
        return Cache::remember(
            'analytics:'.md5(json_encode($params)),
            now()->addSeconds(self::CACHE_TTL),
            fn () => $this->build($params)
        );
    }

    /**
     * Resolve a preset (or custom from/to) into a validated [Carbon, Carbon] pair.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveRange(string $preset, ?string $rawFrom, ?string $rawTo): array
    {
        $today = Carbon::today();

        switch ($preset) {
            case 'today':
                $from = $to = $today->copy();
                break;
            case 'yesterday':
                $from = $to = $today->copy()->subDay();
                break;
            case '7d':
                $from = $today->copy()->subDays(6);
                $to = $today->copy();
                break;
            case '90d':
                $from = $today->copy()->subDays(89);
                $to = $today->copy();
                break;
            case 'this_month':
                $from = $today->copy()->startOfMonth();
                $to = $today->copy();
                break;
            case 'last_month':
                $from = $today->copy()->subMonthNoOverflow()->startOfMonth();
                $to = $today->copy()->subMonthNoOverflow()->endOfMonth();
                break;
            case 'this_year':
                $from = $today->copy()->startOfYear();
                $to = $today->copy();
                break;
            case 'custom':
                try {
                    $from = $rawFrom ? Carbon::parse($rawFrom)->startOfDay() : $today->copy()->subDays(29);
                    $to = $rawTo ? Carbon::parse($rawTo)->startOfDay() : $today->copy();
                } catch (\Throwable) {
                    $from = $today->copy()->subDays(29);
                    $to = $today->copy();
                }
                break;
            case '30d':
            default:
                $from = $today->copy()->subDays(29);
                $to = $today->copy();
                break;
        }

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        // Clamp extremes so a crafted request cannot scan the whole table.
        if ($to->diffInDays($from) > self::MAX_DAYS) {
            $from = $to->copy()->subDays(self::MAX_DAYS);
        }

        return [$from, $to];
    }

    private function autoGranularity(Carbon $from, Carbon $to): string
    {
        $days = $from->diffInDays($to);

        return match (true) {
            $days <= 31 => 'day',
            $days <= 120 => 'week',
            default => 'month',
        };
    }

    /* ----------------------------------------------------------------
     | Payload assembly
     | ---------------------------------------------------------------- */

    public function build(array $params): array
    {
        $from = Carbon::parse($params['from']);
        $to = Carbon::parse($params['to']);
        $granularity = $params['granularity'];

        // Equal-length previous period, immediately preceding the current one.
        $span = $from->diffInDays($to) + 1;
        $prevTo = $from->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($span - 1);

        $typeFilter = $params['type'] !== 'all' ? $params['type'] : null;
        $statusFilter = $params['status'] !== 'all' ? $params['status'] : null;

        // --- Content aggregates ---------------------------------------------
        $contentMatrix = $this->contentMatrix($from, $to);
        $prevByType = $this->contentByType($prevFrom, $prevTo);
        $prevByStatus = $this->contentByStatus($prevFrom, $prevTo);

        // --- Daily aggregates (range) ---------------------------------------
        $contentDaily = $this->dailyCount('contents', $this->contentDateExpr(), $from, $to, function ($q) use ($typeFilter, $statusFilter) {
            if ($typeFilter) {
                $q->where('type', $typeFilter);
            }
            if ($statusFilter) {
                $q->where('status', $statusFilter);
            }
        });
        $messagesDaily = $this->dailyCount('messages', $this->dateExpr('created_at'), $from, $to);
        $mediaDaily = $this->dailyCount('media', $this->dateExpr('created_at'), $from, $to);

        // --- Previous period totals -----------------------------------------
        $contentPrevTotal = array_sum($prevByType);
        $messagesPrevTotal = Message::whereBetween('created_at', [$prevFrom->copy()->startOfDay(), $prevTo->copy()->endOfDay()])->count();
        $mediaPrevTotal = MediaItem::whereBetween('created_at', [$prevFrom->copy()->startOfDay(), $prevTo->copy()->endOfDay()])->count();

        // --- Distribution datasets ------------------------------------------
        $distByType = $this->distributionByType($from, $to, $statusFilter);
        $distByStatus = $this->distributionByStatus($from, $to, $typeFilter);
        $distMessages = $this->distributionMessages($from, $to);
        $distMedia = $this->distributionMedia($from, $to);

        // --- Comparison (current vs previous, by type) ----------------------
        $currentByType = $this->contentByType($from, $to);

        // --- Series ----------------------------------------------------------
        $trend = $this->trendSeries($from, $to, $granularity, $contentDaily, $messagesDaily, $mediaDaily);
        $spark = $this->sparkSeries($from, $to, $contentDaily, $messagesDaily, $mediaDaily);

        // --- KPIs ------------------------------------------------------------
        $contentCurrent = array_sum(array_map('array_sum', $contentMatrix));
        $publishedCurrent = $this->sumStatus($contentMatrix, 'published');
        $draftCurrent = $this->sumStatus($contentMatrix, 'draft');
        $messagesCurrent = array_sum($messagesDaily);
        $mediaCurrent = array_sum($mediaDaily);
        $pagesTotal = Page::count();
        $unreadTotal = Message::where('is_read', false)->count();

        $kpis = [
            $this->kpi('content', 'Content items', $contentCurrent, $contentPrevTotal, $spark['content'], 'Records dated in this period'),
            $this->kpi('published', 'Published', $publishedCurrent, $prevByStatus['published'] ?? 0, $spark['published'], 'Live on the site'),
            $this->kpi('draft', 'Drafts', $draftCurrent, $prevByStatus['draft'] ?? 0, $spark['draft'], 'Awaiting review'),
            $this->kpi('messages', 'Messages', $messagesCurrent, $messagesPrevTotal, $spark['messages'], 'Received in this period'),
            $this->kpi('media', 'Media uploads', $mediaCurrent, $mediaPrevTotal, $spark['media'], 'Files added'),
            [
                'key' => 'unread',
                'label' => 'Unread inbox',
                'value' => $unreadTotal,
                'prev' => null,
                'change' => null,
                'trend' => 'flat',
                'spark' => [],
                'context' => 'Current state — '.$pagesTotal.' pages',
            ],
        ];

        $table = $this->table($contentMatrix, $prevByType);
        $insights = $this->insights($trend, $distByType, $messagesCurrent, $distMessages);

        return [
            'range' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'prev_from' => $prevFrom->toDateString(),
                'prev_to' => $prevTo->toDateString(),
                'preset' => $params['preset'],
                'granularity' => $granularity,
                'days' => $span,
                'label' => $this->rangeLabel($from, $to),
                'prev_label' => $this->rangeLabel($prevFrom, $prevTo),
            ],
            'filters' => [
                'type' => $params['type'],
                'status' => $params['status'],
                'compare' => $params['compare'],
            ],
            'kpis' => $kpis,
            'trend' => $trend,
            'spark' => $spark,
            'distributions' => [
                'type' => $distByType,
                'status' => $distByStatus,
                'messages' => $distMessages,
                'media' => $distMedia,
            ],
            'comparison' => [
                'labels' => array_map(fn ($k) => Content::TYPES[$k]['label'], array_keys(Content::TYPES)),
                'keys' => array_keys(Content::TYPES),
                'current' => array_map(fn ($k) => $currentByType[$k] ?? 0, array_keys(Content::TYPES)),
                'previous' => array_map(fn ($k) => $prevByType[$k] ?? 0, array_keys(Content::TYPES)),
            ],
            'insights' => $insights,
            'table' => $table,
            'has_data' => ($contentCurrent + $messagesCurrent + $mediaCurrent) > 0,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /* ----------------------------------------------------------------
     | Aggregate helpers
     | ---------------------------------------------------------------- */

    /** contents grouped by [type][status] => count, within range. */
    private function contentMatrix(Carbon $from, Carbon $to): array
    {
        $rows = Content::query()
            ->whereBetween(DB::raw($this->contentDateExpr()), [$from->toDateString(), $to->toDateString()])
            ->selectRaw('type, status, COUNT(*) as c')
            ->groupBy('type', 'status')
            ->get();

        $matrix = [];
        foreach ($rows as $row) {
            $matrix[$row->type][$row->status] = (int) $row->c;
        }

        return $matrix;
    }

    /** contents grouped by type => count, within range. */
    private function contentByType(Carbon $from, Carbon $to): array
    {
        $rows = Content::query()
            ->whereBetween(DB::raw($this->contentDateExpr()), [$from->toDateString(), $to->toDateString()])
            ->selectRaw('type, COUNT(*) as c')
            ->groupBy('type')
            ->pluck('c', 'type');

        return array_map('intval', $rows->all());
    }

    /** contents grouped by status => count, within range. */
    private function contentByStatus(Carbon $from, Carbon $to): array
    {
        $rows = Content::query()
            ->whereBetween(DB::raw($this->contentDateExpr()), [$from->toDateString(), $to->toDateString()])
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        return array_map('intval', $rows->all());
    }

    /**
     * One aggregate query per source: counts grouped by calendar day.
     *
     * @return array<string,int> keyed by Y-m-d
     */
    private function dailyCount(string $table, string $dateExpr, Carbon $from, Carbon $to, ?callable $filter = null): array
    {
        $query = DB::table($table)
            ->whereBetween(DB::raw($dateExpr), [$from->toDateString(), $to->toDateString()])
            ->selectRaw("$dateExpr as d, COUNT(*) as c")
            ->groupBy(DB::raw($dateExpr));

        if ($filter) {
            $filter($query);
        }

        $result = [];
        foreach ($query->get() as $row) {
            $result[(string) $row->d] = (int) $row->c;
        }

        return $result;
    }

    private function sumStatus(array $matrix, string $status): int
    {
        $sum = 0;
        foreach ($matrix as $statuses) {
            $sum += $statuses[$status] ?? 0;
        }

        return $sum;
    }

    private function distributionByType(Carbon $from, Carbon $to, ?string $statusFilter): array
    {
        $q = Content::query()
            ->whereBetween(DB::raw($this->contentDateExpr()), [$from->toDateString(), $to->toDateString()])
            ->selectRaw('type, COUNT(*) as c')
            ->groupBy('type');

        if ($statusFilter) {
            $q->where('status', $statusFilter);
        }

        $counts = $q->pluck('c', 'type');

        $labels = [];
        $data = [];
        $keys = [];
        foreach (array_keys(Content::TYPES) as $key) {
            $labels[] = Content::TYPES[$key]['label'];
            $keys[] = $key;
            $data[] = (int) ($counts[$key] ?? 0);
        }

        return ['labels' => $labels, 'keys' => $keys, 'data' => $data];
    }

    private function distributionByStatus(Carbon $from, Carbon $to, ?string $typeFilter): array
    {
        $q = Content::query()
            ->whereBetween(DB::raw($this->contentDateExpr()), [$from->toDateString(), $to->toDateString()])
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status');

        if ($typeFilter) {
            $q->where('type', $typeFilter);
        }

        $counts = $q->pluck('c', 'status');

        return [
            'labels' => ['Published', 'Drafts'],
            'keys' => ['published', 'draft'],
            'data' => [(int) ($counts['published'] ?? 0), (int) ($counts['draft'] ?? 0)],
        ];
    }

    private function distributionMessages(Carbon $from, Carbon $to): array
    {
        $counts = DB::table('messages')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('is_read, COUNT(*) as c')
            ->groupBy('is_read')
            ->pluck('c', 'is_read');

        return [
            'labels' => ['Read', 'Unread'],
            'keys' => ['read', 'unread'],
            'data' => [(int) ($counts[1] ?? 0), (int) ($counts[0] ?? 0)],
        ];
    }

    private function distributionMedia(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('media')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('mime, COUNT(*) as c')
            ->groupBy('mime')
            ->get();

        $buckets = ['Images' => 0, 'Video' => 0, 'Audio' => 0, 'Documents' => 0, 'Other' => 0];
        foreach ($rows as $row) {
            $mime = (string) $row->mime;
            $label = match (true) {
                str_starts_with($mime, 'image/') => 'Images',
                str_starts_with($mime, 'video/') => 'Video',
                str_starts_with($mime, 'audio/') => 'Audio',
                str_contains($mime, 'pdf'),
                str_contains($mime, 'word'),
                str_contains($mime, 'excel'),
                str_contains($mime, 'spreadsheet'),
                str_contains($mime, 'presentation'),
                str_contains($mime, 'text/') => 'Documents',
                default => 'Other',
            };
            $buckets[$label] += (int) $row->c;
        }

        // Drop empty buckets so the chart never renders a zero-only series.
        $buckets = array_filter($buckets, fn ($v) => $v > 0);

        return [
            'labels' => array_keys($buckets),
            'keys' => array_map(fn ($k) => strtolower($k), array_keys($buckets)),
            'data' => array_values($buckets),
        ];
    }

    /* ----------------------------------------------------------------
     | Series builders
     | ---------------------------------------------------------------- */

    /** Aggregate the daily maps into the requested granularity. */
    private function trendSeries(Carbon $from, Carbon $to, string $granularity, array $content, array $messages, array $media): array
    {
        $buckets = $this->buckets($from, $to, $granularity);

        $build = function (array $daily) use ($buckets) {
            $out = [];
            foreach ($buckets as $bucket) {
                $sum = 0;
                foreach ($bucket['days'] as $day) {
                    $sum += $daily[$day] ?? 0;
                }
                $out[] = $sum;
            }

            return $out;
        };

        return [
            'labels' => array_column($buckets, 'label'),
            'keys' => array_column($buckets, 'key'),
            'datasets' => [
                ['key' => 'content', 'label' => 'Content', 'data' => $build($content)],
                ['key' => 'messages', 'label' => 'Messages', 'data' => $build($messages)],
                ['key' => 'media', 'label' => 'Media', 'data' => $build($media)],
            ],
        ];
    }

    /** Per-day arrays for the KPI sparklines (always calendar-day granularity). */
    private function sparkSeries(Carbon $from, Carbon $to, array $content, array $messages, array $media): array
    {
        $days = [];
        $cursor = $from->copy();
        while ($cursor->lessThanOrEqualTo($to)) {
            $days[] = $cursor->toDateString();
            $cursor->addDay();
        }

        $pick = function (array $daily) use ($days) {
            return array_map(fn ($d) => $daily[$d] ?? 0, $days);
        };

        // Status-specific sparklines need their own grouped queries.
        $published = $this->dailyCount('contents', $this->contentDateExpr(), $from, $to, fn ($q) => $q->where('status', 'published'));
        $draft = $this->dailyCount('contents', $this->contentDateExpr(), $from, $to, fn ($q) => $q->where('status', 'draft'));

        return [
            'content' => $pick($content),
            'published' => $pick($published),
            'draft' => $pick($draft),
            'messages' => $pick($messages),
            'media' => $pick($media),
        ];
    }

    /**
     * Build ordered buckets covering [from, to] with their constituent days.
     *
     * @return array<int,array{key:string,label:string,days:array<int,string>}>
     */
    private function buckets(Carbon $from, Carbon $to, string $granularity): array
    {
        $buckets = [];
        $cursor = match ($granularity) {
            'week' => $from->copy()->startOfWeek(),
            'month' => $from->copy()->startOfMonth(),
            default => $from->copy(),
        };

        while ($cursor->lessThanOrEqualTo($to)) {
            $bucketStart = $cursor->copy();
            $bucketEnd = match ($granularity) {
                'week' => $cursor->copy()->endOfWeek(),
                'month' => $cursor->copy()->endOfMonth(),
                default => $cursor->copy(),
            };

            // Only days inside the requested range contribute.
            $firstDay = $bucketStart->lessThan($from) ? $from->copy() : $bucketStart->copy();
            $lastDay = $bucketEnd->greaterThan($to) ? $to->copy() : $bucketEnd->copy();

            $days = [];
            $d = $firstDay->copy();
            while ($d->lessThanOrEqualTo($lastDay)) {
                $days[] = $d->toDateString();
                $d->addDay();
            }

            $key = match ($granularity) {
                'month' => $bucketStart->format('Y-m'),
                default => $bucketStart->toDateString(),
            };
            $label = match ($granularity) {
                'month' => $bucketStart->isoFormat('MMM YY'),
                default => $bucketStart->isoFormat('MMM D'),
            };

            $buckets[] = ['key' => $key, 'label' => $label, 'days' => $days];

            match ($granularity) {
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonthNoOverflow(),
                default => $cursor->addDay(),
            };
        }

        return $buckets;
    }

    /* ----------------------------------------------------------------
     | KPI / table / insights
     | ---------------------------------------------------------------- */

    private function kpi(string $key, string $label, int $value, ?int $prev, array $spark, string $context): array
    {
        $delta = $this->delta($value, $prev);

        return [
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'prev' => $prev,
            'change' => $delta['change'],
            'trend' => $delta['trend'],
            'spark' => $spark,
            'context' => $context,
        ];
    }

    /** @return array{change: float|null, trend: string} */
    private function delta(int $current, ?int $prev): array
    {
        if ($prev === null || $prev === 0) {
            if ($current === 0) {
                return ['change' => 0.0, 'trend' => 'flat'];
            }

            // No comparable baseline: report "new" rather than a fake percentage.
            return ['change' => null, 'trend' => 'up'];
        }

        $change = round((($current - $prev) / $prev) * 100, 1);

        return [
            'change' => $change,
            'trend' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'),
        ];
    }

    private function table(array $matrix, array $prevByType): array
    {
        $grand = 0;
        foreach (array_keys(Content::TYPES) as $key) {
            foreach ($matrix[$key] ?? [] as $c) {
                $grand += $c;
            }
        }

        $rows = [];
        foreach (Content::TYPES as $key => $meta) {
            $statuses = $matrix[$key] ?? [];
            $total = array_sum($statuses);
            $published = $statuses['published'] ?? 0;
            $draft = $statuses['draft'] ?? 0;
            $prev = $prevByType[$key] ?? 0;
            $delta = $this->delta($total, $prev);

            $rows[] = [
                'key' => $key,
                'label' => $meta['label'],
                'total' => $total,
                'published' => $published,
                'draft' => $draft,
                'share' => $grand > 0 ? round($total / $grand * 100, 1) : 0.0,
                'prev' => $prev,
                'change' => $delta['change'],
                'trend' => $delta['trend'],
                'completion' => $total > 0 ? round($published / $total * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    private function insights(array $trend, array $distByType, int $messagesCurrent, array $distMessages): array
    {
        $insights = [];

        $totals = [];
        foreach ($trend['keys'] as $i => $key) {
            $totals[$i] = ($trend['datasets'][0]['data'][$i] ?? 0)
                + ($trend['datasets'][1]['data'][$i] ?? 0)
                + ($trend['datasets'][2]['data'][$i] ?? 0);
        }
        if ($totals && max($totals) > 0) {
            $peakIndex = array_keys($totals, max($totals))[0];
            $insights[] = [
                'icon' => 'peak',
                'title' => 'Peak activity',
                'text' => $trend['labels'][$peakIndex].' recorded the most activity ('.max($totals).' events).',
            ];
        }

        $typeTotal = array_sum($distByType['data']);
        if ($typeTotal > 0) {
            $maxIndex = array_keys($distByType['data'], max($distByType['data']))[0];
            $share = round($distByType['data'][$maxIndex] / $typeTotal * 100);
            $insights[] = [
                'icon' => 'category',
                'title' => 'Largest category',
                'text' => $distByType['labels'][$maxIndex].' accounts for '.$share.'% of content in this period.',
            ];
        }

        if ($messagesCurrent > 0) {
            $unread = $distMessages['data'][1] ?? 0;
            $insights[] = [
                'icon' => 'inbox',
                'title' => 'Inbox',
                'text' => $messagesCurrent.' message'.($messagesCurrent === 1 ? '' : 's').' received this period — '.$unread.' still unread.',
            ];
        }

        if (! $insights) {
            $insights[] = [
                'icon' => 'empty',
                'title' => 'No activity yet',
                'text' => 'There is no recorded activity in the selected period.',
            ];
        }

        return $insights;
    }

    private function rangeLabel(CarbonInterface $from, CarbonInterface $to): string
    {
        if ($from->isSameDay($to)) {
            return $from->isoFormat('MMM D, YYYY');
        }

        return $from->isoFormat('MMM D, YYYY').' – '.$to->isoFormat('MMM D, YYYY');
    }

    /* ----------------------------------------------------------------
     | Portable SQL date expressions (mysql / mariadb / sqlite / pgsql)
     | ---------------------------------------------------------------- */

    private function dateExpr(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "date($column)",
            'pgsql' => "to_char($column, 'YYYY-MM-DD')",
            default => "DATE($column)",
        };
    }

    /** Contents are dated by their editorial date, falling back to creation date. */
    private function contentDateExpr(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => 'COALESCE(date, '.$this->dateExpr('created_at').')',
            'pgsql' => "COALESCE(to_char(date, 'YYYY-MM-DD'), ".$this->dateExpr('created_at').')',
            default => 'COALESCE(date, '.$this->dateExpr('created_at').')',
        };
    }
}
