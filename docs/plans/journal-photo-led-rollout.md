# Plan: roll out the photo-led garden journal (direction B)

Status: direction chosen 2026-12-05. Nothing rolled out yet. Live templates untouched.

## Background

Brief: keep the app's functionality, but make it feel like keeping a personal
garden journal. Two local prototypes of the same entry were compared:
A (spare, date-led field notebook) and **B (photo-led garden journal), which was chosen**.

The prototype is the reference design:

- Live: `https://tips-from-the-garden.test/prototypes/journal-entry/photo`
  (side-by-side compare at `/prototypes/journal-entry`)
- View: `resources/views/prototypes/journal-entry/photo.blade.php`
- Shell + shared Alpine `journalEntry` component (player, seek, inline correction):
  `resources/views/prototypes/journal-entry/layout.blade.php`
- Fixture content: `resources/prototypes/journal-entry.php` (fields marked NEW
  don't exist in the data model yet)
- Routes: `routes/prototypes.php`, required from `routes/web.php` only when
  `APP_ENV=local`
- Assets + reference screenshots (gitignored): `storage/app/private/prototypes/`
  and `storage/app/private/prototypes/screens/*.png`

What B looks like: the first photo is a full-bleed cover (4:5 on phone, 16:8
rounded on desktop) with the date, title and a "Hear your memo" pill player on
it. Serif body with a drop cap. Remaining photos sit inline after the paragraph
they belong to (a pair in a 2-up grid). A sticky side panel (20rem, `lg:`) holds
"In this entry" (tags + recorded/memo/where), "What you said" (transcript,
collapsed to its first line) and "Earlier this year" (neighbour entries).
Cream page (`#f4efe4`), moss (`#2d4226`), bark (`#5a4636`). "Fix" and "Hear this
bit" links under each paragraph (always visible on phone, shown on hover on desktop).

## Current journey (what exists)

| Step | Route | Code |
|---|---|---|
| Record | `/` (auth) | `App\Livewire\UploadForm` + Alpine `voiceRecorder` in `resources/js/app.js` |
| Wait | `/status/{uuid}` | `App\Livewire\SubmissionStatus` (polls 3s) |
| Read | `/a/{token}` | `ArticleController@show` → `resources/views/articles/show.blade.php` |
| Find again | `/dashboard` | `App\Livewire\Dashboard` → `resources/views/livewire/dashboard.blade.php` (Journal tab: title + date only, search on title/body) |

Gaps B addresses: source audio is never playable after sending (file kept at
`submissions.audio_path`); no way to correct an entry; the desk list gives
nothing to recognise an old entry by.

## Phases

### Phase 1: restyle with existing data (recommended first; no decisions needed)
1. Rebuild `articles/show.blade.php` in B's language:
   - Cover = first photo via the existing `articles.photo` route (full size).
     **Fallback when there are no photos** (most current entries): a cover
     without an image, e.g. a moss/cream panel with a large date, season optional.
   - Remaining photos inline after paragraph 2, or as a 2-up block at the end if
     the body is short. Keep the photo URLs; the scheme is permanent (ADR 0002).
   - Side panel: date, recorded time, source (`Submission` source labels from the
     dashboard), "What you said" using `transcript->raw_text` (plain text, no
     timestamps yet), plus PDF/text downloads.
   - Keep the EU AI label (`$article->is_ai_assisted`) and the guest "sign in"
     prompt.
   - No player and no Fix links in this phase.
2. Desk Journal tab (`dashboard.blade.php`): each row gets the photo thumbnail
   (`articles.photo` with `size=thumb`) or a date tile, plus the first line of the
   body. Mirrors B's "Earlier this year" cards.
3. Move the prototype tokens (`--pj-*`) into `@theme` in `resources/css/app.css`
   as real tokens (e.g. `--color-cream`, `--color-moss`, `--color-bark`), or
   map them onto the existing garden palette.
4. Leave `articles/pdf.blade.php` and emails alone unless asked.
5. Tests: add or adjust feature tests for the entry page with and without photos
   and with and without a transcript, and for the desk list thumbnail/first line.
   `php artisan test`, `vendor/bin/pint`.

### Phase 2: "What you said" with timestamps
Store whisper.cpp segments (start time + text) when transcribing, and render the
transcript as tappable lines. Needs a migration (e.g. `transcripts.segments`
JSON) and `TranscribeAudio` / whisper driver changes. The fake driver must
produce segments too.

### Phase 3: "Hear your memo" player. **Needs James's decision first**
Requires a token-gated audio route like `articles.photo`. Privacy: anyone with
an entry link (emailed out) could hear the gardener's voice. Options: owner-only
(auth), token-gated, or an opt-in setting. Write an ADR in `docs/adr/`. Serve a
browser-safe format (MediaRecorder webm doesn't report duration; the prototype
transcoded to m4a with ffmpeg).

### Phase 4: Fix-in-place corrections. **Needs a decision first**
Owner-only (signed in); the public token page stays read-only. Edits
`Article.body_md` (Twill revisions exist on `Article`). Decide whether the
corrected text feeds the voice profile (`WritingSample`) instead of, or as well
as, the original.

### Phase 5: extracted tags, place, season
Have the writer return mentions and place alongside `# title` (see the
`BuildsArticlePrompts` trait; output parsing in each writer), store them, and
show them in the side panel and desk. Season comes from date + `users.region`.

## Also outstanding
- Record screen (not prototyped): move the stop button into the bottom thumb
  zone, and make the whole screen change colour while recording.
- Mobbin references were never gathered (paid plan required). Rerun if James
  upgrades: recording outdoors one-handed, reviewing a voice-derived note,
  revisiting a journal.
- Local test account `design-proto@tipsfromthegarden.test` (user id 5, with
  copies of three demo entries) was created for screenshots. Its password was
  in a session scratchpad that may be gone; reset it with tinker if needed.
  James hasn't said whether to delete it.

## Gotchas
- The running Vite dev server sometimes serves a stale stylesheet after new
  Blade files add classes. `touch resources/css/app.css` fixes it.
- Herd injects an "Edit with Herd" overlay (`#herd-ai-host`); the prototype
  shell hides it.
- Chrome's window wouldn't shrink to phone width. For 390px captures use
  DevTools-protocol device emulation (headless `--window-size` has a minimum width).

---

## Handoff prompt (paste into a new agent)

> You're picking up a design rollout in the Laravel app at
> `/Users/jamesgillispie/Websites/tips-from-the-garden` (Laravel 12, Livewire 4,
> Flux, Tailwind v4, Herd at https://tips-from-the-garden.test). Read
> `CLAUDE.md`, then `docs/plans/journal-photo-led-rollout.md`.
>
> James chose prototype B, the photo-led garden journal. The reference design is
> live at `/prototypes/journal-entry/photo` and its source is in
> `resources/views/prototypes/journal-entry/`. Screenshots are in
> `storage/app/private/prototypes/screens/`.
>
> Do **Phase 1 only**: restyle the public entry page
> (`resources/views/articles/show.blade.php`) and the desk Journal list
> (`resources/views/livewire/dashboard.blade.php`) in B's visual language, using
> only data that already exists. Include a good no-photo fallback, since most
> entries have no photos. Don't change the photo URL scheme, models,
> migrations, the pipeline, emails or the PDF. Don't build the audio player or
> corrections; those need James's decisions (Phases 3–4).
>
> Before finishing: check both pages in Chrome at phone and desktop widths
> (with and without photos), add or adjust feature tests, run
> `php artisan test` and `vendor/bin/pint`, and leave everything uncommitted
> for James to review. Then summarise what changed and list the Phase 3–4
> decisions he needs to make.
