<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Login</title>
    @vite(['resources/css/login.css'])
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="{{ Vite::asset('resources/assets/logo.png') }}" alt="BatStateU Logo">
        </div>
        <div class="header-text">
            <h1>Batangas State University</h1>
            <p>Logging Automation for Gate-entry Acquisition System | Admin Panel</p>
        </div>
    </div>

    <!-- Main -->
    <div class="main">
        <div class="card">
            <h2>Admin Login</h2>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="is_admin_login" value="1">


                <div class="input-group">
                    <input type="text" name="email" placeholder="SR-Code (e.g. 23-64458)" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="input-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <p class="hint">* Password is case sensitive</p>

                @if ($errors->any())
                    <p style="color:#8B0000; text-align:center; font-size:13px; margin-bottom:10px;">
                        {{ $errors->first() }}
                    </p>
                @endif

                <button type="submit" class="btn-signin">Sign In</button>

            </form>
        </div>
    </div>

</body>
</html>