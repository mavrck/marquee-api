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

The feeds themselves are **news sources**, managed on their own page: each has its feed
URL, name, accent color and logo (found automatically, or uploaded, with a black level for
logos on a dark square). Headlines are collected for every source every ten minutes by
`news:collect`, not per slide. A slide picks sources and says how to show them:

```json
{
  "news_source_ids": [3, 7],
  "max_per_source": 5,
  "order": "by_source",
  "timing": { "mode": "reading", "seconds": 15, "words_per_minute": 180, "base_s": 4, "min_s": 8, "max_s": 20 },
  "rotation": "continue",
  "max_age_h": 24
}
```

| Key | Default | Notes |
|---|---|---|
| `news_source_ids` | `[]` | At least one of the owner's news sources, in the order to show them. The web UI shows and accepts their public IDs (`nws_…`). |
| `max_per_source` | `5` | 1–20. The newest N headlines from each source. |
| `order` | `by_source` | `by_source`: all of one source, then the next. `interleave`: alternate between sources. |
| `timing.mode` | `reading` | `fixed`: every headline gets `timing.seconds` (3–120). `reading`: `base_s` (0–30) + reading time at `words_per_minute` (60–600), rounded up and clamped to `min_s`–`max_s` (1–120, `max_s` ≥ `min_s`). |
| `rotation` | `continue` | `continue`: each showing picks up after the headlines the last one showed. `restart`: always start from the first. |
| `max_age_h` | `24` | 1–720. Leave out headlines older than this (by publish date, or when first seen if the feed gives none). |

### How the server builds a showing

1. Take each source's newest `max_per_source` headlines within `max_age_h`, and put them
   in `order`.
2. With `rotation: continue`, start at the showing number times the number of headlines
   that fit in one showing (wrapping round). The showing number is the current time
   divided by the playlist's total length, so every device on a screen gets the same
   headlines at the same time, with nothing stored per device.
3. Give each headline its time from `timing`, and add headlines while the total fits in
   `duration_s` (always at least one, and each headline at most once per showing).
4. Spread the spare seconds evenly across the chosen headlines, so the total equals
   `duration_s` exactly. A single headline longer than the slot is cut to `duration_s`.

When no source has a headline to show, the view is a `503` and the device skips the item.
While any source's feed is failing, the view is `stale` (it still shows the headlines
collected before).

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `slide_ms` | `700` | 0–5000. Transition length; counted inside each headline's `display_s` |
| `show_position` | `true` | "3/5" under the logo |
| `show_age` | `true` | "12m ago" under the logo |
| `timer_bar` | `true` | Bar along the bottom |

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data)).

```json
{
  "sources": {
    "nws_6vr3d7": {
      "name": "Ars Technica",
      "accent": "#FF5A23",
      "logo": { "id": "76a3b24eed7218c1", "url": "/api/v1/assets/76a3b24eed7218c1", "format": "rgb565le", "width": 40, "height": 40, "hash": "76a3b24eed7218c1" }
    },
    "nws_s5cywg": {
      "name": "CBS News",
      "accent": "#5AA0FF",
      "logo": null
    }
  },
  "headlines": [
    { "id": "748d9c2b36", "source": "nws_6vr3d7", "title": "NASA picks a landing site for its next lunar rover", "published_at": 1795797300, "position": { "index": 3, "total": 5 }, "display_s": 15 },
    { "id": "1fcbdc52a8", "source": "nws_6vr3d7", "title": "Google ships a smaller Pixel", "published_at": 1795793100, "position": { "index": 4, "total": 5 }, "display_s": 12 },
    { "id": "a155be124b", "source": "nws_s5cywg", "title": "Storms expected across the Midwest through the weekend", "published_at": null, "position": { "index": 1, "total": 5 }, "display_s": 15 }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `sources` | object keyed by news source public ID | Only sources that appear in `headlines` |
| `sources.*.name` | string ≤ 24 | Printable ASCII |
| `sources.*.accent` | color | Timer bar and age text |
| `sources.*.logo` | asset, or null | See [Assets](../api.md#assets). 40 × 40 by default (`MARQUEE_LOGO_WIDTH`/`MARQUEE_LOGO_HEIGHT`); use the reference's `width` and `height`. Null while the source has no logo. |
| `headlines` | array, at least 1 | In display order |
| `headlines[].id` | string, 10 characters | Stable per story: the start of a SHA-1 of its guid (or link, or title) |
| `headlines[].source` | string | Key into `sources` |
| `headlines[].title` | string ≤ 200 | Printable ASCII, entities decoded, whitespace collapsed; longer titles end in `...` |
| `headlines[].published_at` | int, or null | Unix seconds. `null` (the feed gives no date) hides the age. |
| `headlines[].position` | object | `index` (1-based) of `total`: the headline's place within its source's current list |
| `headlines[].display_s` | int ≥ 1 | Includes the slide in. The sum equals the item's `duration_s`. |

Size: there are at most `max_per_source` headlines per source (and fewer when time runs
out). Ten headlines at 200 characters each is about 3 KB, well under the 16 KB target.
