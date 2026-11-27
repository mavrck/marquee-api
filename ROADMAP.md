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
- Realistic examples for every response in the API reference (a weather today, forecast
  and news slide, a playlist, errors), checked against the spec's schemas by a test.
- API documentation: spec-first OpenAPI 3.1 (`openapi/openapi.yaml`), checked against
  every API test by Spectator, published at `/docs` with Scalar, plus a generated Postman
  collection.

## To discuss

- **Decouple screen pixel size from templates.** The API only provides data (a JSON
  payload); how a template is laid out at a given size is the device's implementation
  detail, not something the web UI sets. Proposed: drop template "supported sizes" and every
  size check (assigning a playlist to a screen, adding a slide to a playlist, the greyed-out
  options in the UI). To decide: remove `width_px`/`height_px` from screens entirely, or
  keep them only as information (for example for the previewer).

## Next

### API documentation polish

- Generate the template content schemas from the shared template repository (below).

### Previewer for slides and screens

See what a display will show without the hardware.

- A view component that simulates the LED matrix at the screen's real resolution
  (width × height in pixels), drawing each pixel as a dot, so the size and limits are
  realistic (256 × 64 today, any custom size later).
- **Slide preview:** on the slide's edit page, render the slide with live data from the
  same content the device gets (`/api/v1/screen/views/{item}`), at each size its
  template supports.
- **Screen preview:** play the screen's playlist in order with the real durations, as
  the devices would.
- To decide: render in the browser (canvas, reimplementing each template's layout in
  TypeScript) or on the server (an image per frame). Either way the drawing rules have to
  match the firmware's, so the template layouts may become a shared spec.

### Shared template repository

Extract the template definitions into their own repository that both this API and the
firmware import, so the two can't drift apart. Each template would define:

- its key and version (`weather.today@1`),
- capabilities: supported screen sizes, and which settings are device settings,
- the schema of its settings and of the content the API sends (the "Data" sections in
  `docs/templates`),
- possibly the layout rules, which the previewer would also need.

A language-neutral format (JSON Schema plus a small manifest per template) could
generate the PHP template classes and validation here, the TypeScript types and
previewer in the web UI, and C structs and parsers in the firmware. Today these live in
`app/Templates`, `resources/js/Types/models.ts` and [docs/templates](docs/templates).

### Web UI

- Move the login and Account forms to FormKit, like the rest of the UI.
- Weather slides: a city search for the location (Open-Meteo geocoding) instead of typing
  latitude and longitude.
- Weather today: choose the order of the rotating details, not just which ones.
- `screen:list` / `device:list` artisan commands that show public IDs.

### Firmware

- Update the MatrixTest sketches to call the API: fetch the playlist, prefetch each
  slide's content, and send `X-Matrix-Templates`.

## Later

- Branding and theming pass (logo, color palette) over the CSS design tokens, including a
  dark mode for the web UI and the `/docs` page (both are light-only for now).
- Schedules: different playlists by time of day or day of week; night dimming.
- Interruptions for urgent content (severe weather, a meeting about to start).
- More templates: day planner, website monitor, scrolling message.
