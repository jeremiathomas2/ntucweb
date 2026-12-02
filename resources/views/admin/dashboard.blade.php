@extends('layouts.admin')

@section('title', 'Overview – TUCASA CMS')

@php
    use App\Models\Content;

    $typeOptions = ['all' => 'All content'];
    foreach (Content::TYPES as $key => $meta) {
        $typeOptions[$key] = $meta['label'];
    }

    $presetOptions = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_year' => 'This year',
        'custom' => 'Custom range',
    ];

    $f = $analytics['filters'];
    $r = $analytics['range'];
@endphp

@section('content')
<section class="an"
         id="analytics"
         data-endpoint="{{ route('admin.analytics.index') }}"
         data-export="{{ route('admin.analytics.export') }}">

    {{-- Section 1 — Analytics header & controls --}}
    <div class="an-head">
        <div class="an-intro">
            <h2>Insights</h2>
            <p id="an-period" class="an-sub">
                <span class="an-dot" aria-hidden="true"></span>
                {{ $r['label'] }} <span class="an-vs">vs {{ $r['prev_label'] }}</span>
            </p>
        </div>

        <form class="an-tools" id="an-form" method="get" action="{{ route('admin.dashboard') }}" role="search">
            <label class="an-field">
                <span class="vh">Reporting period</span>
                <select name="preset" id="an-preset">
                    @foreach ($presetOptions as $value => $label)
                        <option value="{{ $value }}" @selected($r['preset'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="an-field">
                <span class="vh">Content type</span>
                <select name="type" id="an-type">
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($f['type'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="an-field">
                <span class="vh">Status</span>
                <select name="status" id="an-status">
                    <option value="all" @selected($f['status'] === 'all')>Any status</option>
                    <option value="published" @selected($f['status'] === 'published')>Published</option>
                    <option value="draft" @selected($f['status'] === 'draft')>Drafts</option>
                </select>
            </label>

            <label class="an-field">
                <span class="vh">Group by</span>
                <select name="granularity" id="an-gran">
                    <option value="" @selected($r['granularity'] === '')>Auto</option>
                    <option value="day" @selected($r['granularity'] === 'day')>Daily</option>
                    <option value="week" @selected($r['granularity'] === 'week')>Weekly</option>
                    <option value="month" @selected($r['granularity'] === 'month')>Monthly</option>
                </select>
            </label>

            <div class="an-dates" id="an-dates" @if ($r['preset'] !== 'custom') hidden @endif>
                <label class="an-field">
                    <span class="vh">From</span>
                    <input type="date" name="from" id="an-from" value="{{ $r['from'] }}" max="{{ $r['to'] }}">
                </label>
                <span class="an-dash" aria-hidden="true">–</span>
                <label class="an-field">
                    <span class="vh">To</span>
                    <input type="date" name="to" id="an-to" value="{{ $r['to'] }}" max="{{ now()->toDateString() }}">
                </label>
            </div>

            <label class="an-check" title="Compare with the previous period">
                <input type="checkbox" name="compare" id="an-compare" value="1" @checked($f['compare'])>
                <span>Compare</span>
            </label>

            <div class="an-actions">
                <button type="button" class="btn bo ib-refresh" id="an-refresh" aria-label="Refresh analytics" title="Refresh">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 5v6h-6"/></svg>
                </button>
                <a class="btn bo" id="an-export" download href="{{ route('admin.analytics.export') }}?{{ http_build_query(request()->query()) }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true" width="16" height="16"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
                    Export
                </a>
            </div>
        </form>
    </div>

    {{-- Section 2 — KPI overview --}}
    <div class="an-kpis" id="an-kpis" aria-busy="true">
        @for ($i = 0; $i < 6; $i++)
            <article class="kpi kpi--sk" aria-hidden="true">
                <span class="sk sk-line w40"></span>
                <span class="sk sk-line w70 tall"></span>
                <span class="sk sk-line w40"></span>
            </article>
        @endfor
    </div>
    <p class="vh" id="an-summary" role="status"></p>

    {{-- Section 3 — Main trend --}}
    <div class="card an-card">
        <div class="an-card-head">
            <div>
                <h2>Activity trend</h2>
                <p class="an-note">Content, messages and media over the selected period</p>
            </div>
            <div class="an-seg" role="group" aria-label="Chart type">
                <button type="button" class="an-seg-btn on" data-chart="line">Line</button>
                <button type="button" class="an-seg-btn" data-chart="area">Area</button>
                <button type="button" class="an-seg-btn" data-chart="bar">Bar</button>
            </div>
        </div>
        <div class="an-canvas" style="--h:20rem">
            <canvas id="an-trend" role="img" aria-label="Activity trend chart"></canvas>
            <div class="an-state" id="an-trend-state" hidden></div>
        </div>
    </div>

    {{-- Section 4 — Distribution --}}
    <div class="an-grid">
        <div class="card an-card">
            <div class="an-card-head"><div><h2>Content by type</h2><p class="an-note">Click a slice to filter</p></div></div>
            <div class="an-canvas" style="--h:15rem">
                <canvas id="an-dist-type" role="img" aria-label="Content distribution by type"></canvas>
                <div class="an-state" data-state="an-dist-type" hidden></div>
            </div>
        </div>

        <div class="card an-card">
            <div class="an-card-head"><div><h2>By status</h2><p class="an-note">Published vs drafts</p></div></div>
            <div class="an-canvas" style="--h:15rem">
                <canvas id="an-dist-status" role="img" aria-label="Content distribution by status"></canvas>
                <div class="an-state" data-state="an-dist-status" hidden></div>
            </div>
        </div>

        <div class="card an-card">
            <div class="an-card-head"><div><h2>Inbox</h2><p class="an-note">Read vs unread messages</p></div></div>
            <div class="an-canvas" style="--h:15rem">
                <canvas id="an-dist-messages" role="img" aria-label="Message distribution"></canvas>
                <div class="an-state" data-state="an-dist-messages" hidden></div>
            </div>
        </div>

        <div class="card an-card">
            <div class="an-card-head"><div><h2>Media library</h2><p class="an-note">Uploads by file type</p></div></div>
            <div class="an-canvas" style="--h:15rem">
                <canvas id="an-dist-media" role="img" aria-label="Media distribution by file type"></canvas>
                <div class="an-state" data-state="an-dist-media" hidden></div>
            </div>
        </div>
    </div>

    {{-- Section 5 — Comparative + insights --}}
    <div class="two an-two">
        <div class="card an-card">
            <div class="an-card-head"><div><h2>Period comparison</h2><p class="an-note">This period vs the previous one</p></div></div>
            <div class="an-canvas" style="--h:16rem">
                <canvas id="an-compare" role="img" aria-label="Comparison across categories"></canvas>
                <div class="an-state" data-state="an-compare" hidden></div>
            </div>
        </div>

        <div class="card an-card">
            <div class="an-card-head"><div><h2>Highlights</h2><p class="an-note">Calculated from the data above</p></div></div>
            <ul class="an-insights" id="an-insights">
                <li class="an-insight"><span class="sk sk-line w70"></span></li>
                <li class="an-insight"><span class="sk sk-line w40"></span></li>
            </ul>
        </div>
    </div>

    {{-- Section 6 — Detailed analytics table --}}
    <div class="card an-card">
        <div class="an-card-head">
            <div><h2>Detailed breakdown</h2><p class="an-note">Per content type for the selected period</p></div>
            <label class="an-search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <input type="search" id="an-table-q" placeholder="Filter categories" aria-label="Filter categories">
            </label>
        </div>
        <div class="tw an-tw">
            <table class="an-table">
                <thead>
                    <tr>
                        <th scope="col" data-key="label" tabindex="0" aria-sort="none">Category</th>
                        <th scope="col" data-key="total" tabindex="0" aria-sort="none">Total</th>
                        <th scope="col" data-key="published" tabindex="0" aria-sort="none">Published</th>
                        <th scope="col" data-key="draft" tabindex="0" aria-sort="none">Drafts</th>
                        <th scope="col" data-key="share" tabindex="0" aria-sort="none">Share</th>
                        <th scope="col" data-key="completion" tabindex="0" aria-sort="none">Completion</th>
                        <th scope="col" data-key="change" tabindex="0" aria-sort="none">Change</th>
                    </tr>
                </thead>
                <tbody id="an-table-body">
                    <tr><td colspan="7"><span class="sk sk-line w70"></span></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Initial payload: avoids a redundant request and prevents a blank flash. --}}
    <script type="application/json" id="an-data">@json($analytics)</script>
</section>

<h2 class="an-divider">At a glance</h2>

<div class="two">
    <div class="card">
        <h2>Content by section</h2>
        @foreach ($bars as $bar)
            <div class="bar">
                <span>{{ $bar['label'] }}</span>
                <div class="trk" role="img" aria-label="{{ $bar['label'] }}: {{ $bar['published'] }} published, {{ $bar['draft'] }} drafts">
                    <i style="width:{{ $bar['published'] / $max * 100 }}%;background:var(--blue)"></i>
                    <i style="width:{{ $bar['draft'] / $max * 100 }}%;background:var(--purple)"></i>
                </div>
                <b>{{ $bar['total'] }}</b>
            </div>
        @endforeach
        <div class="lg">
            <span><i style="background:var(--blue)"></i>Published</span>
            <span><i style="background:var(--purple)"></i>Draft</span>
        </div>
        <div class="qa">
            <button class="btn bp" data-act="new" data-action="{{ route('admin.news.store') }}" data-field="Category" data-singular="news story">New story</button>
            <button class="btn bo" data-act="new" data-action="{{ route('admin.events.store') }}" data-field="Location" data-singular="event">New event</button>
            <a class="btn bo" href="{{ route('admin.inbox.index') }}">Open inbox</a>
        </div>
    </div>

    <div class="card">
        <h2>Recent activity</h2>
        <ul class="act">
            @forelse ($activity as $entry)
                <li>
                    <div>
                        {{ $entry->message }}
                        <time>{{ $entry->created_at->isoFormat('MMM D, YYYY HH:mm') }}</time>
                    </div>
                </li>
            @empty
                <li><div>No activity yet.<time>Your recent changes will appear here.</time></div></li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
