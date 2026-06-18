<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>AI Notes</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    min-height: 100vh;
                    display: grid;
                    place-items: center;
                    background: #f4efe8;
                    color: #1f1a17;
                    padding: 24px;
                }

                .fallback-card {
                    max-width: 640px;
                    background: white;
                    border-radius: 20px;
                    padding: 24px;
                    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08);
                }

                h1 {
                    margin-top: 0;
                }

                code {
                    background: #f5f5f5;
                    padding: 2px 6px;
                    border-radius: 6px;
                }
            </style>
        @endif
    </head>
    <body>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            <div id="app"></div>
        @else
            <main class="fallback-card">
                <h1>AI Notes is ready, but the frontend assets are not built yet.</h1>
                <p>Run <code>npm install</code> and <code>npm run dev</code> or <code>npm run build</code> to load the interactive UI.</p>
                <p>The API endpoints still work at <code>/api/notes</code>.</p>
            </main>
        @endif
    </body>
</html>
