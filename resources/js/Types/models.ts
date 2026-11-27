/** The signed-in user, as shared with every page. */
export interface User {
    id: number;
    name: string;
    email: string;
}

/** A screen as listed on the Screens page. */
export interface ScreenSummary {
    /** Public ID, such as "scr_k3j9mq". */
    id: string;
    name: string;
    width_px: number;
    height_px: number;
    playlist_name: string | null;
    /** Number of physical displays showing this screen. */
    device_count: number;
}

/** A news feed as listed and edited in the web UI. */
export interface NewsSource {
    /** Public ID, such as "nws_6vr3d7". */
    id: string;
    name: string;
    feed_url: string;
    site_url: string | null;
    description: string | null;
    accent_color: string;
    /** Preview of the converted logo, or null if there's none. */
    logo_url: string | null;
    /** Where the logo came from: found automatically (feed, site) or chosen by the user (upload, url). */
    logo_source: 'feed' | 'site' | 'upload' | 'url' | null;
    /** Pixels no brighter than this (0–128) are turned off. 0 = off. */
    logo_black_level: number;
    /** Names of the news slides that use this source. */
    used_by: string[];
    /** How collection is going (news:collect). Times are ISO 8601. */
    status: {
        last_succeeded_at: string | null;
        last_error: string | null;
        failing_since: string | null;
    };
}

/** What POST /news-sources/lookup returns for a working feed. */
export interface FeedLookupResult {
    feed_url: string;
    /** True when the URL was a web page that linked to this feed. */
    discovered: boolean;
    format: string;
    title: string | null;
    site_url: string | null;
    description: string | null;
    items: Array<{
        title: string;
        link: string | null;
        published_at: string | null;
    }>;
}

/** A template from the server's catalog. */
export interface TemplateSummary {
    key: string;
    name: string;
    description: string;
    version: number;
    /** Supported screen sizes, such as ["256 × 64"]. */
    sizes: string[];
}

/** A slide as listed in the web UI. */
export interface SlideSummary {
    /** Public ID, such as "sld_u5tqa8". */
    id: string;
    name: string;
    template: string;
    template_name: string;
    /** Short description of its settings, such as "CINCINNATI · 7 days". */
    summary: string;
    /** Names of the playlists the slide is in. */
    used_in: string[];
}

/** A news source offered in the news template's checklist. */
export interface NewsSourceOption {
    id: string;
    name: string;
    accent_color: string;
}

export interface Location {
    name: string;
    /** Missing until entered. */
    latitude?: number;
    longitude?: number;
}

/** A match from the weather place search (Open-Meteo geocoding). */
export interface Place {
    name: string;
    /** State or province. */
    region: string | null;
    country: string | null;
    latitude: number;
    longitude: number;
    timezone: string | null;
}

export interface WeatherTodaySettings {
    location: Location;
    units: 'imperial' | 'metric';
    accent_day: string;
    accent_night: string;
    details: string[];
    detail_cycle_s: number;
    show_clock: boolean;
    animate_icon: boolean;
}

export interface WeatherForecastSettings {
    location: Location;
    units: 'imperial' | 'metric';
    days: 5 | 7;
    include_today: boolean;
    /** Blank means show the weekday. */
    today_label: string;
    highlight_today: boolean;
    precip_min_pct: number;
    style: 'columns';
}

export interface NewsHeadlinesSettings {
    /** Public IDs of news sources, such as "nws_6vr3d7". */
    news_source_ids: string[];
    max_per_source: number;
    order: 'by_source' | 'interleave';
    timing: {
        mode: 'fixed' | 'reading';
        seconds: number;
        words_per_minute: number;
        base_s: number;
        min_s: number;
        max_s: number;
    };
    rotation: 'continue' | 'restart';
    max_age_h: number;
    slide_ms: number;
    show_position: boolean;
    show_age: boolean;
    timer_bar: boolean;
}

export type SlideSettings = WeatherTodaySettings | WeatherForecastSettings | NewsHeadlinesSettings;

/** The data a slide form submits. `template` is only sent when creating. */
export interface SlideFormData {
    name: string;
    template?: string;
    settings: SlideSettings;
}

/** A playlist as listed in the web UI. */
export interface PlaylistSummary {
    /** Public ID, such as "pls_vrlrzb". */
    id: string;
    name: string;
    item_count: number;
    total_duration_s: number;
    /** Names of the screens showing this playlist. */
    screens: string[];
}

/** A slide offered in the playlist editor's "Add slide" dialog. */
export interface PlaylistSlideOption {
    id: string;
    name: string;
    template_name: string;
    summary: string;
    /** Why it can't be added (a screen using the playlist can't show it), or null. */
    unavailable_reason: string | null;
}

/** One row in the playlist editor. `key` only exists in the browser. */
export interface PlaylistItemInput {
    key: string;
    /** Public ID of an existing item ("itm_…"), or null for one added in this edit. */
    id: string | null;
    slide_id: string;
    duration_s: number;
}

export interface PlaylistFormData {
    name: string;
    items: PlaylistItemInput[];
}

/** The playlist being edited. */
export interface PlaylistDetail {
    id: string;
    name: string;
    screens: Array<{ name: string; size: string }>;
    items: Array<{ id: string; slide_id: string; duration_s: number }>;
}

export interface ScreenSize {
    width: number;
    height: number;
}

/** A playlist offered in the screen form. */
export interface PlaylistOption {
    id: string;
    name: string;
    /** Sizes every slide in it supports; null when it has no slides (fits any size). */
    sizes: ScreenSize[] | null;
}

/** Time zones for a <select>, grouped by region (FormKit's option-group format). */
export interface TimezoneGroup {
    group: string;
    options: Array<{ value: string; label: string }>;
}

export interface ScreenFormData {
    name: string;
    width_px: number;
    height_px: number;
    timezone: string;
    brightness: number;
    clock_24h: boolean;
    /** Public ID of a playlist, or '' for none. */
    playlist_id: string;
}

/** The screen being edited. */
export interface ScreenDetail extends Omit<ScreenFormData, 'playlist_id'> {
    id: string;
    playlist_id: string | null;
}

/** A physical display on a screen. */
export interface DeviceSummary {
    /** Public ID, such as "dev_iody0g". */
    id: string;
    name: string;
    /** ISO 8601 time its current token was issued, or null if it has none. */
    token_issued_at: string | null;
}

/** A device's newly issued token, returned once. */
export interface IssuedToken {
    device: { id: string; name: string };
    token: string;
}
