<x-layout title="Pages">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Pages</h1>
    <ul class="card mt-6 divide-y divide-line">
        @foreach (\App\Domain\Content\Models\SitePage::SLUGS as $slug => $title)
            <li class="flex justify-between gap-3 py-3"><a href="{{ route('admin.pages.edit', $slug) }}">{{ $title }}</a>
                <span class="badge {{ $pages->get($slug)?->published ? 'badge-on' : '' }}">{{ $pages->get($slug)?->published ? 'Published' : 'Not published' }}</span></li>
        @endforeach
    </ul>
    <p class="mt-3 text-sm text-muted">Have the terms and privacy policy written or checked by a lawyer. Once published, new accounts must accept them.</p>
</x-layout>
