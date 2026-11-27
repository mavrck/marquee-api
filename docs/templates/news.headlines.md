# `news.headlines` v1

Headlines from one or more sources, each with its own logo and accent color. Based on the
`news_arduino` prototype. The main change: the **server** now picks the headlines and
decides how long each one stays up, so the set fills the playlist item's `duration_s`
exactly.

## Layout (256 × 64)

```
+-----------+-----------------------------------------------------+
|  (logo)   |  Headline, word-wrapped and vertically centered.     |
|  40 x 40  |  FreeSans 9pt if it fits in 3 lines, otherwise the   |
|   3/5     |  built-in font (up to 6 lines).                      |
|  12m ago  |                                                     |
|========== timer bar (2 px, accent color), fills over display_s ==|
+-----------+-----------------------------------------------------+
```

- The next headline slides up from the bottom. The logo slides with it only when the
  source changes.
- "3/5" is the headline's position within its source. "12m ago" is computed by the device
  from `published_at`, so it stays current.

## Server config (not sent)

```json
{
  "sources": [
    { "id": "ars",  "name": "Ars Technica",      "feed_url": "https://feeds.arstechnica.com/arstechnica/index", "logo": "ars-logo-512.png",   "accent": "#FF5A23", "max_headlines": 5 },
    { "id": "cbs",  "name": "CBS News",          "feed_url": "https://www.cbsnews.com/latest/rss/main",          "logo": "cbs-icon-512.png",   "logo_dark_threshold": 70, "accent": "#5AA0FF", "max_headlines": 5 },
    { "id": "wlwt", "name": "WLWT 5 Cincinnati", "feed_url": "https://www.wlwt.com/local-news-rss",              "logo": "wlwt-favicon-192.png", "accent": "#F0BE50", "max_headlines": 5 }
  ],
  "order": "by_source",
  "timing": { "mode": "reading", "words_per_minute": 180, "base_s": 4, "min_s": 8, "max_s": 20 },
  "rotation": "continue",
  "max_age_h": 24,
  "refresh_s": 900
}
```

| Key | Notes |
|---|---|
| `sources[].max_headlines` | Newest N kept from each feed |
| `sources[].logo_dark_threshold` | Near-black pixels become pure black (removes CBS's dark-gray square) |
| `order` | `by_source`: all of one source, then the next, as the prototype does. `interleave`: alternate sources. |
| `timing.mode` | `fixed`: every headline gets `seconds` (e.g. 15). `reading`: `base_s` + reading time at `words_per_minute`, clamped to `min_s`–`max_s`, so long headlines stay up longer. |
| `rotation` | `continue`: each showing picks up where the last one stopped, so a 2-minute slot doesn't replay the same headlines every cycle. `restart`: always start from the newest. |
| `max_age_h` | Leave out headlines older than this |

The server can also fetch over HTTPS without the memory tricks the firmware needed.

### How the server builds a showing

1. Take headlines in `order`, starting from this display's saved position if `rotation`
   is `continue`.
2. Give each a time from `timing`. Add headlines while the total fits in `duration_s`.
3. Spread the leftover seconds evenly across the chosen headlines, so the total equals
   `duration_s`.
4. Save the position for next time. Once every headline has been shown, start again from
   the newest.

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `slide_ms` | `700` | Transition length; counted inside each headline's `display_s` |
| `show_position` | `true` | "3/5" under the logo |
| `show_age` | `true` | "12m ago" under the logo |
| `timer_bar` | `true` | Bar along the bottom |

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data-planned)).

```json
{
  "sources": {
    "ars": {
      "name": "Ars Technica",
      "accent": "#FF5A23",
      "logo": { "id": "logo-ars-40", "url": "/api/v1/assets/logo-ars-40?h=9c1e04", "format": "rgb565le", "width": 40, "height": 40, "hash": "9c1e04" }
    },
    "cbs": {
      "name": "CBS News",
      "accent": "#5AA0FF",
      "logo": { "id": "logo-cbs-40", "url": "/api/v1/assets/logo-cbs-40?h=77b2a1", "format": "rgb565le", "width": 40, "height": 40, "hash": "77b2a1" }
    }
  },
  "headlines": [
    { "id": "a1f3", "source": "ars", "title": "NASA picks a landing site for its next lunar rover", "published_at": 1795797300, "position": { "index": 3, "total": 5 }, "display_s": 15 },
    { "id": "b72c", "source": "ars", "title": "Google ships a smaller Pixel", "published_at": 1795793100, "position": { "index": 4, "total": 5 }, "display_s": 12 },
    { "id": "c009", "source": "cbs", "title": "Storms expected across the Midwest through the weekend", "published_at": 1795798500, "position": { "index": 1, "total": 5 }, "display_s": 15 }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `sources` | object keyed by source id | Only sources that appear in `headlines` |
| `sources.*.name` | string ≤ 24 | |
| `sources.*.accent` | color | Timer bar and age text |
| `sources.*.logo` | asset | See [Assets](../api.md#assets). 40 × 40 by default (`MARQUEE_LOGO_WIDTH`/`MARQUEE_LOGO_HEIGHT`); use the reference's `width` and `height`. |
| `headlines` | array | In display order |
| `headlines[].id` | string | Stable per article (a hash of its link) |
| `headlines[].source` | string | Key into `sources` |
| `headlines[].title` | string ≤ 200 | ASCII, entities decoded, whitespace collapsed |
| `headlines[].published_at` | int or null | `null` hides the age |
| `headlines[].position` | object | 1-based place within the source's current list |
| `headlines[].display_s` | int | Includes the slide in. The sum equals the item's `duration_s`. |

Size: 10 headlines at 200 characters each is about 3 KB, well under the 16 KB target.
