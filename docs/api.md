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

| Term | Meaning | Example |
|---|---|---|
| **Display** | One physical display, identified by an id. Has a time zone, brightness and a playlist. | `office` |
| **Template** | A renderer built into the firmware. Named `family.variant`, with an integer version. | `weather.today@1` |
| **View** | A configured instance of a template on the server. Holds **server config** (location, feed URLs, timing rules) that is never sent to the device. | "Batavia weather today" |
| **Playlist item** | A view placed in a display's rotation, with a duration and **device settings** (presentation only). | weather.today, 30 s |

Every template doc separates **server config** (used by the API to collect and shape
data) from **device settings** (sent in the playlist and used by the firmware to draw).

## Device loop

```
forever:
    playlist = GET /v1/displays/{display}/playlist      # on failure: keep the last good one
    data[0]  = GET <items[0].data_url>
    for each item i in playlist.items:
        show item i for item.duration_s, using data[i]
        meanwhile, in the background, fetch data[i+1]  # (the last item prefetches nothing;
                                                       #  the next cycle starts with a new playlist)
```

- The playlist is fetched again at the start of every cycle, so changes on the server
  (including time-of-day schedules) take effect within one rotation.
- **Data fetch fails:** reuse the last good data for that item if it's younger than
  `max_stale_s` (from the playlist). Otherwise skip the item.
- **Unknown template or version:** skip the item.
- **Nothing to show** (no playlist yet, or every item skipped): show a status screen with
  Wi-Fi and API state, as the current sketches do while connecting.
- Data is fetched fresh each time an item comes up. The server caches upstream data, so
  this is cheap, and it lets the server pick fresh content each showing (for example the
  next batch of headlines).

## Conventions

- JSON, UTF-8, `snake_case` keys.
- **Text is printable ASCII** (0x20–0x7E). The firmware fonts are ASCII-only, so the
  server converts curly quotes, dashes, accented letters and HTML entities. Each template
  lists maximum lengths.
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
| `Authorization: Bearer <token>` | One token per display |
| `X-Matrix-Firmware: 0.3.0` | Firmware version, for logs |
| `X-Matrix-Templates: weather.today@1, weather.forecast@1, news.headlines@1` | Templates this firmware can draw. The server leaves out other items. |
| `If-None-Match: "<etag>"` | The server answers `304 Not Modified` when nothing changed, which saves parsing |

## Endpoints

| Method and path | Returns |
|---|---|
| `GET /v1/displays/{display}/playlist` | The rotation: which items, in what order, for how long, with device settings |
| `GET /v1/displays/{display}/views/{item_id}` | Data for one playlist item |
| `GET /v1/assets/{asset_id}` | A binary asset (a logo bitmap) |

Endpoints for editing views and playlists (an admin UI) come later.

### Playlist

`GET /v1/displays/office/playlist`

```json
{
  "schema": 1,
  "server_time": 1795799100,
  "display": {
    "id": "office",
    "timezone": "EST5EDT,M3.2.0,M11.1.0",
    "clock_24h": false,
    "brightness": 70
  },
  "max_stale_s": 1800,
  "items": [
    {
      "id": "wx-today",
      "template": "weather.today",
      "template_version": 1,
      "duration_s": 30,
      "data_url": "/v1/displays/office/views/wx-today",
      "settings": { "accent_day": "#FFAA28", "accent_night": "#AA96FF", "detail_cycle_s": 4 }
    },
    {
      "id": "news",
      "template": "news.headlines",
      "template_version": 1,
      "duration_s": 120,
      "data_url": "/v1/displays/office/views/news",
      "settings": { "slide_ms": 700, "show_position": true, "show_age": true }
    },
    {
      "id": "wx-week",
      "template": "weather.forecast",
      "template_version": 1,
      "duration_s": 20,
      "data_url": "/v1/displays/office/views/wx-week",
      "settings": { "highlight_today": true, "precip_min_pct": 20 }
    }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `schema` | int | Version of the playlist format itself |
| `server_time` | int | Lets the device set its clock if NTP fails |
| `display.timezone` | string | POSIX TZ string, passed to `configTzTime()` |
| `display.clock_24h` | bool | For anything the device formats itself |
| `display.brightness` | int 0–255 | Hardware brightness. The server can lower it at night. |
| `max_stale_s` | int | How old cached item data may be before the item is skipped |
| `items[].id` | string | Unique within the playlist. Also the key for the device's data cache. |
| `items[].template` / `template_version` | string / int | Which renderer to use |
| `items[].duration_s` | int | Total time on screen, including transitions |
| `items[].data_url` | string | Path relative to the API base URL |
| `items[].settings` | object | Device settings for this template (see each template doc) |

The same view can appear more than once in a playlist with different ids, for example
weather between every other view.

### View data

`GET /v1/displays/office/views/wx-today`

```json
{
  "template": "weather.today",
  "template_version": 1,
  "status": "ok",
  "generated_at": 1795799100,
  "data_as_of": 1795798800,
  "data": { "...": "template-specific, see the template docs" }
}
```

| Field | Notes |
|---|---|
| `status` | `"ok"`, or `"stale"` (upstream failed, so this is older cached data; still worth showing) |
| `generated_at` | When the API built this response |
| `data_as_of` | When the upstream data was collected |
| `data` | The template's payload |

HTTP status: `200` with data, `304` if unchanged, `503` when there's nothing usable (the
device skips the item), `404` for an unknown item.

### Assets

Logos are delivered as raw bitmaps so the firmware can draw them directly with
`drawRGBBitmap()`.

An asset is referenced in JSON like this:

```json
{ "id": "logo-ars-40", "url": "/v1/assets/logo-ars-40?h=9c1e04", "format": "rgb565le", "width": 40, "height": 40, "hash": "9c1e04" }
```

- `rgb565le`: width × height × 2 bytes, row by row, little-endian 16-bit RGB565 (the
  ESP32's native order). Transparency is turned black. A 40 × 40 logo is 3,200 bytes.
- The URL includes the hash and is served with `Cache-Control: immutable`. The device
  caches assets by hash (in PSRAM, maybe later in flash) and downloads only new hashes.
- The server converts source PNGs. This replaces `assets/png_to_rgb565.py` in the
  firmware project.

## Timing rules

- `duration_s` on every playlist item is the total time on screen.
- For templates that show a sequence (news headlines), the server picks items and gives
  each a `display_s`. These add up to exactly `duration_s`. The device just follows them.
- The device never extends or shortens an item. If its data runs out early (for example
  fewer headlines than expected), it holds the last frame until `duration_s` ends.
