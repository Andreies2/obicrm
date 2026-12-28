<!DOCTYPE html>
<html>
<head>
    <title>Installation - Step 2</title>
</head>
<body>
    <h1>Database Setup</h1>

    @if (session('error'))
        <p style="color: red;">{{ session('error') }}</p>
    @endif

    <form action="/install/step3" method="POST">
        @csrf
        <div>
            <label for="db_host">Database Host:</label>
            <input type="text" id="db_host" name="db_host" value="127.0.0.1" required>
        </div>
        <div>
            <label for="db_port">Database Port:</label>
            <input type="text" id="db_port" name="db_port" value="3306" required>
        </div>
        <div>
            <label for="db_database">Database Name:</label>
            <input type="text" id="db_database" name="db_database" required>
        </div>
        <div>
            <label for="db_username">Database Username:</label>
            <input type="text" id="db_username" name="db_username" required>
        </div>
        <div>
            <label for="db_password">Database Password:</label>
            <input type="password" id="db_password" name="db_password">
        </div>
        <button type="submit">Next</button>
    </form>
</body>
</html>
