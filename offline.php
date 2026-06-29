<!DOCTYPE html>
<html lang="en">
<head>
	<title>You are offline - Integreated Manila Bay Rehabilitation Information System (IMBRIS)</title>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />

	<style>
        body {
            font-family: helvetica, arial, sans-serif;
            margin: 2em;
        }

        h1 {
            font-style: italic;
            color: #373fff;
        }

        p {
            margin-block: 1rem;
        }

        button {
            display: block;
        }
	</style>
</head>
<body>
<h1>You are offline</h1>

<p>
	The page will automatically reload once the connection is re-established.
	Click the button below to try reloading manually.
</p>

<button type="button">⤾ Reload</button>

<p><small>Integreated Manila Bay Rehabilitation Information System (IMBRIS)</small></p>

<div style="margin: 30px;align-content: center">2026 &copy; With ♥️ <a href="https://joomla-ua.org">Joomla! Україна</a></div>

<script>
    document.querySelector('button').addEventListener('click', () => {
        window.location.reload();
    });

    async function checkNetworkAndReload() {
        try {
            const response = await fetch('.');
            if (response.status >= 200 && response.status < 500) {
                window.location.reload();
                return;
            }
        } catch {
            // Unable to connect to the server, ignore.
        }
        window.setTimeout(checkNetworkAndReload, 2500);
    }

    checkNetworkAndReload();
</script>
</body>
</html>