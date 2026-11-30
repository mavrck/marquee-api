# API design

Draft 0.1, 2026-11-27.

## Principles

1. **The server does the thinking.** Fetching, parsing, text cleanup, unit conversion,
   rounding, formatting, deciding what fits and how long things stay on screen all happen
   in the API. The firmware draws what it's given.
2. **The device formats only what changes while it's on screen:** the clock, "12m ago",
   countdowns. Everything else arrives as a display-ready value.
3. **Playlist durations are authoritative.** If the playlist says news gets 120 s, the
   display shows news for 120 s. Templates with several items (headlines) get per-item
   timings from the server that add up to that duration.
4. **Small responses.** Aim for under 16 KB per response. The device parses into PSRAM
   (2 MB), but internal RAM is tight (about 50–80 KB free with Wi-Fi running).
5. **Fail soft.** The display never goes blank because the API is slow or down. It reuses
   the last good data or skips a view.
6. **Forward compatible.** The device ignores fields it doesn't know. The server only
   sends templates the firmware says it supports.

## Concepts

See [data-model.md](data-model.md) for the full model. In short:

| Term | Meaning | Example |
|---|---|---|
| **Screen** | What a display shows: size, time zone and playlist. | "Office", 256 × 64 |
| **Device** | One physical display. It belongs to a screen and has its own API token. Several devices can show the same screen. | "Office wall" |
| **Template** | A layout built into the firmware. Named `family.variant`, with an integer version. Defined in code. | `weather.today@1` |
| **Slide** | A template filled in with settings, saved for reuse. Holds **server config** (location, feeds, timing rules) that is never sent to the device, plus **device settings** that are. | "Cincinnati weather today" |
| **Playlist** | An ordered list of slides, each with a duration. | "Everyday" |

Every template doc separates **server config** (used by the API to collect and shape
data) from **device settings** (sent in the playlist and used by the firmware to draw).

## Device loop

```
forever:
    playlist = GET /api/v1/screen/playlist             # on failure: keep the last good one
    data[0]  = GET <items[0].links.data>
    for each item i in playlist.items:
        show item i for item.duration_s, using data[i]
        meanwhile, in the background, fetch data[i+1]  # (the last item prefetches nothing;
                                                       #  the next cycle starts with a new playlist)
```

- The playlist is fetched again at the start of every cycle, so changes on the server
  (including the screen's schedule) take effect within one rotation. The server applies
  the schedule: the playlist and brightness in the response are the ones for that moment.
- **Interruptions:** also poll `GET /api/v1/screen/interruptions` with `If-None-Match`,
  at an interval set in the firmware's configuration (30 seconds in its example). When
  one appears, cut in right away (see [Interruptions](#interruptions)). Each poll wakes
  the server if it's asleep, so a longer interval costs less, at the price of
  interruptions starting a little later.
- **Data fetch fails:** reuse the last good data for that item if it's younger than
  `max_stale_s` (from the playlist). Otherwise skip the item.
- **Unknown template or version:** skip the item.
- **Nothing to show** (no playlist yet, or every item skipped): show a status screen with
  Wi-Fi and API state, as the current sketches do while connecting.
- Data is fetched fresh each time an item comes up. The server caches upstream data, so
  this is cheap, and it lets the server pick fresh content each showing (for example the
  next batch of headlines).

## Conventions

- **[JSON:API](https://jsonapi.org/format/).** Responses are JSON:API documents with
  `Content-Type: application/vnd.api+json`. Each resource object has `type`, `id`,
  `attributes` and, where needed, `relationships`, `links` and `meta`. They're built with
  Laravel's built-in `JsonApiResource`.
- Resource `type`s are plural snake_case (`screens`, `playlist_items`), following
  Laravel's default naming.
- Resource `id`s are public IDs such as `scr_h67ekc` (see
  [data-model.md](data-model.md#public-ids)), never the database's integer keys.
- Attribute names are `snake_case`. JSON:API recommends camelCase but doesn't require it,
  and snake_case matches Laravel and the firmware.
- Errors are JSON:API error objects (see [Errors](#errors)).
- UTF-8.
- **Text is printable ASCII** (0x20–0x7E). The firmware fonts are ASCII-only, so the
  server converts curly quotes, dashes, accented letters and HTML entities, and drops
  anything else (emoji). Each template lists maximum lengths; text longer than its limit
  is cut to fit and ends in `...`.
- **No degree sign in text.** The device draws degree marks itself next to temperatures.
- **Timestamps** are integer Unix seconds (UTC) in fields ending `_at`.
- **Times that don't tick** (sunrise, a meeting's start) also come pre-formatted as
  strings, such as `"5:19PM"`, using the display's clock format.
- **Numbers that are shown** are already rounded to display precision (usually whole
  numbers).
- **Colors** are `"#RRGGBB"`.
- **Units** are stated in a `units` object, never assumed.
- Durations in seconds end in `_s`. Animation times in milliseconds end in `_ms`.
- Optional fields may be missing or `null`. The device treats both the same.

## Requests from the device

| Header | Purpose |
|---|---|
| `Authorization: Bearer <token>` | Each device has its own token: a Sanctum token owned by the `Device` model. The token identifies the device and therefore its screen, so URLs don't include an id. Create one with `screen:create --device=…` or `device:create`, and replace one with `device:rotate-token`. |
| `Accept: application/vnd.api+json` | Recommended. API errors come back as JSON:API either way. |
| `X-Matrix-Templates: weather.today@1, weather.forecast@1, news.headlines@1, message.scroll@1, monitor.site@1, clock.cities@1, alert@1` | Templates this firmware can draw. The server leaves out other playlist items, and sends no interruptions without `alert@1`. **Always send it:** without it, every template is assumed to be supported. |
| `If-None-Match: "<etag>"` | The server answers `304 Not Modified` when nothing changed, which saves parsing |

The API accepts bearer tokens only. A signed-in web session can't call it.

## Endpoints

All API routes are under `/api`, versioned as `/api/v1`.

The contract is [`openapi/openapi.yaml`](../openapi/openapi.yaml) (OpenAPI 3.1). It's
published at **`/docs`** (no sign-in) with a Postman collection to download, and the API
tests check every request and response against it with Spectator, so the code can't
drift from it. Change the spec first when changing the API.

| Method and path | Status | Returns |
|---|---|---|
| `GET /api/v1/screen` | **built** | The screen of the device that owns the token (`screens`) |
| `GET /api/v1/screen/playlist` | **built** | The rotation: which items, in what order, for how long, with device settings |
| `GET /api/v1/screen/views/{item}` | **built** | Data for one playlist item |
| `GET /api/v1/screen/interruptions` | **built** | Content that cuts into the playlist right now (usually none) |
| `GET /api/v1/assets/{asset}` | **built** | A binary asset (a logo bitmap). Not JSON:API: raw bytes. |

Managing screens, devices, slides and playlists happens in the web UI (signed in with email and
password), not through this API.

### Screen

`GET /api/v1/screen`

```json
{
  "data": {
    "id": "scr_h67ekc",
    "type": "screens",
    "attributes": {
      "name": "Office",
      "slug": "office",
      "width_px": 256,
      "height_px": 64,
      "timezone": "America/New_York",
      "brightness": 70,
      "clock_24h": false,
      "created_at": "2026-11-27T16:50:36.000000Z",
      "updated_at": "2026-11-27T16:50:36.000000Z"
    },
    "links": { "self": "https://marquee.example/api/v1/screen" }
  }
}
```

### Playlist

`GET /api/v1/screen/playlist`

The playlist relates to the screen and to its items. Both are returned in `included`,
so a single request gives the device everything it needs.

```json
{
  "data": {
    "type": "playlists",
    "id": "pls_vrlrzb",
    "attributes": { "schema": 1, "name": "Everyday", "max_stale_s": 1800, "loop_s": 170 },
    "relationships": {
      "screen": { "data": { "type": "screens", "id": "scr_h67ekc" } },
      "items": {
        "data": [
          { "type": "playlist_items", "id": "itm_lizctk" },
          { "type": "playlist_items", "id": "itm_x3dk9r" },
          { "type": "playlist_items", "id": "itm_8pw2fq" }
        ]
      }
    }
  },
  "included": [
    {
      "type": "screens",
      "id": "scr_h67ekc",
      "attributes": { "name": "Office", "width_px": 256, "height_px": 64, "timezone": "America/New_York", "timezone_posix": "EST5EDT,M3.2.0,M11.1.0", "clock_24h": false, "brightness": 70 }
    },
    {
      "type": "playlist_items",
      "id": "itm_lizctk",
      "attributes": {
        "template": "weather.today",
        "template_version": 1,
        "duration_s": 30,
        "settings": { "accent_day": "#FFAA28", "accent_night": "#AA96FF", "detail_cycle_s": 4 }
      },
      "links": { "data": "/api/v1/screen/views/itm_lizctk" }
    },
    {
      "type": "playlist_items",
      "id": "itm_x3dk9r",
      "attributes": {
        "template": "news.headlines",
        "template_version": 1,
        "duration_s": 120,
        "settings": { "slide_ms": 700, "show_position": true, "show_age": true }
      },
      "links": { "data": "/api/v1/screen/views/itm_x3dk9r" }
    },
    {
      "type": "playlist_items",
      "id": "itm_8pw2fq",
      "attributes": {
        "template": "weather.forecast",
        "template_version": 1,
        "duration_s": 20,
        "settings": { "highlight_today": true, "precip_min_pct": 20 }
      },
      "links": { "data": "/api/v1/screen/views/itm_8pw2fq" }
    }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `attributes.schema` | int | Version of the playlist format itself |
| `attributes.name` | string | For logs |
| `attributes.loop_s` | int | Length of one pass through the items listed (after template filtering) |
| HTTP `Date` header | | The server's time, so the device can set its clock if NTP fails. It's in a header, not the body, so the body (and its ETag) only changes when the playlist does. |
| `attributes.max_stale_s` | int | How old cached item data may be before the item is skipped |
| `relationships.items` | array | Display order. The device looks each one up in `included`. |
| screen `timezone_posix` | string | POSIX TZ string for `configTzTime()`, derived from `timezone` |
| screen `clock_24h` | bool | For anything the device formats itself |
| screen `brightness` | int 0–255 | Hardware brightness for now, after the screen's schedule (for example dimmed at night). 0 means panels off. |
| item `id` | string | The playlist item's public ID (`itm_…`). Also the key for the device's data cache. |
| item `template` / `template_version` | string / int | Which renderer to use |
| item `duration_s` | int | Total time on screen, including transitions |
| item `settings` | object | Device settings for this template (see each template doc) |
| item `links.data` | string | Where to fetch the item's data, relative to the API host |

A screen without a playlist gets `{"data": null}` with `meta.reason`. Items whose
`template@version` isn't in the device's `X-Matrix-Templates` header are left out. Only
each template's device settings are sent; server config (locations, feeds, timing rules)
never is.

The same slide can appear more than once in a playlist; each appearance is its own item
with its own id, for example weather between every other slide.

### View data

`GET /api/v1/screen/views/itm_lizctk`

```json
{
  "data": {
    "type": "views",
    "id": "itm_lizctk",
    "attributes": {
      "template": "weather.today",
      "template_version": 1,
      "status": "ok",
      "generated_at": 1795799100,
      "data_as_of": 1795798800,
      "content": { "...": "template-specific, see the template docs" }
    }
  }
}
```

| Attribute | Notes |
|---|---|
| `status` | `"ok"`, or `"stale"` (upstream failed, so this is older cached data; still worth showing) |
| `generated_at` | When the API built this response |
| `data_as_of` | When the upstream data was collected |
| `content` | The template's payload: the **Data** section of each template doc |

HTTP status: `200` with data, `304` if unchanged, `503` when there's nothing usable (the
device skips the item), `404` for an item that isn't in the screen's current playlist
(fetch the playlist again). `generated_at` and `data_as_of` are Unix seconds.

How content is produced (`app/SlideData`):

- **Weather:** one Open-Meteo request per location, units and time zone serves both
  weather templates, cached for 10 minutes. If Open-Meteo is down, the last good response
  is served with `status: "stale"`.
- **News:** every ten minutes the scheduler runs `news:collect`, which queues a
  `CollectNewsSource` job per source (failing feeds back off). The jobs read feeds through the SSRF-safe client into the `news_items`
  table, using conditional requests and backing off from failing feeds. A device request
  only reads the database, never a feed. Headlines are cleaned to printable ASCII (max 200
  characters), filtered by age, ordered, timed, and fitted so their `display_s` add up to
  exactly the item's `duration_s`. While a source's feed is failing, content is
  `status: "stale"`. "Continue where it left off" is worked out from the
  clock (the showing number is the current time divided by the playlist's loop length),
  so every device on a screen gets the same headlines at the same time.

### Interruptions

Content that skips the playlist queue: a message sent from the web UI, a severe weather
alert (`source: weather`), or an event about to start (`source: calendar`). Poll at the
firmware's configured interval (30 seconds in its example) with `If-None-Match`; the
answer is `304 Not Modified` until one starts, changes or ends.

```json
{
  "data": [
    {
      "type": "interruptions",
      "id": "int_k3j9mq",
      "attributes": {
        "template": "alert",
        "template_version": 1,
        "source": "manual",
        "duration_s": 20,
        "repeat_every_s": 300,
        "starts_at": 1795810500,
        "expires_at": 1795814100,
        "content": { "title": "Fire drill", "message": "Fire drill at 2:00. Please leave by the east stairs.", "level": "danger", "color": "#FF3B30" }
      }
    }
  ],
  "links": { "self": "/api/v1/screen/interruptions" }
}
```

- When an interruption appears, stop the current item, show the interruption for
  `duration_s`, then go back to the playlist (the interrupted item can simply be skipped).
- Show it again `repeat_every_s` after the last showing started, until `expires_at`.
  Several at once take turns, soonest to expire first.
- An interruption that disappears from the list (cleared or expired) isn't shown again.
- Interruptions follow the screen's scheduled brightness: panels that are off stay off.
- A screen with "Allow interruptions" off always gets an empty list.
- The content is the [`alert`](templates/alert.md) template. A device whose
  `X-Matrix-Templates` doesn't include `alert@1` gets an empty list.

### Errors

Every error on `/api` routes, including 404s and server errors, is a JSON:API error
document:

```json
{
  "errors": [
    { "status": "401", "title": "Unauthorized", "detail": "Unauthenticated." }
  ]
}
```

A `401` also means the device's screen was deleted. If the screen is restored within 30
days, the same token works again.

Validation errors (422) list one error per problem, with
`source.pointer` set to `/data/attributes/<field>`. In debug mode, 500 errors add `meta`
with the exception class, file and line. See `app/Exceptions/JsonApiExceptionRenderer.php`.

### Assets

Logos are delivered as raw bitmaps so the firmware can draw them directly with
`drawRGBBitmap()`.

An asset is referenced in JSON like this:

```json
{ "id": "76a3b24eed7218c1", "url": "/api/v1/assets/76a3b24eed7218c1", "format": "rgb565le", "width": 40, "height": 40, "hash": "76a3b24eed7218c1" }
```

The ID is the hash of the bitmap's bytes (16 hex characters), so a logo that changes gets
a new ID and URL.

- `rgb565le`: width × height × 2 bytes, row by row, little-endian 16-bit RGB565 (the
  ESP32's native order). Transparency is turned black. A 40 × 40 logo is 3,200 bytes. The size is a server setting (`MARQUEE_LOGO_WIDTH`,
  `MARQUEE_LOGO_HEIGHT`, default 40 × 40); each logo reference states its `width` and
  `height`.
- The URL is the hash, and is served with `Cache-Control: immutable`. The device caches
  assets by hash (in PSRAM, maybe later in flash) and downloads only new hashes.
- Logos are found automatically (the feed's image, then the website's icons:
  apple-touch-icon, `<link rel="icon">`, `/favicon.ico`), or set by the user (an upload or
  an image URL), which automatic lookups never replace. Automatic logos are looked for
  again weekly; an unchanged image keeps its asset ID. An optional per-logo black level
  turns near-black pixels off.
- The server converts images (PNG, JPEG, WebP, GIF) with GD,
  scaled to fit and centred on black. This replaces `assets/png_to_rgb565.py` in the
  firmware project. A device can only fetch its own account's assets.
- Every API request counts toward a per-device limit (60 a minute by default,
  `MARQUEE_API_REQUESTS_PER_MINUTE`); past it, `429` with `Retry-After`.

## Timing rules

- `duration_s` on every playlist item is the total time on screen.
- For templates that show a sequence (news headlines), the server picks items and gives
  each a `display_s`. These add up to exactly `duration_s`. The device just follows them.
- The device never extends or shortens an item. If its data runs out early (for example
  fewer headlines than expected), it holds the last frame until `duration_s` ends.
