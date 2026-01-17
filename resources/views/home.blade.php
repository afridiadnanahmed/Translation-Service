<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - Translation Management Service</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌐</text></svg>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: #e4e4e7;
            line-height: 1.6;
        }

        .header {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #10b981;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
        }

        .nav-links a {
            color: #e4e4e7;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: all 0.2s;
            font-weight: 500;
        }

        .nav-links a:hover {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
        }

        .nav-links a.primary {
            background: #10b981;
            color: #1a1a2e;
        }

        .nav-links a.primary:hover {
            background: #059669;
            color: white;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }

        .content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 3rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
        }

        .content h1 {
            font-size: 2.5rem;
            color: #10b981;
            margin-bottom: 0.5rem;
            border-bottom: none;
            padding-bottom: 0;
        }

        .content h1 + p {
            font-size: 1.1rem;
            color: #a1a1aa;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .content h2 {
            font-size: 1.5rem;
            color: #60a5fa;
            margin-top: 2.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .content h3 {
            font-size: 1.2rem;
            color: #c084fc;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
        }

        .content p {
            margin-bottom: 1rem;
            color: #d4d4d8;
        }

        .content ul, .content ol {
            margin-bottom: 1rem;
            padding-left: 1.5rem;
        }

        .content li {
            margin-bottom: 0.5rem;
            color: #d4d4d8;
        }

        .content strong {
            color: #f4f4f5;
        }

        .content code {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
            font-size: 0.9em;
        }

        .content pre {
            background: #0d1117;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 1rem;
            overflow-x: auto;
            margin-bottom: 1rem;
        }

        .content pre code {
            background: none;
            padding: 0;
            color: #e4e4e7;
            font-size: 0.85rem;
        }

        .content table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .content table th {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            padding: 0.75rem 1rem;
            text-align: left;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .content table td {
            padding: 0.75rem 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #d4d4d8;
        }

        .content table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }

        .content table code {
            font-size: 0.85em;
        }

        .content a {
            color: #60a5fa;
            text-decoration: none;
        }

        .content a:hover {
            text-decoration: underline;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .quick-link {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            text-decoration: none;
            transition: all 0.2s;
            text-align: center;
        }

        .quick-link:hover {
            background: rgba(16, 185, 129, 0.2);
            border-color: #10b981;
            transform: translateY(-2px);
        }

        .quick-link-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .quick-link-title {
            color: #10b981;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .quick-link-desc {
            color: #a1a1aa;
            font-size: 0.85rem;
        }

        .footer {
            text-align: center;
            padding: 2rem;
            color: #71717a;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .content {
                padding: 1.5rem;
            }

            .content h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <a href="/" class="logo">
                🌐 Translation Service
            </a>
            <nav class="nav-links">
                <a href="/docs" class="primary">API Docs</a>
                <a href="/api/documentation">Swagger</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="quick-links">
            <a href="/docs" class="quick-link">
                <div class="quick-link-icon">📚</div>
                <div class="quick-link-title">API Documentation</div>
                <div class="quick-link-desc">Modern UI with auto-auth</div>
            </a>
            <a href="/api/documentation" class="quick-link">
                <div class="quick-link-icon">📋</div>
                <div class="quick-link-title">Swagger UI</div>
                <div class="quick-link-desc">Classic OpenAPI interface</div>
            </a>
                        <a href="/docs/openapi.json" class="quick-link">
                <div class="quick-link-icon">📄</div>
                <div class="quick-link-title">OpenAPI Spec</div>
                <div class="quick-link-desc">JSON specification</div>
            </a>
        </div>

        <div class="content">
            {!! $content !!}
        </div>
    </main>

    <footer class="footer">
        Built with Laravel {{ app()->version() }} |
        <a href="https://opensource.org/licenses/MIT" style="color: #10b981;">MIT License</a>
    </footer>
</body>
</html>
