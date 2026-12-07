<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Ema Coffee</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #ffffff;
            color: #259825;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            background: #ffffff;
            border-bottom: 2px solid #259825;
        }

        header .brand { color: #259825; font-weight: 700; font-size: 1.1rem; }

        header form { display: inline; }

        header button {
            padding: .5rem 1rem;
            border: 1px solid #259825;
            border-radius: 8px;
            background: #ffffff;
            color: #259825;
            cursor: pointer;
            transition: background .2s, color .2s;
        }

        header button:hover { background: #259825; color: #ffffff; }

        main { max-width: 800px; margin: 2.5rem auto; padding: 0 1.5rem; }

        .card {
            background: #ffffff;
            border: 1px solid #259825;
            border-radius: 12px;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(37, 152, 37, 0.08);
        }

        h1 { color: #259825; margin-bottom: .5rem; font-size: 1.4rem; }

        .card h2 { font-size: 1rem; margin-bottom: .75rem; color: #259825; font-weight: 600; }

        p.email { color: #1B6E1B; font-size: .9rem; }

        .badge {
            display: inline-block;
            background: #ffffff;
            color: #259825;
            border: 1px solid #259825;
            border-radius: 999px;
            padding: .25rem .75rem;
            font-size: .8rem;
            margin: .15rem;
        }

        .badge.role {
            background: #259825;
            color: #ffffff;
            border-color: #259825;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <header>
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <img src="{{ asset('images/logo.png') }}" alt="Ema Coffee Logo" style="width: 40px; height: 40px; object-fit: contain;">
            <span class="brand">Ema Coffee Admin</span>
        </div>
        <div style="display:flex; align-items:center; gap:1.5rem;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Log out</button>
            </form>
        </div>
    </header>

    <main>
        <div class="card">
            <h1>Welcome, {{ $user->name }}</h1>
            <p class="email">{{ $user->email }}</p>
        </div>

        <div class="card">
            <h2>Roles</h2>
            @forelse ($roles as $role)
                <span class="badge role">{{ $role }}</span>
            @empty
                <p>No roles assigned.</p>
            @endforelse
        </div>

        <div class="card">
            <h2>Permissions</h2>
            @foreach ($permissions as $permission)
                <span class="badge">{{ $permission }}</span>
            @endforeach
        </div>
    </main>
</body>
</html>
