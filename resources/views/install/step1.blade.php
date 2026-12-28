<!DOCTYPE html>
<html>
<head>
    <title>Installation - Step 1</title>
</head>
<body>
    <h1>System Requirements</h1>

    <h2>PHP Requirements</h2>
    <ul>
        @foreach ($requirements as $requirement => $satisfied)
            <li>{{ $requirement }}: {{ $satisfied ? 'Yes' : 'No' }}</li>
        @endforeach
    </ul>

    <h2>Permissions</h2>
    <ul>
        <li>`storage` directory writable: {{ $storagePermission ? 'Yes' : 'No' }}</li>
        <li>`bootstrap/cache` directory writable: {{ $bootstrapCachePermission ? 'Yes' : 'No' }}</li>
    </ul>

    @if (in_array(false, $requirements) || !$storagePermission || !$bootstrapCachePermission)
        <p>Please fix the issues above and refresh the page.</p>
    @else
        <form action="/install/step2" method="POST">
            @csrf
            <button type="submit">Next</button>
        </form>
    @endif
</body>
</html>
