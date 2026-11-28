# Open questions

Each has a recommendation to start from. Strike through or move into the docs once decided.

## API and infrastructure

1. **Stack.** Recommend **Laravel**: its scheduler runs the collectors, its cache holds
   upstream data, API Resources shape the JSON, and an admin UI for playlists could be added later.
2. **Hosting.** On the home network (a small always-on machine) or in the cloud?
   Recommend starting on the LAN over plain HTTP during development, then deciding. The
   firmware can already do HTTPS (TLS buffers in PSRAM).
3. **Authentication.** One bearer token per display is probably enough. Is it needed at
   all on a LAN-only server?
4. **More than one display?** The URLs already include `{display}`, which costs nothing
   even with only one display.
5. **Where playlists are edited.** A config file in the repo first, then a database plus admin UI?
   Recommend config first.

## Playlist and timing

6. ~~**Scheduling.**~~ Decided: each screen has non-overlapping time blocks (days, start
   and end time) that change its playlist and/or brightness; the server applies them at
   each playlist fetch. See [data-model.md](data-model.md#schedule).
7. ~~**Interruptions.**~~ Decided: devices poll `GET /api/v1/screen/interruptions` with an
   ETag about every 30 s; an interruption shows straight away, then repeats until it
   expires, and follows the scheduled brightness. See [api.md](api.md#interruptions).
8. **Transitions between items.** A cut, or a slide or wipe? Should the transition
   be a playlist setting?

## Weather

9. **What "today" means in the evening.** After sunset, should `weather.today` switch to
   tonight's low and tomorrow's high? Recommend: keep the calendar day for now.
10. **Forecast length.** 5 or 7 days by default, and should day 0 be today?
11. **Hourly strip.** Is it wanted in the today view, or would it be its own template?

## News

12. **Rotation.** `continue` (recommended) or `restart`? When a source publishes new
    stories mid-rotation, should they jump the queue?
13. **Timing mode.** `reading` (longer headlines stay up longer) or `fixed`?
14. **Logos.** Server-delivered bitmaps (this design) or keep compiling them into the
    firmware? Delivered bitmaps mean adding a source needs no firmware change.
15. **Characters.** ASCII only for now. Is it worth adding a font with accented characters later?

## Later templates

From the prototypes: `planner.day` (calendar, clock, next meeting, to-dos) and
`monitor.site` (status, CPU/memory, DB, users). The scrolling text one is built as
[`message.scroll`](templates/message.scroll.md). The planner can use the calendar
sources; to-dos and the monitor's system stats need a data source first.
