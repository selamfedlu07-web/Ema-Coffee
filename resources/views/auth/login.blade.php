<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Superadmin Login - Ema Coffee</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f4f6f4;
            color: #259825;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .card {
            background: #ffffff;
            border: none;
            border-radius: 16px;
            padding: 3rem 3.5rem;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.10);
        }

        .logo-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .logo-wrap img {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }

        h1 {
            font-size: 2rem;
            margin-bottom: .3rem;
            color: #259825;
            text-align: center;
            font-weight: 700;
        }

        p.subtitle {
            color: #1B6E1B;
            margin-bottom: 2rem;
            font-size: 1rem;
            text-align: center;
        }

        label {
            display: block;
            font-size: 1rem;
            margin-bottom: .5rem;
            color: #259825;
            font-weight: 500;
        }

        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: .9rem 1.1rem;
            margin-bottom: 1.4rem;
            border-radius: 10px;
            border: none;
            background: #f4f6f4;
            color: #259825;
            font-size: 1.05rem;
            outline: none;
        }

        input[type="email"]:focus,
        input[type="password"]:focus,
        input[type="text"]:focus {
            background: #eaf4ea;
            box-shadow: 0 0 0 3px rgba(37, 152, 37, 0.15);
        }

        input::placeholder { color: #aaa; }

        .password-wrapper {
            position: relative;
            margin-bottom: 1.4rem;
        }

        .password-wrapper input {
            margin-bottom: 0;
            padding-right: 3rem;
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.25rem;
            color: #259825;
            line-height: 1;
            width: auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            background: transparent;
            color: #1B6E1B;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-size: .95rem;
            margin-bottom: 1.5rem;
            color: #259825;
        }

        button[type="submit"] {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: #259825;
            color: #ffffff;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background .2s;
            letter-spacing: .02em;
        }

        button[type="submit"]:hover { background: #1B6E1B; }

        .error {
            background: #fff5f5;
            border-left: 4px solid #e53e3e;
            border-radius: 8px;
            padding: .75rem 1rem;
            margin-bottom: 1.25rem;
            font-size: .9rem;
            color: #c53030;
        }
    </style>
</head>
<body>
    <div class="card">

        <div class="logo-wrap">
            <img src="{{ asset('images/logo.png') }}" alt="Ema Coffee Logo">
        </div>

        <h1>Sign in</h1>
        <!-- <p class="subtitle">Superadmin access only</p> -->

        @if ($errors->any())
            <div class="error">
                <ul style="list-style: none;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <label for="email">Email address</label>
            <input id="email" type="email" name="email"  value="{{ old('email') }}" required autofocus>

            <label for="password">Password</label>
            <div class="password-wrapper">
                <input id="password" type="password" name="password"  required>
                <button type="button" class="toggle-password" onclick="togglePassword()">
                    <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <div class="remember">
                <input id="remember" type="checkbox" name="remember">
                <label for="remember" style="margin: 0;">Remember me</label>
            </div>

            <button type="submit">Sign in</button>
        </form>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }

        // After form submits and page redirects to dashboard, also fetch an API token
        // so the frontend pages (Samples, Users, Roles) can make authenticated API calls.
        document.querySelector('form').addEventListener('submit', async function (e) {
            e.preventDefault();

            const email    = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const btn      = document.querySelector('button[type="submit"]');

            btn.disabled    = true;
            btn.textContent = 'Signing in...';

            try {
                // 1. Fetch API token and store it
                const apiRes = await fetch('/api/login', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body:    JSON.stringify({ email, password, device_name: 'web' }),
                });

                if (apiRes.ok) {
                    const data = await apiRes.json();
                    localStorage.setItem('token', data.token);
                }

                // 2. Submit the session login form normally
                this.submit();
            } catch (err) {
                // API fetch failed (network issue) — still attempt session login
                this.submit();
            }
        });
    </script>
</body>
</html>
