# Data model

Draft 0.2, 2026-11-27. Built in `app/Models`, `app/Templates` and `app/Services`.

```
User ─┬─< Screen ─┬─< Device              (physical displays; each has its own API token)
      │           └── Playlist            (screen.playlist_id; one playlist can run on many screens)
      ├─< Playlist ─< PlaylistItem >─ Slide   (item = position + duration_s)
      ├─< Slide         (template key + version + settings JSON)
      └─< NewsSource    (feed URL, logo, accent color; news slides pick from these)

Template  (defined in code, not the database: app/Templates)
```

Everything belongs to a user and is private to that user (decided 2026-11-27; sharing
through teams or households could be added later). Ownership is checked in the
services: a screen can only show its owner's playlist, and a playlist can only hold its
owner's slides.

## Public IDs

Screens, devices, schedule blocks, interruptions, weather alert sources, calendar sources, playlists, playlist items, slides and news sources each have a short
public ID: a type prefix plus at least 6 lowercase letters and digits.

| Model | Example |
|---|---|
| Screen | `scr_h67ekc` |
| Device | `dev_iody0g` |
| Schedule block | `blk_k3j9mq` |
| Interruption | `int_k3j9mq` |
| Weather alert source | `wxa_k3j9mq` |
| Calendar source | `cal_k3j9mq` |
| Playlist | `pls_vrlrzb` |
| Playlist item | `itm_lizctk` |
| Slide | `sld_u5tqa8` |
| News source | `nws_6vr3d7` |

Public IDs are used everywhere an ID is visible: the JSON:API `id`, web UI URLs (they're
the route key) and artisan command arguments. The integer primary key stays internal
and is still what foreign keys use.

They're encoded from the integer key with [Sqids](https://sqids.org) through
`red-explosion/laravel-sqids`, so nothing extra is stored (`App\Models\Concerns\HasPublicId`,
`config/sqids.php`):

- Each model shuffles the alphabet differently, so screen 1 and device 1 get different IDs.
- A public ID with the wrong prefix matches nothing (a `dev_…` ID where a screen is expected).
- The shuffle comes from `SQIDS_SHUFFLE_KEY`. Changing it changes every public ID, so
  set it once per environment and leave it.
- Sqids make IDs hard to read at a glance, but they can be decoded. They aren't a
  security boundary: device tokens and ownership checks are.

## Objects

| Object | What it is | Key fields |
|---|---|---|
| **User** | An account that signs in to the web UI | name, email, password |
| **Screen** | What gets shown: the logical display configuration | user, name, slug (unique per user), `width_px`, `height_px`, timezone, brightness, `clock_24h`, playlist |
| **Device** | One physical display (a Matrix Portal and its panels). Several devices can show the same screen. | screen, name, API token |
| **Interruption** | Content that cuts into playlists until it expires: a message, later a weather alert or a meeting | user, source, level, all screens or linked screens, title, message, `duration_s`, `repeat_every_s`, `starts_at`, `expires_at` |
| **WeatherAlertSource** | A US place whose National Weather Service alerts become interruptions | user, name, place, latitude, longitude, alert level (severe or all), all screens or linked screens, last checked, last error |
| **CalendarSource** | A calendar (ICS link) whose events interrupt shortly before they start | user, name, ICS URL, time zone, minutes of notice, level, all screens or linked screens, last checked, last error |
| **SiteCheck** | The latest check of one URL that website monitor slides list, shared by every slide listing it | URL (and its hash), up, HTTP status, response time, error, checked at |
| **ScheduleBlock** | A recurring time when a screen shows another playlist, another brightness, or both | screen, days (ISO 1–7), `starts_at`, `ends_at`, playlist (optional), brightness (optional) |
| **Playlist** | An ordered rotation of slides | user, name |
| **PlaylistItem** | A slide's place in a playlist | playlist, slide, position, `duration_s` |
| **Slide** | A template filled in with settings, saved for reuse, such as "Cincinnati weather today" | user, name, template, `template_version`, settings (JSON) |
| **NewsSource** | An RSS, Atom or JSON Feed subscription with its branding | user, name, `feed_url`, `site_url`, `description`, `logo_path`, `accent_color` |
| **Template** | A layout the firmware can draw. Code, not data. | key, name, version, default settings, settings rules, which settings go to the device |

### Screen and Device

A **screen** is the configuration; a **device** is the hardware. The API token belongs to
the device. When a device calls the API, the API looks up its screen, so every device on
a screen gets the same content. One device's token can be replaced without affecting the
others.

In the web UI, devices are managed on their screen's page. Adding a device or rotating
its token returns the new token as JSON, shown once in a dialog; it's never put in the
session. Removing a device (or its screen) deletes its tokens explicitly, because
Sanctum's token table points at devices without a database foreign key.

### Schedule

A screen's **schedule** is a set of time blocks, such as "weekdays 07:00–09:00, the
Morning playlist" or "every day 22:00–06:30, brightness 10". Times are in the screen's
time zone. A block whose end is at or before its start runs past midnight, and its days
are the days it starts on (a Friday 22:00–06:30 block covers early Saturday). A block
changes the playlist, the brightness (0 turns the panels off), or both; whatever it
leaves out stays as the screen's own.

A screen's blocks can't overlap, so at any moment at most one applies. Outside every
block the screen shows its own playlist at its own brightness. The server works out which
block applies each time a device fetches its playlist (`ScheduleService::now()`), so the
device needs no schedule logic, and a change takes effect within one loop.

### Interruptions

An **interruption** belongs to a user and shows on all their screens or only the ones
it's linked to, and only on screens with "Allow interruptions" on. Its **level** (info,
warning, danger) sets its color. Devices poll for their screen's active ones and show
each straight away, then again every `repeat_every_s` seconds until it expires (see
[api.md](api.md#interruptions)).

They're managed on the Interruptions page: messages people send (now or scheduled for
later), and the ones weather alert sources and calendar sources make. Those update
themselves, so they can be cleared but not edited.

A **weather alert source** is a US place (found by city, town or ZIP code, or typed as
coordinates) with an alert level and its screens. `weather:alerts` asks the National
Weather Service every five minutes, one request per place, and keeps the source's
interruptions in step: new alerts are added, changed ones updated, and ones no longer
active end. Extreme and severe alerts are danger, moderate ones (watches) warning, the
rest info. A place outside the US is refused when the source is saved.

A **calendar source** is an ICS link (Google Calendar's "secret address in iCal format",
Outlook's published ICS link, or any `webcal://` link) with minutes of notice, a level
and its screens. `calendars:sync` reads each calendar every five minutes with
sabre/vobject, which expands repeating events (with their exceptions and moved
occurrences) across time zones, and schedules an interruption for each event in the
next 24 hours: from the notice before it starts until it starts, saying "Starts at
3:00PM · Room 4B". All-day and cancelled events are skipped, and events removed from the
calendar stop. The link is fetched through the same SSRF-safe client as news feeds, and
must be readable when the source is saved. Clearing one expires it rather than
deleting it, so a source that syncs doesn't bring it back. Interruptions that expired
more than a day ago are removed daily (`model:prune`).

### Slide and Template

A slide stores the template **key** (such as `weather.today`) and the template
**version** it was created with, plus its settings. `SlideService` merges the settings
over the template's defaults (lists replace the default list; nested objects merge key by
key), validates them against the template's rules, and drops unknown keys.

In the web UI, a slide is created by picking a template, then filling in that template's
settings form (one Vue component per template in `Components/Organisms/SlideSettings`).
Validation errors come back keyed `settings.<field>` so each lands next to its input.
Templates can translate settings for the web UI: the news template stores news sources
by database ID but shows and accepts public IDs (`presentSettings()` /
`normalizeInput()`). Each template also provides a description for the picker, a
one-line summary of a slide's settings for lists, and readable field names for
validation messages.

Each template lists which of its settings are **device settings** (sent to the screen in
the playlist, such as colors and animation). The rest is **server config** (location,
feed choices, timing rules) and stays on the server.

Templates don't list screen sizes. The API only sends data; each device's firmware
decides how to draw a template on its own panels. A screen's width and height are
information (for people, and later the previewer), not a rule.

| Template | Settings rules |
|---|---|
| `weather.today` | [weather.today.md](templates/weather.today.md) |
| `weather.forecast` | [weather.forecast.md](templates/weather.forecast.md) |
| `news.headlines` | [news.headlines.md](templates/news.headlines.md) |
| `message.scroll` | [message.scroll.md](templates/message.scroll.md) |
| `monitor.site` | [monitor.site.md](templates/monitor.site.md) |
| `clock.cities` | [clock.cities.md](templates/clock.cities.md) |

### NewsSource

A news source is a feed subscription. Adding one fetches the URL first and only saves
it if it's a working feed (RSS 2.0, RSS 1.0/RDF, Atom or JSON Feed, parsed with
`php-feed-io/feed-io`). A site's homepage works too: Marquee follows its
`<link rel="alternate" type="application/rss+xml">` to the feed. The name defaults to
the feed's title. A source can't be deleted while news slides use it.

Feeds are fetched by `App\Support\Http\SafeHttpClient`, which refuses anything that
isn't a public `http`/`https` address (private, loopback, link-local and cloud metadata
ranges; checked after DNS and on every redirect; connection pinned to the checked
address), uses short timeouts and a size limit, and identifies itself with the
`User-Agent` in `config('marquee.user_agent')`.

Headlines are collected every ten minutes (`news:collect` queues a `CollectNewsSource`
job per source, which runs `NewsCollector`) into the
**NewsItem** table: one row per story, keyed by a hash of its guid, with the title
already cleaned to ASCII, its link, publish date and when it was first seen. The newest
100 per source are kept. Each source records its validators (`etag`, `last_modified`)
and fetch status (`last_fetched_at`, `last_succeeded_at`, `last_error`,
`failure_count`).

A source's logo (`logo_path` for the original, `logo_hash` for the converted RGB565
bitmap and PNG preview, 40 × 40 by default per `config('marquee.logos')`; `logo_source` for where it came from) is looked for when
the source is added: the feed's image, then the website's icons (`feed` / `site`). The
user can override it with an upload or an image URL (`upload` / `url`), which automatic
lookups never replace (`NewsSourceLogos`, `LogoConverter`). `logo_black_level` turns
pixels at or below that brightness (0–255) pure black, for logos on a dark square;
`logo_checked_at` is when the weekly `logo:find` last looked for an automatic logo.

### Playlist and PlaylistItem

A playlist is a list of items, each pointing to a slide with a position and a duration.
The web UI edits a playlist in the browser and saves the name and the whole ordered list
at once (`PlaylistService::update()`): existing items are kept by their public ID, new
ones are created, missing ones are removed, and positions follow the list order. Every
item is checked first (the slide is the owner's and the duration is 1–3600 seconds), and errors are keyed `items.<index>.<field>`,
so nothing is saved unless the whole list is valid.
The same slide can appear in several playlists, or several times in one. A screen
shows one playlist, and one playlist can run on many screens.

## Rules

| Rule | Where |
|---|---|
| An interruption or weather alert source only shows on its owner's screens | `InterruptionService`, `WeatherAlertService` |
| A weather alert source must be in the US | `WeatherAlertService::save` |
| A calendar source's link must be a readable ICS calendar | `CalendarService::save` |
| A screen can only be given its owner's playlist | `ScreenService::assignPlaylist` |
| A schedule block can only use its screen owner's playlist | `ScheduleService::save` |
| A schedule block must change the playlist, the brightness, or both | `ScheduleService::save` |
| A screen's schedule blocks can't overlap | `ScheduleService::save` |
| A playlist can only hold its owner's slides | `PlaylistService::appendSlide` |
| Durations are 1–3600 seconds | `PlaylistService::appendSlide` |
| A news slide can only use its owner's news sources | `NewsHeadlinesTemplate::rules` |
| A news source must be a working feed | `NewsSourceService` (via `FeedLookupService`) |
| A news source can't be deleted while slides use it | `NewsSourceService::delete` |
| Slide settings must pass the template's rules | `SlideService` |

## What happens on delete

Screens, playlists, slides, news sources, weather alert sources and calendar sources
are **soft deleted**: they're hidden, listed on the "Recently deleted" page to restore,
and deleted for good after 30 days by the daily `model:prune`, or straight away with
"Delete forever" (`App\Models\Concerns\RestorableForThirtyDays`). Database cascades
only run on that final delete, so what a soft delete should hide is handled in code:

| Deleted | While it can be restored | When it's deleted for good |
|---|---|---|
| Screen | Its devices can't sign in (401); its slug stays taken | Its devices, their tokens and its schedule blocks are deleted, and it's unlinked from interruptions |
| Playlist | Screens and schedule blocks using it show nothing from it; they get it back if it's restored | Its items are deleted; screens using it are left with no playlist |
| Slide | It's hidden from every playlist, and back in them if it's restored | Its playlist items are deleted |
| News source | Its headlines stop being collected; its logo files stay | Its headlines and logo files are deleted |
| Weather alert source | The interruptions it made are deleted at once; restoring checks again | — |
| Calendar source | The interruptions it made are deleted at once; restoring reads it again | — |

Not soft deleted: users (everything they own is deleted), devices (a deleted token
shouldn't come back), playlist items, schedule blocks, interruptions and news items.

## Not decided yet

- Whether a slide could override its duration per playlist (today the duration lives on the
  playlist item, so it already can).
- How the news `rotation: continue` position is tracked when several devices share a
  screen. Keeping devices in step probably means choosing headlines by time slot, not by
  each device's own request history.
