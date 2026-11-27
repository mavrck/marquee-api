# `alert` v1

What an [interruption](../api.md#interruptions) shows: a title and an optional message in
a strong color, cutting into the playlist. Used for messages sent from the web UI, and
later severe weather alerts and meetings about to start.

## Layout (256 × 64)

```
+----------------------------------------------------------------+
| ##  FIRE DRILL                                                  |  title, large, in `color`
| ##                                                              |  (a color bar on the left)
|     Fire drill at 2:00. Please leave by the east stairs. -->    |  message, scrolling if long
+----------------------------------------------------------------+
```

- With no message, the title is centred vertically.
- The message scrolls right to left if it doesn't fit, repeating for the whole `duration_s`.
- `color` is for the bar and the title; the message is white.

## Data

| Field | Type | Notes |
|---|---|---|
| `title` | string, ≤ 32 | Printable ASCII |
| `message` | string ≤ 200, or null | Printable ASCII; null when there's only a title |
| `level` | `info`, `warning` or `danger` | How serious it is. Unknown values: draw as `info`. |
| `color` | `#RRGGBB` | The level's color (info blue, warning orange, danger red), for firmware that doesn't map levels itself |

## Timing

Set per interruption, outside `content`: `duration_s` (each showing), `repeat_every_s`
(from the start of one showing to the next) and `expires_at`. See
[api.md](../api.md#interruptions).
