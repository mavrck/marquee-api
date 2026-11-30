# `message.scroll` v1

Your own text scrolling across the display, with an optional title above it. A normal
playlist slide: for something that has to cut in straight away, send an
[interruption](../api.md#interruptions) instead.

## Layout (256 × 64)

With a title:

```
+----------------------------------------------------------------+
|  WELCOME                                                        |  title, in title_color, left-aligned
|                                                                 |
|   ...sign in at the front desk. Wi-Fi: Guest / password  <--    |  text, large, scrolling right to left
+----------------------------------------------------------------+
```

Without a title, the text scrolls through the middle of the display.

- The text starts off the right edge and scrolls left at `speed_px_s` pixels a second.
  When its end has passed the left edge, it starts again, for the whole `duration_s`.
- Text short enough to fit still scrolls, so the slide behaves the same whatever its length.

## Server config (not sent)

None. The title and text are the slide's own and arrive as its content.

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `text_color` | `"#FFFFFF"` | |
| `title_color` | `"#FFAA28"` | |
| `speed_px_s` | `40` | 10–120. At 40, text crosses a 256-pixel display in about 6 seconds. |

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data)).

```json
{
  "title": "WELCOME",
  "text": "Visitors please sign in at the front desk. Wi-Fi: Guest / password on the card."
}
```

| Field | Type | Notes |
|---|---|---|
| `title` | string ≤ 24, or null | Printable ASCII; null when the slide has no title (or nothing printable is left of it) |
| `text` | string, 1–500 | Printable ASCII. Accented letters arrive without accents (`Café` → `Cafe`), `€` as `EUR`; other symbols are dropped. |

`data_as_of` is when the slide was last edited. The status is always `ok`: there's no
upstream source to fail.
