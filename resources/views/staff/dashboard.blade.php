<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard</title>
</head>
<body>

    <h1>Staff Dashboard</h1>
    <p>Welcome, {{ auth()->user()->name }}!</p>

    <p>You are logged in as: <strong>{{ auth()->user()->role }}</strong></p>

    <form method="POST" action="/logout">
        @csrf
        <button type="submit">Logout</button>
    </form>

</body>
</html>