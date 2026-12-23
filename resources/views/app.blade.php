<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        <meta name="description" content="Ask a PDF questions in plain language. Every answer shows the page it comes from.">
        <meta name="theme-color" content="#f6f4ee">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    </head>
    <body>
        <div id="root"></div>
        <noscript>{{ config('app.name') }} needs JavaScript to run.</noscript>
    </body>
</html>
