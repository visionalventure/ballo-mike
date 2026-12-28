<x-layout :title="$page->title" :canonical="route('page', $page->slug)">
    <article class="card mx-auto max-w-2xl"><h1>{{ $page->title }}</h1><div class="mt-4 whitespace-pre-line break-words">{{ $page->body }}</div></article>
</x-layout>
