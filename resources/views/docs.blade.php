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
            .docs-bar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.5rem 1rem;
                padding: 0.625rem clamp(1rem, 0.5rem + 2vw, 2rem);
                border-block-end: 1px solid oklch(91% 0.006 95);
                font: 500 0.875rem/1.4 ui-sans-serif, system-ui, sans-serif;
            }

            .docs-bar__brand {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                font-weight: 600;
            }

            .docs-bar__mark {
                inline-size: 0.75rem;
                block-size: 0.75rem;
                border-radius: 0.25rem;
                background-color: oklch(78% 0.16 75);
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
            <span class="docs-bar__brand"><span class="docs-bar__mark" aria-hidden="true"></span>Marquee API</span>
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
