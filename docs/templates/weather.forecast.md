# `weather.forecast` v1

A multi-day forecast for one location, in the usual format: one column per day with the
day name, a condition icon, the high, the low and the chance of rain or snow. New, with
no firmware prototype yet.

## Layout (256 × 64)

The firmware lays out however many days arrive: the slide's 5 or 7, or fewer if the
weather provider returned fewer (1–7). Columns run across panel seams,
which is fine because the four panels form one continuous surface.

**7 days**: 36 px columns (7 × 36 = 252, 2 px margin each side)

```
+-----+-----+-----+-----+-----+-----+-----+
|TODAY| FRI | SAT | SUN | MON | TUE | WED |  day label (built-in font)
|rain |clear|part.|cloud|clear|rain |part.|  20 x 20 icon
| 48  | 52  | 45  | 41  | 50  | 55  | 53  |  high, temperature-colored
| 35  | 38  | 30  | 28  | 36  | 40  | 41  |  low, muted
| 80% |     | 20% |     |     | 60% |     |  precip chance, blue; hidden below precip_min_pct
+-----+-----+-----+-----+-----+-----+-----+
```

**5 days**: 51 px columns, 28 × 28 icons, high and low on one line (`52/38`), with more
space around the precipitation line.

Today's column is highlighted (brighter label, or a subtle background) when
`highlight_today` is on.

## Server config (not sent)

| Key | Example | Notes |
|---|---|---|
| `location` | `{ "name": "CINCINNATI", "latitude": 39.1015, "longitude": -84.5125 }` | Usually shared with a `weather.today` view |
| `units` | `"imperial"` | |
| `days` | `7` | 5 or 7. Open-Meteo provides up to 16. |
| `include_today` | `true` | `false` starts with tomorrow |
| `today_label` | `"TODAY"` | Label for day 0; `null` uses the weekday name |

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `highlight_today` | `true` | |
| `precip_min_pct` | `20` | Hide the precipitation line for a day below this |
| `style` | `"columns"` | Later: `"range"`, which draws a bar from low to high scaled to the week's range, as many weather apps do |

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data)).

```json
{
  "location": { "name": "CINCINNATI" },
  "units": { "temp": "F" },
  "days": [
    { "date": "2026-11-27", "label": "TODAY", "is_today": true,  "condition": "rain",          "high": 48, "low": 35, "precip_chance": 80 },
    { "date": "2026-11-28", "label": "SAT",   "is_today": false, "condition": "clear",         "high": 52, "low": 38, "precip_chance": 5 },
    { "date": "2026-11-29", "label": "SUN",   "is_today": false, "condition": "partly_cloudy", "high": 45, "low": 30, "precip_chance": 20 }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `location.name` | string ≤ 12 | Printable ASCII, as the slide names it |
| `units.temp` | string | `F` or `C` |
| `days` | array, 1–7 | In date order, starting from the screen's current date (or the day after): the slide's 5 or 7 days, fewer only if the weather data doesn't reach that far. If it doesn't include today, the view is a `503`. The device sizes columns to the array length. |
| `days[].date` | string | `YYYY-MM-DD`, display time zone |
| `days[].label` | string ≤ 5 | Upper case, printable ASCII, as shown: the slide's `today_label` for today, otherwise the weekday (`SAT`) |
| `days[].is_today` | bool | |
| `days[].condition` | string | See [weather-conditions.md](weather-conditions.md). Daytime condition; icons always use the day variant. |
| `days[].high`, `low` | int, or null | Rounded; null if the provider gave none |
| `days[].precip_chance` | int 0–100 | 0 if the provider gave none |

Icons are drawn small and static here. Animation is optional and probably too busy across
seven columns.
