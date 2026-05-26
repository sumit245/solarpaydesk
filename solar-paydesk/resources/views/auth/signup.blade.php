<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create your Solar PayDesk account</title>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f8fafc;
            color: #0f172a;
        }

        .container {
            max-width: 460px;
            width: 100%;
            padding: 2rem;
            border-radius: 18px;
            background: #ffffff;
            box-shadow: 0 24px 80px rgba(15, 23, 42, 0.08);
        }

        h1 {
            margin-top: 0;
        }

        .field {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            font-size: 1rem;
            background: #f8fafc;
            color: #0f172a;
        }

        .error {
            margin-top: 0.5rem;
            color: #b91c1c;
            font-size: 0.95rem;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 0.95rem 1.2rem;
            border-radius: 999px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-weight: 700;
            border: none;
            cursor: pointer;
        }

        .footer {
            margin-top: 1.5rem;
            font-size: 0.95rem;
            color: #475569;
        }

        .footer a {
            color: #2563eb;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Create your Solar PayDesk account</h1>
        <p>Register now to start managing your solar payments with confidence.</p>

        <form method="POST" action="{{ route('signup.store') }}">
            @csrf

            <div class="field">
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
                @error('name')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required>
                @error('email')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password">
                @error('password')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    autocomplete="new-password">
            </div>

            <button type="submit" class="button">Sign up</button>
        </form>

        <div class="footer">
            Already have an account? <a href="{{ url('/') }}">Back to home</a>
        </div>
    </div>
</body>

</html>