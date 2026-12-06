{{-- Side-by-side: each direction at a 390px phone and a 1280px desktop, live (iframes), scaled to fit. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Compare — {{ $entry['title'] }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-zinc-100 p-8 text-zinc-800">
    <h1 class="font-serif text-3xl font-semibold text-garden-800">Journal entry: two directions</h1>
    <p class="mt-1 text-zinc-500">Same entry, same content. Each frame is live: scroll, play, tap a paragraph to correct it.</p>

    @foreach (['notebook' => 'A · Field notebook (spare, date-led)', 'photo' => 'B · Photo journal (photo-led)'] as $dir => $label)
        <section class="mt-10">
            <div class="flex items-baseline gap-4">
                <h2 class="text-xl font-semibold">{{ $label }}</h2>
                <a class="text-sm text-garden-700 underline" href="{{ route('prototypes.journal-entry.show', $dir) }}" target="_blank">Open full page ↗</a>
            </div>
            <div class="mt-4 flex items-start gap-8">
                <figure>
                    <div class="overflow-hidden rounded-[2rem] border-8 border-zinc-900 bg-white" style="width: 406px; height: 860px">
                        <iframe src="{{ route('prototypes.journal-entry.show', $dir) }}" style="width: 390px; height: 844px" class="block" title="{{ $label }} — phone"></iframe>
                    </div>
                    <figcaption class="mt-2 text-sm text-zinc-500">Phone · 390px</figcaption>
                </figure>
                <figure>
                    {{-- 1280×900 rendered at 0.66 scale --}}
                    <div class="overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-sm" style="width: 845px; height: 594px">
                        <iframe src="{{ route('prototypes.journal-entry.show', $dir) }}" style="width: 1280px; height: 900px; transform: scale(.66); transform-origin: 0 0" class="block" title="{{ $label }} — desktop"></iframe>
                    </div>
                    <figcaption class="mt-2 text-sm text-zinc-500">Desktop · 1280px (shown at 66%)</figcaption>
                </figure>
            </div>
        </section>
    @endforeach
</body>
</html>
