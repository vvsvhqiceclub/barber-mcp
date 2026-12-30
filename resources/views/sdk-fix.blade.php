<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>SDK fix · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="/shop.css?v={{ filemtime(public_path('shop.css')) }}">
</head>
<body>
@include('nav')
<article>
    <h1>A refused tool call sends the whole error page to the model</h1>
    <p>I found this in AI Connect 0.1.30 while testing the booking chat. When the MCP server refuses a tool call with a 4xx, the SDK passes the full response body to the model. The visitor's account pays for it, and it stays in the conversation.</p>

    <div class="compare">
        <section>
            <h2>Before</h2>
            <strong>18,430 characters</strong>
            <pre>Tool error: Error POSTing to endpoint: {
    "message": "Too Many Attempts.",
    "exception": "Illuminate\\Http\\Excep…",
    "file": "…/Middleware/ThrottleRequests.php",
    "line": 254,
    "trace": [
        {
            "file": "…/Middleware/ThrottleRequests.php",
            "line": 156,
            "function": "buildException",
        … the rest of the stack trace</pre>
        </section>
        <section>
            <h2>After</h2>
            <strong>349 characters</strong>
            <pre>Tool error: the site's server answered HTTP 429: {
    "message": "Too Many Attempts.",
    "exception": "Illuminate\\Http\\Excep…",
    "file": "…/Middleware/ThrottleRequests.php",
    "line": 254,
    … cut after 300 characters of the body</pre>
        </section>
    </div>

    <p>Measured in a browser against this shop's server in debug mode, over its limit of 60 requests a minute, with a scripted model. File paths are shortened here. With debug mode off, Laravel answers in one line, so on a live site the long case would be an HTML page from a firewall or proxy.</p>

    <h2>The fix I propose</h2>
    <ul class="plain">
        <li>The model reads the status and up to 300 characters, the length the SDK already keeps when a provider refuses with a body that is not JSON.</li>
        <li>An HTML error page is left out: only its status is sent.</li>
        <li>A JSON-RPC error stays whole, since it is the server's own answer.</li>
    </ul>
    <p>Four new tests, three of which fail without the fix. With them, all 2,872 tests pass, and so do lint, type check and build.</p>
    <p><a href="https://github.com/tensorpass/aiconnect/issues/2289" target="_blank" rel="noopener">The report on GitHub</a></p>
</article>
<footer>My real product is <a href="https://bookonslot.com" target="_blank" rel="noopener">Slot</a>, online booking for salons in Latvia.</footer>
</body>
</html>
