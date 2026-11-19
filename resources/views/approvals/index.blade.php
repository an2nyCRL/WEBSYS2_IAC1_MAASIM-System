<x-app-layout>
    <x-page-heading title="A fresh pair of eyes." description="Review submissions from your assigned clients. Your approval makes a version ready for delivery." eyebrow="Approval queue"/>
    <div class="section-heading">
        <h2>Waiting for review</h2>
        <span class="tag">{{ $versions->total() }} {{ \Illuminate\Support\Str::plural('submission',$versions->total()) }}</span>
    </div>@if($versions->count())
    <section class="panel">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Asset / version</th>
                        <th scope="col">Client</th>
                        <th scope="col">Submitted by</th>
                        <th scope="col">Received</th>
                        <th scope="col"></th>
                    </tr>
                </thead>
                <tbody>@foreach($versions as $version)
                    <tr>
                        <td>
                            <a class="primary-cell" href="{{ route('assets.show',$version->asset) }}">{{ $version->asset->title }}</a>
                            <div class="secondary-cell">Version {{ $version->version }} · {{ $version->original_name }}</div>
                        </td>
                        <td>{{ $version->asset->client?->name }}
                            <div class="secondary-cell">{{ $version->asset->project?->brand?->name }}</div>
                        </td><td>{{ $version->uploader?->name }}
                        </td><td>{{ $version->created_at?->format('M j, Y') }}
                            <div class="secondary-cell">{{ $version->created_at?->diffForHumans() }}</div>
                        </td><td>
                            <a href="{{ route('assets.show',$version->asset) }}" class="btn btn-primary btn-sm">Review<x-icon name="arrow"/></a>
                        </td>
                    </tr>@endforeach
                </tbody>
            </table>
        </div>
    </section>
    <div class="pagination-wrap">{{ $versions->links() }}
    </div>@else<x-empty-state title="All caught up." description="New versions will appear here when designers submit work for your assigned clients." icon="check"/>@endif
</x-app-layout>
