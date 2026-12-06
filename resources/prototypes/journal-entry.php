<?php

use Illuminate\Support\Carbon;

/*
| One completed journal entry, rendered identically by every prototype so the
| comparison is about layout, not copy. Grown from the real local demo memo
| "Looking for Owls" (recorded in-browser 5 Dec 2026, with its photos). The
| body and transcript are expanded illustrative copy; the audio is the real
| 8-second memo, standing in for a full-length recording.
|
| Fields marked NEW don't exist in the data model today — they're what each
| direction would need the pipeline to produce (see the design notes).
*/

return [
    'title' => 'Looking for Owls',
    'date' => Carbon::parse('2026-12-05 14:01'),
    'season' => 'Early winter',                      // NEW: derived from date + region
    'place' => 'Backyard, by the big oak',          // NEW: pulled from what was said
    'source' => 'Recorded in the garden',
    'duration' => '1:47',                           // transcripts.duration_seconds
    'ai_assisted' => true,

    // NEW: things mentioned, extracted while writing. A recognition aid for
    // revisiting — the nouns you'd half-remember weeks later.
    'mentions' => ['Barred owl', 'Bluebirds', 'The old snag', 'Big oak'],

    'body' => [
        'Out in the backyard again this afternoon, looking for the owls. Third time this week. For a long while there was nothing, so I kept going back to the big oak at the edge of the lawn, because that’s where I heard the barred owl calling last Sunday, right around dusk.',
        'What I did find were the bluebirds. A pair of them, working the old dead snag by the fence and then the low branch on the far side. They’ve been around all fall. I’m glad now that I never took that stump down. It looks untidy, but the birds use it more than anything I’ve planted.',
        'Then, just as the light was going, there it was: the barred owl, sitting on the long branch of the oak, looking straight back at me. I didn’t move for a good five minutes.',
        'Note for next week: go out closer to four-thirty, stand still longer, and leave the snag where it is.',
    ],

    // NEW: where in the memo each paragraph came from (paragraph → timestamp).
    'body_stamps' => ['0:00', '0:24', '1:02', '1:31'],

    // What was actually said, with timestamps — so a phrase in the entry can be
    // checked against the source and corrected.
    'transcript' => [
        ['0:00', 'Okay. Looking for the owls again, in the backyard. Third time this week, I think.'],
        ['0:09', 'Nothing yet. I keep coming back to the big oak, that’s where I heard it Sunday.'],
        ['0:24', 'Oh, the bluebirds are here though. Two of them, on the old snag by the fence.'],
        ['0:38', 'Really glad I never took that stump down. They use it more than anything I planted.'],
        ['1:02', 'Oh — oh, there it is. On the oak. It’s just… looking at me.'],
        ['1:31', 'Note for next week, come out around four-thirty. And leave the snag.'],
    ],

    'audio' => 'memo.m4a',

    'photos' => [
        ['file' => 'owl.jpg', 'caption' => 'The barred owl on the long oak branch, just before dusk', 'shape' => 'landscape'],
        ['file' => 'bluebird-snag.jpg', 'caption' => 'Bluebird on the old snag by the fence', 'shape' => 'portrait'],
        ['file' => 'bluebird-branch.jpg', 'caption' => 'And again on the low branch, far side', 'shape' => 'portrait'],
    ],

    // Real neighbouring entries from the local demo desk, for the
    // "where am I in my journal" strip.
    'earlier' => [
        ['title' => 'Reflections from the Garden Path', 'date' => Carbon::parse('2026-06-15'), 'line' => 'I recently had a wonderful time visiting a beautiful restaurant called Stitching House…', 'photo' => null],
        ['title' => 'Morning in the Raised Beds', 'date' => Carbon::parse('2026-06-10'), 'line' => 'I’m out by the raised beds this morning, and the tomatoes have finally set fruit.', 'photo' => null],
    ],
];
