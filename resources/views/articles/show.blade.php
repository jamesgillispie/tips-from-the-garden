<x-layouts.app :title="$article->title.' — '.config('app.name')" journal
    :ai-assisted="$article->is_ai_assisted" :ai-model="$article->ai_model">
    @php
        $submission = $article->submission;
        $entryDate = $submission?->created_at ?? $article->created_at;
        $transcript = trim($submission?->transcript?->raw_text ?? '');
    @endphp

    <article>
        <header @class([
            'relative isolate flex flex-col justify-end overflow-hidden bg-moss text-cream sm:rounded-3xl',
            'aspect-4/5 sm:aspect-2/1' => $cover,
            'journal-date-cover' => ! $cover,
        ])>
            @if ($cover)
                @php($coverUrl = route('articles.photo', ['token' => $article->download_token, 'photo' => $cover]))
                <img src="{{ $coverUrl }}" alt="Cover photo for {{ $article->title }}"
                    fetchpriority="high" class="absolute inset-0 -z-20 size-full object-cover">
                <div aria-hidden="true" class="absolute inset-0 -z-10 bg-linear-to-t from-black/85 via-black/20 to-transparent"></div>
                <a href="{{ $coverUrl }}" target="_blank" rel="noopener" aria-label="Open full cover photo"
                    class="absolute right-4 top-4 grid size-10 place-items-center rounded-full bg-black/60 text-white hover:bg-black/80 sm:right-6 sm:top-6">
                    <flux:icon.arrows-pointing-out variant="mini" />
                </a>
            @endif

            <div @class(['px-5 pb-7 sm:px-10 sm:pb-10', 'pt-16' => $cover, 'pt-8 sm:pt-10' => ! $cover])>
                @if ($cover)
                    <time datetime="{{ $entryDate->toDateString() }}" class="text-sm font-medium uppercase tracking-[0.14em]">
                        {{ $entryDate->format('l, j F Y') }}
                    </time>
                @else
                    <time datetime="{{ $entryDate->toDateString() }}" class="mb-6 flex items-center gap-4 border-b border-cream/30 pb-5">
                        <span class="font-serif text-7xl leading-none sm:text-8xl">{{ $entryDate->format('j') }}</span>
                        <span class="text-sm leading-relaxed">
                            <span class="block uppercase tracking-[0.14em]">{{ $entryDate->format('l') }}</span>
                            <span>{{ $entryDate->format('F Y') }}</span>
                        </span>
                    </time>
                @endif
                <h1 class="mt-2 max-w-4xl wrap-anywhere font-serif text-4xl font-semibold leading-tight text-balance sm:text-6xl">
                    {{ $article->title }}
                </h1>
            </div>
        </header>

        <div class="mt-7 grid min-w-0 gap-9 px-5 sm:mt-10 sm:px-0 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
            <div class="min-w-0 max-w-2xl">
                <p class="mb-5 wrap-anywhere text-sm text-bark">By {{ $article->user->name ?: $article->user->email }}</p>
                <div class="journal-prose">
                    {!! $body[0] !!}
                    @if ($inlinePhotos->isNotEmpty())
                        <div @class(['my-7 grid gap-2 sm:gap-3', 'grid-cols-2' => $inlinePhotos->count() > 1])>
                            @foreach ($inlinePhotos as $photo)
                                @php($photoUrl = route('articles.photo', ['token' => $article->download_token, 'photo' => $photo]))
                                <a href="{{ $photoUrl }}" target="_blank" rel="noopener"
                                    aria-label="Open full garden photo {{ $loop->iteration + 1 }}">
                                    <img src="{{ $photoUrl }}" alt="Garden photo {{ $loop->iteration + 1 }} for {{ $article->title }}"
                                        loading="lazy" @class(['w-full rounded-xl object-cover sm:rounded-2xl',
                                            'aspect-3/4' => $inlinePhotos->count() > 1, 'aspect-3/2' => $inlinePhotos->count() === 1])>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    {!! $body[1] !!}
                </div>

                @if ($article->is_ai_assisted)
                    <p class="mt-7 inline-flex items-center gap-2 rounded-full border border-bark/25 px-3 py-1.5 text-sm text-bark"
                        role="note" aria-label="AI-assisted article, generated with help from artificial intelligence">
                        <img src="{{ asset('icons/eu-ai-labels/ai-label-black.svg') }}" alt="" class="size-5" width="20" height="20">
                        AI-assisted article
                    </p>
                @endif
            </div>

            <aside class="min-w-0 space-y-4 lg:sticky lg:top-6 lg:self-start">
                <flux:card class="rounded-2xl border-bark/15 p-5">
                    <h2 class="journal-panel-heading">In this entry</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-x-3 gap-y-4 border-t border-bark/15 pt-4 text-sm">
                        <div>
                            <dt class="text-bark">Date</dt>
                            <dd class="font-medium text-moss">{{ $entryDate->format('M j, Y') }}</dd>
                        </div>
                        @if ($submission)
                            <div>
                                <dt class="text-bark">{{ $submission->source === \App\Models\Submission::SOURCE_RECORD ? 'Recorded' : 'Received' }}</dt>
                                <dd class="font-medium text-moss">{{ $entryDate->format('g:i a T') }}</dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-bark">Source</dt>
                                <dd class="font-medium text-moss"><x-memo-source :source="$submission->source" /></dd>
                            </div>
                        @endif
                    </dl>
                </flux:card>

                @if ($transcript !== '')
                    <flux:card class="rounded-2xl border-bark/15 p-5">
                        <details class="group">
                            <summary class="block cursor-pointer rounded-sm [&::-webkit-details-marker]:hidden">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="journal-panel-heading">What you said</span>
                                    <flux:icon.chevron-down variant="mini" class="text-moss group-open:rotate-180" />
                                </span>
                                <span aria-hidden="true" class="mt-3 block truncate text-sm italic text-bark group-open:hidden">{{ Str::limit(Str::before($transcript, "\n"), 120) }}</span>
                            </summary>
                            <p class="mt-3 whitespace-pre-line wrap-anywhere text-sm leading-relaxed">{{ $transcript }}</p>
                        </details>
                    </flux:card>
                @endif

                <flux:card class="space-y-3 rounded-2xl border-bark/15 p-5">
                    <h2 class="journal-panel-heading">Downloads</h2>
                    <flux:button :href="route('articles.download', ['token' => $article->download_token, 'format' => 'pdf'])"
                        variant="primary" icon="arrow-down-tray" class="w-full">Download PDF</flux:button>
                    <flux:button :href="route('articles.download', ['token' => $article->download_token, 'format' => 'md'])"
                        icon="document-text" class="w-full">Download as text</flux:button>
                </flux:card>

                @guest
                    <p class="px-1 text-sm leading-relaxed text-bark">
                        Want it to sound even more like you?
                        <flux:link :href="route('dashboard')">Sign in and add writing samples</flux:link>
                    </p>
                @endguest
            </aside>
        </div>
    </article>
</x-layouts.app>
