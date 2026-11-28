<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <meta name="description" content="Reference for the Marquee device API.">
        <title>API reference · {{ config('app.name', 'Marquee') }}</title>
        @vite('resources/js/docs.ts')
        <style>
            /* The bar above Scalar. Plain CSS: the app's stylesheet isn't loaded here. */
            /* The app's palette (resources/css/tokens.css): light, or dark with the system. */
            :root {
                color-scheme: light dark;
                --docs-bar-background: oklch(100% 0 0);
                --docs-bar-text: oklch(13.89% 0.0398 273.74);
                --docs-bar-border: oklch(91.5% 0.01 275);
            }

            @media (prefers-color-scheme: dark) {
                :root {
                    --docs-bar-background: oklch(13.89% 0.0398 273.74);
                    --docs-bar-text: oklch(96.5% 0.005 275);
                    --docs-bar-border: oklch(29% 0.03 275);
                }
            }

            body {
                margin: 0;
            }

            .docs-bar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.5rem 1rem;
                padding: 0.625rem clamp(1rem, 0.5rem + 2vw, 2rem);
                border-block-end: 1px solid var(--docs-bar-border);
                background-color: var(--docs-bar-background);
                color: var(--docs-bar-text);
                font: 500 0.875rem/1.4 ui-sans-serif, system-ui, sans-serif;
            }

            .docs-bar__brand {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                font-weight: 600;
            }

            .docs-bar__logo {
                display: block;
                inline-size: 1.5rem;
                block-size: 1.5rem;
            }

            .docs-bar__links {
                display: flex;
                flex-wrap: wrap;
                gap: 0.25rem 1rem;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .docs-bar__link {
                color: inherit;
                text-underline-offset: 0.2em;
            }
        </style>
    </head>
    <body>
        <header class="docs-bar">
            <span class="docs-bar__brand"><img class="docs-bar__logo" src="/favicon.svg" alt="" width="24" height="24">Marquee API</span>
            <nav aria-label="Downloads">
                <ul class="docs-bar__links">
                    <li><a class="docs-bar__link" href="{{ route('docs.openapi') }}" download>OpenAPI spec (YAML)</a></li>
                    @if ($hasPostman)
                        <li><a class="docs-bar__link" href="{{ route('docs.postman') }}" download>Postman collection</a></li>
                    @endif
                </ul>
            </nav>
        </header>
        <main>
            <div id="api-reference" data-spec-url="{{ route('docs.openapi') }}"></div>
        </main>
    </body>
</html>
