<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hotel Booking</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f4f6f8;
            --panel: #ffffff;
            --border: #d9dee7;
            --text: #172033;
            --muted: #6b7280;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .panel {
            width: min(640px, calc(100% - 32px));
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--panel);
            padding: 24px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 1.6rem;
        }

        p {
            margin: 0;
            color: var(--muted);
            line-height: 1.6;
        }

        .note {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <main class="panel">
        <h1>Hotel Booking</h1>
        <p>This installation is configured for internal hotel staff use only.</p>
        <p class="note">Use the `finichi` frontend in the workspace for login, rooms, bookings, check-in, payments, and users.</p>
    </main>
</body>
</html>
