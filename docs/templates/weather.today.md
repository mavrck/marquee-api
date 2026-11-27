# `weather.today` v1

Current conditions plus today's summary for one location. Based on the `weather_arduino`
prototype.

## Layout (256 × 64)

```
+-------------+----------------------+--------------------------+
|  animated   |                      | CINCINNATI        7:05PM |  location + live clock
|   weather   |         55°          | Clear                    |  condition label
|    icon     |                      | Feels 50°                |  <- rotating detail line
|             |      H69°  L36°      | Wind E 4mph              |
|             |                      | Sunset 5:19PM            |  sunrise at night
+-------------+----------------------+--------------------------+
     0-63            64-152                  154-255
```

- Temperature digits are colored by value (purple when cold through to red when hot).
  The color scale is in the firmware.
- The accent color (location name, sunrise/sunset) switches with `is_day`.

## Server config (not sent)

| Key | Example | Notes |
|---|---|---|
| `location` | `{ "name": "CINCINNATI", "latitude": 39.1015, "longitude": -84.5125 }` | `name` is shown as written |
| `units` | `"imperial"` | or `"metric"` |
| `provider` | `"open_meteo"` | Free, no key; already used by the prototype |
| `refresh_s` | `600` | How often the collector calls the provider |

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `accent_day` | `"#FFAA28"` | |
| `accent_night` | `"#AA96FF"` | |
| `details` | `["feels_like", "humidity", "precip_chance"]` | Which values rotate on the detail line. Always in this order: `feels_like`, `humidity`, `precip_chance`, `uv_index`, `wind_gust`. |
| `detail_cycle_s` | `4` | Time per detail |
| `show_clock` | `true` | The device draws the clock from its own time |
| `animate_icon` | `true` | |

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data-planned)).

```json
{
  "location": { "name": "CINCINNATI" },
  "units": { "temp": "F", "speed": "mph", "precip": "in" },
  "current": {
    "temp": 55,
    "feels_like": 50,
    "condition": "clear",
    "label": "Clear",
    "is_day": false,
    "humidity": 62,
    "wind": { "speed": 4, "gust": 9, "dir": "E" }
  },
  "today": {
    "date": "2026-11-27",
    "high": 69,
    "low": 36,
    "precip_chance": 10,
    "precip_total": 0.0,
    "uv_index": 3,
    "sunrise": "7:31AM",
    "sunset": "5:14PM"
  }
}
```

| Field | Type | Notes |
|---|---|---|
| `location.name` | string ≤ 12 | |
| `units.temp` / `speed` / `precip` | string | `F`/`C`, `mph`/`km/h`, `in`/`mm` |
| `current.temp`, `feels_like` | int | Rounded |
| `current.condition` | string | See [weather-conditions.md](weather-conditions.md) |
| `current.label` | string ≤ 16 | Already chosen for day or night ("Sunny" vs "Clear") |
| `current.is_day` | bool | |
| `current.humidity` | int 0–100 | Percent |
| `current.wind.speed`, `gust` | int | `gust` optional |
| `current.wind.dir` | string ≤ 2 | 8-point compass: `N`, `NE`, `E`… |
| `today.date` | string | `YYYY-MM-DD` in the display's time zone |
| `today.high`, `low` | int | |
| `today.precip_chance` | int 0–100 | Highest hourly chance today |
| `today.precip_total` | number | Expected total, 1 decimal place. Optional. |
| `today.uv_index` | int | Daily maximum. Optional. |
| `today.sunrise`, `sunset` | string ≤ 7 | Pre-formatted in the display's clock format |

## Possible additions

- An `hourly` array (next 6 hours: label, temp, condition) for a layout with a small
  hourly strip.
- Weather alerts (watches and warnings), which could also interrupt the playlist. See
  [open questions](../open-questions.md).
