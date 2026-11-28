# `clock.cities` v1

The current time in one to four cities, as analog or digital clocks.

## Layout (256 × 64)

The display is split into one column per city (64 px wide with four cities, 128 px with
two). Each column has the clock and the city's name under it.

**Digital:**

```
+----------------+----------------+----------------+----------------+
|      9:41      |      2:41      |     11:41      |      1:41      |  time, large
|       AM       |       PM       |       PM       |       AM  +1   |  AM/PM (12-hour), and +1 / -1 for another day
|   CINCINNATI   |     LONDON     |     DUBAI      |     TOKYO      |  name, small
+----------------+----------------+----------------+----------------+
```

**Analog:** a round face (about 44 px across with four cities) with hour and minute hands,
the name underneath. A second hand is optional.

- Digital clocks follow the screen's `clock_24h` setting (in the playlist's screen).
- A city whose date differs from the screen's shows `+1` or `-1`.
- Times aren't sent: the device works them out from its own clock (set by NTP, or from the
  API's `Date` header) and each city's `timezone_posix`, so the clocks tick and change for
  daylight saving on their own.

## Server config (not sent)

| Key | Example | Notes |
|---|---|---|
| `cities` | `[{ "name": "London", "timezone": "Europe/London" }]` | 1–4. Names up to 12 characters; time zones are IANA names. In the web UI, searching for a city fills in both. |

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `style` | `"digital"` | `"digital"` or `"analog"`. Draw unknown values as digital. |

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data)).

```json
{
  "cities": [
    { "name": "Cincinnati", "timezone": "America/New_York", "timezone_posix": "EST5EDT,M3.2.0,M11.1.0", "utc_offset_s": -18000 },
    { "name": "London", "timezone": "Europe/London", "timezone_posix": "GMT0BST,M3.5.0/1,M10.5.0", "utc_offset_s": 0 },
    { "name": "Tokyo", "timezone": "Asia/Tokyo", "timezone_posix": "JST-9", "utc_offset_s": 32400 }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `cities` | array, 1–4 | In the order the slide lists them |
| `cities[].name` | string ≤ 12 | Printable ASCII, as typed (not upper-cased) |
| `cities[].timezone` | string | IANA name |
| `cities[].timezone_posix` | string, or null | POSIX TZ string with the daylight saving rules; use it with `setenv("TZ", …)` / `localtime_r()` |
| `cities[].utc_offset_s` | int | Offset from UTC when the view was generated. Enough for firmware that doesn't use `timezone_posix`, but it won't follow a daylight saving change mid-showing. |

The status is always `ok`: there's no upstream source.
