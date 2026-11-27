# marquee-api

A REST API that drives the 256 × 64 LED matrix display (four 64×64 HUB75 panels on an
Adafruit Matrix Portal S3; firmware lives in `~/Projects/MatrixTest`).

The API decides **what** the display shows, **for how long**, and **with what data**. The
display is a thin client: it fetches a playlist, shows each view in turn, and repeats.

**Status:** planning (draft 0.1, 2026-11-27). No code yet.

```
   Open-Meteo        RSS feeds        (later: calendar, to-dos, monitoring...)
        \               |               /
         v              v              v
   +-----------------------------------------+
   | marquee-api                             |
   |   collectors  -> cache                  |  scheduled fetches, cleanup, rounding
   |   views + playlists (server config)     |  what to show, in what order, how long
   |   REST  /v1/displays/{display}/...      |
   +-----------------------------------------+
                        | JSON over Wi-Fi
                        v
   +-----------------------------------------+
   | Matrix Portal S3 + 4 panels (firmware)  |
   |   one renderer per template             |  draws; no data logic
   +-----------------------------------------+
```

## Documents

| Doc | What it covers |
|---|---|
| [docs/api.md](docs/api.md) | Principles, concepts, conventions, endpoints, the playlist, timing rules, device behavior |
| [docs/templates/weather.today.md](docs/templates/weather.today.md) | Today's weather: current conditions, high/low, sunrise/sunset, wind, humidity |
| [docs/templates/weather.forecast.md](docs/templates/weather.forecast.md) | 5- or 7-day forecast |
| [docs/templates/news.headlines.md](docs/templates/news.headlines.md) | Headlines from one or more sources, with logos and per-headline timing |
| [docs/templates/weather-conditions.md](docs/templates/weather-conditions.md) | Shared weather condition codes and icon fallbacks |
| [docs/open-questions.md](docs/open-questions.md) | Decisions still to make, each with a recommendation |

Templates are prototypes. Expect them to change; each has a version number so the
firmware and API can change at different times.
