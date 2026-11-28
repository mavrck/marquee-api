# `monitor.site` v1

Whether a few websites are up, and how fast they answer. Nothing more: no system stats,
history or uptime percentages.

## Layout (256 × 64)

One row per site, up to four rows a column and two columns for five to eight sites:

```
+--------------------------------+-------------------------------+
| ● Website             182 ms   | ● Status page        64 ms    |
| ● Shop                  DOWN   | ○ Blog                  …     |
| ● Docs                 95 ms   |                               |
+--------------------------------+-------------------------------+
```

- A dot per site: green for up, red for down, grey for unknown.
- Down sites say `DOWN` (in red) where the response time would be.
- With `show_response_time` off, only the dot and name are shown.

## Server config (not sent)

| Key | Example | Notes |
|---|---|---|
| `sites` | `[{ "name": "Website", "url": "https://example.com" }]` | 1–8. Names up to 20 characters; URLs must be `http://` or `https://`, and different from each other. |

## Device settings (in the playlist)

| Key | Default | Notes |
|---|---|---|
| `show_response_time` | `true` | |

## Checking

`sites:check` runs every five minutes (and a slide's sites are checked straight after it's
saved). Each URL is requested once however many slides list it, through the same
SSRF-safe client as news feeds, so private network addresses are never reached.

- **Up:** the site answered with an HTTP status below 400 (redirects are followed). A page
  over 1 MB still counts as up: it answered.
- **Down:** a status of 400 or more, a timeout, no connection, or an address that isn't
  allowed.
- **Response time:** from the start of the request to the end of the response, in
  milliseconds; only for sites that are up.

Devices never wait for a check: the view uses the latest stored result.

## Data

Returned as the `content` attribute of the view resource (see [View data](../api.md#view-data)).

```json
{
  "sites": [
    { "name": "Website", "status": "up", "response_ms": 182 },
    { "name": "Shop", "status": "down", "response_ms": null },
    { "name": "Status page", "status": "unknown", "response_ms": null }
  ]
}
```

| Field | Type | Notes |
|---|---|---|
| `sites` | array, 1–8 | In the order the slide lists them |
| `sites[].name` | string ≤ 20 | Printable ASCII |
| `sites[].status` | `up`, `down` or `unknown` | `unknown` until the site's first check. Draw unknown values as unknown. |
| `sites[].response_ms` | int, or null | Null unless up |

`data_as_of` is the oldest of the sites' last checks. The view is `stale` when that's more
than 15 minutes ago (checks have stopped running).
