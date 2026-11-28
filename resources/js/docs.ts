/**
 * The public API reference at /docs, rendered from openapi/openapi.yaml with Scalar.
 * Kept out of the web UI bundle: it's a separate page with its own styles.
 */
import { createApiReference } from '@scalar/api-reference';
import '@scalar/api-reference/style.css';

const element = document.getElementById('api-reference');
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');
const theme = (): 'dark' | 'light' => (prefersDark.matches ? 'dark' : 'light');

if (element) {
    const configuration = {
        url: element.dataset.specUrl,
        // Nothing leaves the page: no analytics, no fonts from Scalar's CDN, no request
        // proxy (the API is on this same origin), and none of Scalar's hosted extras
        // (the "Ask AI" agent, MCP, and the developer-tools bar).
        telemetry: false,
        withDefaultFonts: false,
        mcp: { disabled: true },
        agent: { disabled: true },
        showDeveloperTools: 'never',
        // The page's own "Test Request" covers trying the API; Scalar's hosted client
        // (client.scalar.com) isn't needed.
        hideClientButton: true,
        documentDownloadType: 'yaml',
        defaultOpenAllTags: true,
        metaData: { title: 'Marquee API' },
        // Light or dark with the system setting, like the web UI (no toggle of its own).
        forceDarkModeState: theme(),
        hideDarkModeToggle: true,
        // No promotion on our docs: Scalar's footer link has no setting, so hide it here.
        // (The MIT license doesn't require a visible credit; it's kept in the package.)
        customCss: '.darklight-reference a[href*="scalar.com"] { display: none; }',
    } as const;

    const reference = createApiReference(element, configuration);

    // Switch along with the system while the page is open.
    prefersDark.addEventListener('change', () => reference.updateConfiguration({ ...configuration, forceDarkModeState: theme() }));
}
