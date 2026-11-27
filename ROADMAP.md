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
- Realistic examples for every response in the API reference (a weather today, forecast
  and news slide, a playlist, errors), checked against the spec's schemas by a test.
- API documentation: spec-first OpenAPI 3.1 (`openapi/openapi.yaml`), checked against
  every API test by Spectator, published at `/docs` with Scalar, plus a generated Postman
  collection.

## Next

### Interruptions

Messages are done: their own page, on all screens or chosen ones, now or scheduled, with
a level (info, warning, danger). Screens can turn interruptions off. Still to come:

- **Weather alert sources:** each with a name, a location (place search, coordinates or a
  ZIP code), an alert level and its screens; National Weather Service alerts for it
  become interruptions.
- **Calendar sources:** an ICS link with a lead time and its screens; meetings about to
  start become info interruptions.

### Soft deletes and a "Recently deleted" page

Deleting by mistake shouldn't lose hand-built work. Soft delete playlists, slides, screens,
news sources (and weather and calendar sources once they exist), with a "Recently
deleted" page to restore them, and remove anything deleted more than 30 days ago.

- Screens: their devices stop working while the screen is deleted, and its slug stays
  reserved.
- Slides: restoring puts them back in their playlists.
- News sources: logo files stay until the source is deleted for good; slides keep its ID.
- Database cascades and "set null" don't run on a soft delete, so each of these needs
  handling in code.
- Not for devices (a deleted token shouldn't come back), playlist items, schedule
  blocks, interruptions, news items or users.

### API documentation polish

- Generate the template content schemas from the shared template repository (below).

### Previewer for slides and screens

See what a display will show without the hardware.

- A view component that simulates the LED matrix at the screen's real resolution
  (width × height in pixels), drawing each pixel as a dot, so the size and limits are
  realistic (256 × 64 today, any custom size later).
- **Slide preview:** on the slide's edit page, render the slide with live data from the
  same content the device gets (`/api/v1/screen/views/{item}`), at a chosen screen size.
- **Screen preview:** play the screen's playlist in order with the real durations, as
  the devices would.
- To decide: render in the browser (canvas, reimplementing each template's layout in
  TypeScript) or on the server (an image per frame). Either way the drawing rules have to
  match the firmware's, so the template layouts may become a shared spec.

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

- Branding and theming pass (logo, color palette) over the CSS design tokens, including a
  dark mode for the web UI and the `/docs` page (both are light-only for now).
- More templates: day planner, website monitor, scrolling message.
