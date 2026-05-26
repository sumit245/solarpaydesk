<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Solar PayDesk</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #eef2ff;
            color: #0f172a;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .panel {
            width: min(560px, 100%);
            padding: 2rem;
            border-radius: 20px;
            background: white;
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.08);
            text-align: center;
        }

        h1 {
            margin: 0 0 1rem;
            font-size: clamp(2rem, 2.5vw, 2.8rem);
        }

        p {
            margin: 0 0 1.5rem;
            color: #475569;
            line-height: 1.7;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.95rem 1.3rem;
            border-radius: 999px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <div class="panel">
        <h1>Account created.</h1>
        <p>Your Solar PayDesk account has been registered successfully and you are now logged in. You can continue from
            the home page.</p>
        <a href="{{ url('/') }}" class="button">Go to home</a>
    </div>
</body>

</html>