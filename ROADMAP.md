# Roadmap

Marquee is built in steps; this is what's done and what's planned, roughly in order.
Decisions still to make are in [docs/open-questions.md](docs/open-questions.md).

## Done

- Laravel API foundation: JSON:API responses, device bearer tokens, public IDs.
- Web UI: sign-in and account settings; screens and devices; playlists (drag-and-drop
  editor); slides for three templates; news sources (RSS, Atom, JSON Feed) behind an
  SSRF-safe fetcher.
- Device API: `GET /api/v1/screen/playlist` and `GET /api/v1/screen/views/{item}`, with
  live weather (Open-Meteo) and news content, ETags, and firmware/template headers.
  See [docs/api.md](docs/api.md).

- News collection every ten minutes as queued jobs (`news:collect`, conditional requests,
  back-off, fetch status in the web UI), logos (found from the feed's image or the
  website's icon, or uploaded / an image URL as an override; converted to 40 × 40 RGB565,
  served at `/api/v1/assets/{asset}`; a per-logo black level; logos found automatically
  are looked for again weekly with `logo:find`), a per-device rate limit, and a Postman collection
  whose `baseUrl` matches the server it's downloaded from.
- Every form on FormKit (sign-in, password reset and Account too), a place search for
  weather slides (Open-Meteo geocoding fills in the name and coordinates), and
  `screen:list` / `device:list` commands that show public IDs.
- Screen size is information only: templates no longer list supported sizes, and nothing
  is refused because of a screen's width or height. Each device draws templates to fit
  its own panels.
- Schedules and night dimming: time blocks per screen (days, start and end time) that
  show another playlist, set another brightness (0 turns the panels off), or both. They
  can't overlap, and the server applies them each time a device fetches its playlist.
- Code review: backed enums for fixed sets of values, readonly value objects instead of
  loose arrays, shared logic instead of copies, and the bugs it turned up (slide content
  404s during a schedule block, new headlines miscounted once a source is full, a
  missing logo bitmap stopping `logo:convert`, duplicate slugs in `screen:create`, logo
  files left behind when a source is deleted).
- Interruptions, first part: messages on their own page, sent to all screens or chosen
  ones, now or later, with a level; they cut into the playlist straight away and repeat
  until they expire (`/api/v1/screen/interruptions`, the `alert` template). Screens can
  turn interruptions off.
- Weather alert sources: a US place (city, town, ZIP code or coordinates), an alert
  level and its screens; National Weather Service alerts become interruptions, checked
  every five minutes (`weather:alerts`).
- Calendar sources: an ICS link with minutes of notice, a level and its screens; events in
  the next 24 hours become interruptions from the notice until they start, with repeats,
  exceptions and time zones handled by sabre/vobject (`calendars:sync`).
- Soft deletes: screens, playlists, slides, news sources, weather and calendar sources
  can be restored from "Recently deleted" for 30 days, then `model:prune` deletes them
  for good. While deleted, a screen's devices can't sign in and a slide is hidden from
  its playlists.
- Branding: the cleaned-up logo (icon, simplified icon for the header and favicon, and
  wordmark), a palette drawn from it (the logo's navy, grays tinted toward it, LED blue
  as the accent, status colors from the LED squares; every text pair meets WCAG AA), and
  a dark theme that follows the system setting, `/docs` included.
- `clock.cities` template: the time in one to four cities, analog or digital; the device
  keeps the clocks ticking from each city's POSIX time zone rule.
- `monitor.site` template: up or down and response time for up to eight websites, checked
  every five minutes (`sites:check`) and straight after the slide is saved.
- `message.scroll` template: your own text scrolling across, with an optional title, its
  colors and speed.
- Realistic examples for every response in the API reference (a weather today, forecast
  and news slide, a playlist, errors), checked against the spec's schemas by a test.
- API documentation: spec-first OpenAPI 3.1 (`openapi/openapi.yaml`), checked against
  every API test by Spectator, published at `/docs` with Scalar, plus a generated Postman
  collection.
- Web UI consistency: list cards you can click anywhere, with the same Edit and Delete
  actions everywhere, a longer description on each list page, and an account menu at the
  top right (Account settings, Recently deleted, API reference, Log out).
- Production on Laravel Cloud, sized to sleep when idle: serverless Postgres, scheduler,
  managed queue. See [Production in the README](README.md#production).

## Next

### API documentation polish

- Generate the template content schemas from the shared template repository (below).

### Previewer for slides and screens

See what a display will show without the hardware.

- A view component that simulates the LED matrix at the screen's real resolution
  (width × height in pixels), drawing each pixel as a dot, so the size and limits are
  realistic (256 × 64 today, any custom size later).
- **Slide preview:** on the slide's edit page, render the slide with live data from the
  same content the device gets (`/api/v1/screen/views/{item}`), at a chosen screen size.
- **Screen preview:** play the screen's playlist in order with the real durations, and
  follow the schedule and let interruptions cut in, as devices do.
- **Unsaved changes:** a "preview content" endpoint that takes the slide form's settings
  without saving them.
- **Who draws the pixels** (discussed 2026-11-27, not started): the leaning is to
  compile the firmware's template renderers to WebAssembly with a fake framebuffer, and
  feed them the same JSON devices get. One copy of the layout code, so the preview can't
  drift from the device. It goes with the shared template repository (each template
  owning its schema and drawing code). Redrawing layouts in TypeScript or on the server
  was ruled out because it duplicates every template; mirroring a real device's
  framebuffer only shows what's on screen now.
- **Possible first step:** a text "data preview" that steps through a screen's playlist
  with each slide's content and timing (schedule and interruptions included), replaced
  by the LED view later.

### Shared template repository

Extract the template definitions into their own repository that both this API and the
firmware import, so the two can't drift apart. Each template would define:

- its key and version (`weather.today@1`),
- which settings are device settings,
- the schema of its settings and of the content the API sends (the "Data" sections in
  `docs/templates`),
- possibly the layout rules, which the previewer would also need.

A language-neutral format (JSON Schema plus a small manifest per template) could
generate the PHP template classes and validation here, the TypeScript types and
previewer in the web UI, and C structs and parsers in the firmware. Today these live in
`app/Templates`, `resources/js/Types/models.ts` and [docs/templates](docs/templates).

## Later

- More templates: a day planner (clock, date, next meeting and the rest of today's events
  from the calendar sources; to-dos need a source).
