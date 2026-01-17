<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name') }} - API Documentation</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <style>
        .token-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 16px 24px;
            border-radius: 8px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 14px;
            z-index: 10000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            animation: slideIn 0.3s ease;
            max-width: 400px;
        }
        .token-notification.error {
            background: #ef4444;
        }
        .token-notification strong {
            display: block;
            margin-bottom: 4px;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    </style>
</head>
<body>
    <script>
        // Token storage
        const TOKEN_KEY = 'api_bearer_token';

        function getStoredToken() {
            return localStorage.getItem(TOKEN_KEY);
        }

        function setStoredToken(token) {
            localStorage.setItem(TOKEN_KEY, token);
        }

        function showNotification(message, isError = false) {
            const existing = document.querySelector('.token-notification');
            if (existing) existing.remove();

            const notification = document.createElement('div');
            notification.className = 'token-notification' + (isError ? ' error' : '');
            notification.innerHTML = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }

        // Intercept ALL fetch requests to add Bearer token
        const originalFetch = window.fetch;
        window.fetch = async function(url, options = {}) {
            const urlString = typeof url === 'string' ? url : url.url;

            // Only add auth header for API requests (not for OpenAPI spec)
            if (urlString.includes('/api/') && !urlString.includes('openapi.json')) {
                const token = getStoredToken();

                if (token) {
                    options = options || {};
                    options.headers = options.headers || {};

                    // Convert Headers object to plain object if needed
                    if (options.headers instanceof Headers) {
                        const headerObj = {};
                        options.headers.forEach((value, key) => {
                            headerObj[key] = value;
                        });
                        options.headers = headerObj;
                    }

                    // Only add if not already set
                    if (!options.headers['Authorization'] && !options.headers['authorization']) {
                        options.headers['Authorization'] = `Bearer ${token}`;
                    }
                }
            }

            // Make the request
            const response = await originalFetch.call(this, url, options);

            // Capture token from login response
            if (urlString.includes('/api/auth/login')) {
                try {
                    const clonedResponse = response.clone();
                    const data = await clonedResponse.json();

                    if (data.token) {
                        setStoredToken(data.token);
                        showNotification(`
                            <strong>✓ Token Saved!</strong>
                            <span>Bearer token captured and will be automatically used for all API requests.</span>
                        `);
                    }
                } catch (e) {
                    // Ignore JSON parse errors
                }
            }

            return response;
        };

        // Configuration
        const storedToken = getStoredToken();
        const config = {
            theme: "kepler",
            darkMode: true,
            layout: "modern",
            hiddenClients: ["c", "objc", "ocaml"],
            defaultHttpClient: {
                targetKey: "shell",
                clientKey: "curl"
            },
            authentication: {
                preferredSecurityScheme: "bearerAuth",
                http: {
                    bearer: {
                        token: storedToken || ""
                    }
                }
            },
            metadata: {
                title: "Translation Management Service API"
            }
        };

        // Show notification if token exists
        if (storedToken) {
            window.addEventListener('load', () => {
                setTimeout(() => {
                    showNotification(`
                        <strong>✓ Token Active</strong>
                        <span>Your Bearer token is loaded and will be automatically added to all API requests.</span>
                    `);
                }, 1000);
            });
        }
    </script>

    <script
        id="api-reference"
        data-url="{{ url('/docs/openapi.json') }}"
    ></script>

    <script>
        document.getElementById('api-reference').dataset.configuration = JSON.stringify(config);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
</body>
</html>
