<x-layout :title="\App\Domain\Content\Models\SitePage::SLUGS[$slug]">
    <p class="text-sm"><a href="{{ route('admin.pages.index') }}">Pages</a></p>
    <h1>{{ \App\Domain\Content\Models\SitePage::SLUGS[$slug] }}</h1>
    <form method="POST" action="{{ route('admin.pages.update', $slug) }}" class="card mt-6 space-y-3">
        @csrf @method('PUT')
        <div><label class="label" for="body">Text (plain text)</label><textarea class="input py-2" rows="18" id="body" name="body" required>{{ old('body', $page?->body) }}</textarea></div>
        <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" class="size-4" name="published" value="1" @checked($page?->published)> Published</label>
        <button class="btn">Save</button>
    </form>
</x-layout>
