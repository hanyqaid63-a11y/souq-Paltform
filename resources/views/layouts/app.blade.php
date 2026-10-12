<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', config('app.name', 'سوق'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen font-sans antialiased">
        <main class="@yield('main_class', 'flex min-h-screen items-center justify-center px-4 py-10 sm:px-6')">
            @yield('content')
        </main>
        @if (auth()->check() && ! request()->routeIs('login', 'register') && ! request()->is('supervisor*'))
            <script>
                (() => {
                    const endpoint = @json(route('presence.ping'));
                    const heartbeatSeconds = {{ (int) config('souq.presence_heartbeat_seconds') }};
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                    let timer = null;
                    let stopped = false;
                    let pending = false;

                    const ping = async () => {
                        if (stopped || pending || !csrfToken) return;
                        pending = true;

                        try {
                            const response = await fetch(endpoint, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                credentials: 'same-origin',
                                keepalive: true,
                            });

                            if ([401, 419].includes(response.status) || response.redirected) {
                                stopped = true;
                                clearInterval(timer);
                            }
                        } catch {
                            // Presence is best-effort and should not affect page use.
                        } finally {
                            pending = false;
                        }
                    };

                    const setVisibility = () => {
                        clearInterval(timer);

                        if (stopped || document.visibilityState !== 'visible') return;

                        ping();
                        timer = setInterval(ping, heartbeatSeconds * 1000);
                    };

                    document.addEventListener('visibilitychange', setVisibility);
                    setVisibility();
                })();
            </script>
        @endif
    </body>
</html>
