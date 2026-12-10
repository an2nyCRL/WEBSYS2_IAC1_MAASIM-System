<x-app-layout>
    <x-page-heading title="Reports" description="Choose a period to see uploads, file availability, and downloads for the work you can access." eyebrow="Workspace activity">
        <button form="report-filters" type="submit" formaction="{{ route('reports.export') }}" class="btn btn-secondary"><x-icon name="download"/>Export CSV</button>
    </x-page-heading>

    <div class="report-periods" aria-label="Common report periods">
        <span class="form-help">Show</span>
        @foreach(['Today' => 0, 'Last 7 days' => 6, 'Last 30 days' => 29, 'Last 90 days' => 89] as $label => $days)
            <a href="{{ route('reports.index', ['from' => now()->subDays($days)->toDateString(), 'to' => now()->toDateString()]) }}" @class(['period-link', 'is-active' => $from->isSameDay(now()->subDays($days)) && $to->isToday()]) @if($from->isSameDay(now()->subDays($days)) && $to->isToday()) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>

    <form id="report-filters" method="GET" action="{{ route('reports.index') }}" class="library-toolbar">
        <div class="filter-line">
            <div class="filter-select">
                <label for="report-from">From</label>
                <input id="report-from" type="date" name="from" value="{{ request('from', $from->toDateString()) }}">
                <x-input-error :messages="$errors->get('from')"/>
            </div>
            <div class="filter-select">
                <label for="report-to">To</label>
                <input id="report-to" type="date" name="to" value="{{ request('to', $to->toDateString()) }}">
                <x-input-error :messages="$errors->get('to')"/>
            </div>
            <div class="flex flex-wrap gap-2 self-end">
                <button class="btn btn-primary" type="submit">Apply dates</button>
            </div>
        </div>
    </form>

    <div class="report-summary">
        <x-stat-card label="Assets created" :value="$stats['total'] ?? 0" hint="New assets in this period" icon="folder" />
        <x-stat-card label="File uploads" :value="$stats['uploads'] ?? 0" hint="First uploads and revisions" icon="upload" />
        <x-stat-card label="Awaiting approval" :value="$stats['pending'] ?? 0" hint="Latest pending uploads in this period" icon="review" />
        <x-stat-card label="Ready to share" :value="$stats['approved'] ?? 0" hint="New assets currently available" icon="check" />
        <x-stat-card label="Usage expired" :value="$stats['expired'] ?? 0" hint="New assets with expired current files" icon="clock" />
        <x-stat-card label="Downloads" :value="$stats['downloads'] ?? 0" hint="Recorded during this period" icon="download" />
    </div>

    <div class="section-heading">
        <div>
            <h2>Production breakdown</h2>
            <p>{{ $from->format('M j, Y') }} to {{ $to->format('M j, Y') }} · Top 10 in each group</p>
        </div>
    </div>

    <div class="report-grid">
        @foreach([
            ['title' => 'Assets by client', 'description' => 'New assets', 'unit' => 'assets', 'rows' => $byClient],
            ['title' => 'Uploads by designer', 'description' => 'Includes file revisions', 'unit' => 'uploads', 'rows' => $byDesigner],
            ['title' => 'Assets by project', 'description' => 'New assets', 'unit' => 'assets', 'rows' => $byProject],
        ] as $report)
            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>{{ $report['title'] }}</h2>
                        <p class="form-help">{{ $report['description'] }}</p>
                    </div>
                </div>
                <div class="panel-body">
                    @php($maximum = max(1, collect($report['rows'])->max('total') ?? 1))
                    @forelse($report['rows'] as $row)
                        <div class="bar-row">
                            <div class="bar-label">
                                <span>{{ $row->label }}</span>
                                <strong>{{ number_format($row->total) }}</strong>
                            </div>
                            <div class="bar-track" role="img" aria-label="{{ $row->label }}: {{ $row->total }} {{ $report['unit'] }}">
                                <div class="bar-fill" style="width: {{ max(0, min(100, round($row->total / $maximum * 100))) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="form-help">No activity in this date range. Try a wider period.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <details class="disclosure mt-6">
        <summary class="disclosure-summary">How these counts work</summary>
        <div class="disclosure-body"><p class="form-help">Each new file or revision counts as an upload. Assets created counts only new assets. Ready to share and Usage expired describe assets created in this period; Awaiting approval counts the latest pending versions uploaded in this period. Only work you can access is included.</p></div>
    </details>
</x-app-layout>
