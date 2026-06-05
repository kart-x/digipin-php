<?php
/**
 * DIGIPIN PHP Reference Implementation - Entry point
 * Fork modification notice: unofficial fork maintained independently.
 * Based on DIGIPIN reference work published by Department of Posts.
 * 
 * This file serves as:
 *  1. Standalone web controller for DIGIPIN APIs (encode/decode)
 *  2. Self-hosted API Documentation Explorer (Swagger UI)
 *  3. Interactive, premium Web Client Dashboard
 *  4. Router for static pages like Privacy Policy and Disclaimer
 */

// Load Composer Autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../../autoload.php')) {
    require_once __DIR__ . '/../../autoload.php';
}

// Enable CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Parse request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$basePath = parse_url($requestUri, PHP_URL_PATH);

// Clean path for subdirectory deployments
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
if (strpos($basePath, $scriptName) === 0) {
    $basePath = substr($basePath, strlen($scriptName));
} else {
    $dirName = dirname($scriptName);
    if ($dirName !== '/' && $dirName !== '\\' && strpos($basePath, $dirName) === 0) {
        $basePath = substr($basePath, strlen($dirName));
    }
}
$basePath = '/' . ltrim($basePath, '/');

// Check action from query parameter/body if routing fails
$action = $_GET['action'] ?? $_POST['action'] ?? null;

// Helper to serve local images from docs/images
if (preg_match('#^/docs/images/(.+)$#', $basePath, $matches)) {
    $imagePath = __DIR__ . '/docs/images/' . $matches[1];
    if (file_exists($imagePath)) {
        $mime = mime_content_type($imagePath);
        if (str_ends_with($imagePath, '.webp')) {
            $mime = 'image/webp';
        }
        header('Content-Type: ' . $mime);
        readfile($imagePath);
        exit;
    }
}

// ROUTE: API Encode
if ($basePath === '/api/digipin/encode' || $basePath === '/encode' || $action === 'encode') {
    header('Content-Type: application/json');
    $latitude = null;
    $longitude = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $latitude = $input['latitude'] ?? null;
        $longitude = $input['longitude'] ?? null;
    } else {
        $latitude = $_GET['latitude'] ?? null;
        $longitude = $_GET['longitude'] ?? null;
    }

    if ($latitude === null || $longitude === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Latitude and longitude are required.']);
        exit;
    }

    try {
        $digiPin = \IndiaPost\DigiPin\DigiPin::encode((float)$latitude, (float)$longitude);
        echo json_encode(['digipin' => $digiPin]);
    } catch (\Exception $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ROUTE: API Decode
if ($basePath === '/api/digipin/decode' || $basePath === '/decode' || $action === 'decode') {
    header('Content-Type: application/json');
    $digiPin = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $digiPin = $input['digipin'] ?? null;
    } else {
        $digiPin = $_GET['digipin'] ?? null;
    }

    if ($digiPin === null) {
        http_response_code(400);
        echo json_encode(['error' => 'DIGIPIN is required.']);
        exit;
    }

    try {
        $coords = \IndiaPost\DigiPin\DigiPin::decode((string)$digiPin);
        echo json_encode($coords);
    } catch (\Exception $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ROUTE: Swagger YAML Specification
if ($basePath === '/swagger.yaml') {
    header('Content-Type: text/yaml');
    if (file_exists(__DIR__ . '/docs/swagger.yaml')) {
        $yaml = file_get_contents(__DIR__ . '/docs/swagger.yaml');
        // Dynamically compute the server URL based on the current host and script path
        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        $scriptPath = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptPath = ($scriptPath === '/' || $scriptPath === '\\') ? '' : $scriptPath;
        $serverUrl = $scheme . '://' . $host . $scriptPath . '/api';
        
        $yaml = preg_replace('/url:\s*http:\/\/localhost:5000\/api/', 'url: ' . $serverUrl, $yaml);
        echo $yaml;
    } else {
        http_response_code(404);
        echo "swagger.yaml not found";
    }
    exit;
}

// ROUTE: Swagger Documentation UI
if ($basePath === '/api-docs' || $basePath === '/docs' || isset($_GET['docs'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>DIGIPIN API Documentation (Unofficial Fork)</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui.css" />
        <style>
            html { box-sizing: border-box; overflow: -y-scroll; }
            *, *:before, *:after { box-sizing: inherit; }
            body { margin:0; background: #fafafa; }
            .topbar { background-color: #1f2937; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; }
            .topbar img { height: 40px; }
            .topbar a { color: white; text-decoration: none; font-family: sans-serif; font-weight: bold; }
            .fork-banner { background: #fff7ed; border-bottom: 1px solid #fed7aa; color: #7c2d12; font-family: sans-serif; font-size: 13px; padding: 8px 20px; }
        </style>
    </head>
    <body>
        <div class="fork-banner">
            Unofficial fork notice: This API documentation is maintained independently and is not an official Department of Posts publication channel.
        </div>
        <div class="topbar">
            <a href="./">DIGIPIN PHP API (Fork)</a>
            <span style="color: #9ca3af; font-family: sans-serif; font-size: 14px;">Unofficial fork</span>
        </div>
        <div id="swagger-ui"></div>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui-bundle.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui-standalone-preset.js"></script>
        <script>
            window.onload = function() {
                const ui = SwaggerUIBundle({
                    url: "./swagger.yaml",
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    presets: [
                        SwaggerUIBundle.presets.apis,
                        SwaggerUIStandalonePreset
                    ],
                    plugins: [
                        SwaggerUIBundle.plugins.DownloadUrl
                    ],
                    layout: "BaseLayout"
                });
                window.ui = ui;
            };
        </script>
    </body>
    </html>
    <?php
    exit;
}

// ROUTE: Privacy Policy
if ($basePath === '/privacy-policy' || isset($_GET['privacy'])) {
    if (file_exists(__DIR__ . '/docs/privacy-policy.html')) {
        $html = file_get_contents(__DIR__ . '/docs/privacy-policy.html');
        // Rewrite root paths dynamically for subdirectories
        $scriptPath = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptPath = ($scriptPath === '/' || $scriptPath === '\\') ? '' : $scriptPath;
        $html = str_replace('/docs/images/', $scriptPath . '/docs/images/', $html);
        echo $html;
    } else {
        http_response_code(404);
        echo "Privacy policy page not found";
    }
    exit;
}

// ROUTE: Disclaimer
if ($basePath === '/disclaimer' || isset($_GET['disclaimer'])) {
    if (file_exists(__DIR__ . '/docs/disclaimer.html')) {
        $html = file_get_contents(__DIR__ . '/docs/disclaimer.html');
        // Rewrite root paths dynamically for subdirectories
        $scriptPath = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptPath = ($scriptPath === '/' || $scriptPath === '\\') ? '' : $scriptPath;
        $html = str_replace('/docs/images/', $scriptPath . '/docs/images/', $html);
        echo $html;
    } else {
        http_response_code(404);
        echo "Disclaimer page not found";
    }
    exit;
}

// ROUTE: Interactive Dashboard Frontend (fallback for Root / Index)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DIGIPIN - PHP reference implementation (unofficial fork)</title>
    <!-- Premium Outfit font -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #F58220; /* India Post Saffron */
            --primary-rgb: 245, 130, 32;
            --secondary: #138808; /* India Post Green */
            --secondary-rgb: 19, 136, 8;
            --dark: #090d16;
            --card-bg: rgba(17, 24, 39, 0.75);
            --border: rgba(255, 255, 255, 0.08);
            --text: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--dark);
            background-image: 
                radial-gradient(at 0% 0%, rgba(var(--primary-rgb), 0.12) 0px, transparent 55%),
                radial-gradient(at 100% 100%, rgba(var(--secondary-rgb), 0.12) 0px, transparent 55%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Glassmorphism Header */
        header {
            background: rgba(9, 13, 22, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 1.25rem 2rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo-section img {
            height: 40px;
            width: auto;
        }

        .logo-text {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 2px;
            background: linear-gradient(135deg, var(--primary) 30%, #fff 50%, var(--secondary) 70%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
        }

        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.25s ease;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        /* Main content */
        main {
            flex: 1;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            padding: 4rem 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3rem;
        }

        .hero {
            text-align: center;
            max-width: 800px;
        }

        .hero h1 {
            font-size: 3.25rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1rem;
            background: linear-gradient(to right, #fff, #cbd5e1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            color: var(--text-muted);
            font-size: 1.2rem;
            line-height: 1.6;
        }

        /* Tab Switcher */
        .tab-container {
            width: 100%;
            max-width: 500px;
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid var(--border);
            padding: 0.35rem;
            border-radius: 9999px;
            display: flex;
        }

        .tab-btn {
            flex: 1;
            padding: 0.75rem 1.5rem;
            border-radius: 9999px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .tab-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 14px rgba(var(--primary-rgb), 0.3);
        }

        /* Card Container */
        .card {
            width: 100%;
            max-width: 500px;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border-radius: 24px 24px 0 0;
        }

        .panel {
            display: none;
        }

        .panel.active {
            display: block;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .input-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .input-group label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .input-field {
            width: 100%;
            background: rgba(9, 13, 22, 0.6);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1rem;
            font-size: 1rem;
            color: white;
            outline: none;
            transition: all 0.2s ease;
        }

        .input-field:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2);
        }

        .action-btn {
            width: 100%;
            padding: 1rem;
            border-radius: 12px;
            border: none;
            background: linear-gradient(135deg, var(--primary), #e06c11);
            color: white;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(var(--primary-rgb), 0.2);
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(var(--primary-rgb), 0.35);
        }

        .result-container {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(9, 13, 22, 0.4);
            border: 1px solid var(--border);
            border-radius: 16px;
            display: none;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .result-title {
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
        }

        .result-value {
            font-size: 2.2rem;
            font-weight: 800;
            letter-spacing: 2px;
            color: #fff;
            margin-bottom: 0.5rem;
        }

        .digipin-display {
            font-family: monospace;
            background: rgba(var(--primary-rgb), 0.1);
            border: 1px dashed rgba(var(--primary-rgb), 0.35);
            border-radius: 8px;
            padding: 0.25rem 0.75rem;
            display: inline-block;
        }

        .result-formatted {
            font-size: 0.95rem;
            color: var(--text-muted);
            margin-bottom: 1.25rem;
        }

        .copy-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 0.5rem 1rem;
            color: white;
            font-size: 0.85rem;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .copy-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .error-message {
            margin-top: 1.5rem;
            padding: 1rem;
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 12px;
            color: #f87171;
            display: none;
            font-size: 0.9rem;
            text-align: left;
        }

        /* Footer */
        footer {
            background: rgba(9, 13, 22, 0.95);
            border-top: 1px solid var(--border);
            padding: 2.5rem 2rem;
            text-align: center;
            margin-top: auto;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
        }

        .footer-logo img {
            height: 28px;
        }

        .footer-text {
            color: var(--text-muted);
            font-size: 0.85rem;
            max-width: 600px;
            line-height: 1.5;
        }

        .footer-links {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }

        .footer-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.2s ease;
        }

        .footer-links a:hover {
            color: white;
        }

        @media (max-width: 640px) {
            .hero h1 { font-size: 2.25rem; }
            .card { padding: 1.5rem; }
            .nav-links { display: none; }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo-section">
                <span class="logo-text">DIGIPIN</span>
            </div>
            <div class="nav-links">
                <a href="./api-docs">API Documentation</a>
                <a href="./privacy-policy">Privacy Policy</a>
                <a href="./disclaimer">Disclaimer</a>
            </div>
        </div>
    </header>

    <main>
        <div class="hero">
            <h1>DIGIPIN PHP Gateway (Unofficial Fork)</h1>
            <p>Convert coordinates to a 10-character Digital PIN (4m x 4m grid cell) and vice versa using this community-maintained PHP implementation.</p>
        </div>

        <div class="tab-container">
            <button class="tab-btn active" onclick="switchTab('encode')">Encode Coordinates</button>
            <button class="tab-btn" onclick="switchTab('decode')">Decode DIGIPIN</button>
        </div>

        <div class="card">
            <!-- Encode Panel -->
            <div id="encode-panel" class="panel active">
                <div class="input-group">
                    <label for="lat">Latitude (2.5 to 38.5)</label>
                    <input type="number" id="lat" class="input-field" step="any" min="2.5" max="38.5" placeholder="Latitude (e.g. 13.111796)" value="13.111796">
                </div>
                <div class="input-group">
                    <label for="lon">Longitude (63.5 to 99.5)</label>
                    <input type="number" id="lon" class="input-field" step="any" min="63.5" max="99.5" placeholder="Longitude (e.g. 80.202642)" value="80.202642">
                </div>
                <button class="action-btn" onclick="handleEncode()">Generate DIGIPIN</button>

                <div id="encode-result" class="result-container">
                    <div class="result-title">Generated DIGIPIN</div>
                    <div class="result-value">
                        <span id="output-digipin" class="digipin-display"></span>
                    </div>
                    <div id="formatted-digipin" class="result-formatted">Display Pattern: </div>
                    <button class="copy-btn" onclick="copyText('output-digipin')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        Copy DIGIPIN
                    </button>
                </div>
                <div id="encode-error" class="error-message"></div>
            </div>

            <!-- Decode Panel -->
            <div id="decode-panel" class="panel">
                <div class="input-group">
                    <label for="digipin-input">DIGIPIN (10-character Alphanumeric)</label>
                    <input type="text" id="digipin-input" class="input-field" maxlength="12" placeholder="e.g. 4T3 96F4 2L7" style="text-transform: uppercase;">
                </div>
                <button class="action-btn" onclick="handleDecode()">Decode coordinates</button>

                <div id="decode-result" class="result-container">
                    <div class="result-title">Decoded Coordinates (Grid Center-Point)</div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                        <div style="background: rgba(9, 13, 22, 0.6); padding: 1rem; border-radius: 12px; text-align: left; border: 1px solid var(--border);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600; margin-bottom: 0.25rem;">Latitude</div>
                            <div id="output-lat" style="font-size: 1.3rem; font-weight: 700; color: white; font-family: monospace;"></div>
                        </div>
                        <div style="background: rgba(9, 13, 22, 0.6); padding: 1rem; border-radius: 12px; text-align: left; border: 1px solid var(--border);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 600; margin-bottom: 0.25rem;">Longitude</div>
                            <div id="output-lon" style="font-size: 1.3rem; font-weight: 700; color: white; font-family: monospace;"></div>
                        </div>
                    </div>
                    <button class="copy-btn" onclick="copyCoords()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        Copy Coordinates
                    </button>
                </div>
                <div id="decode-error" class="error-message"></div>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-logo">
                <span>DIGIPIN PHP Implementation</span>
            </div>
            <div class="footer-text">
                Community-maintained fork based on the DIGIPIN reference implementation.
            </div>
            <div class="footer-links">
                <a href="./api-docs">API Docs</a>
                <a href="./privacy-policy">Privacy Policy</a>
                <a href="./disclaimer">Disclaimer</a>
            </div>
        </div>
    </footer>

    <script>
        // Set dynamic API endpoints relative to path of index.php
        const currentPath = window.location.pathname.endsWith('index.php') 
            ? window.location.pathname 
            : window.location.pathname.endsWith('/') 
                ? window.location.pathname + 'index.php' 
                : window.location.pathname + '/index.php';

        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.panel').forEach(panel => panel.classList.remove('active'));
            
            if (tab === 'encode') {
                document.querySelector('.tab-btn:first-child').classList.add('active');
                document.getElementById('encode-panel').classList.add('active');
            } else {
                document.querySelector('.tab-btn:last-child').classList.add('active');
                document.getElementById('decode-panel').classList.add('active');
            }
        }

        async function handleEncode() {
            const lat = document.getElementById('lat').value;
            const lon = document.getElementById('lon').value;
            const resultBox = document.getElementById('encode-result');
            const errorBox = document.getElementById('encode-error');

            resultBox.style.display = 'none';
            errorBox.style.display = 'none';

            try {
                const response = await fetch(`${currentPath}/encode?latitude=${lat}&longitude=${lon}`);
                const data = await response.json();

                if (!response.ok) throw new Error(data.error || 'Server error');

                document.getElementById('output-digipin').innerText = data.digipin;
                
                // Format DIGIPIN as 3-4-3 display pattern
                const formatted = data.digipin.substring(0, 3) + ' ' + data.digipin.substring(3, 7) + ' ' + data.digipin.substring(7);
                document.getElementById('formatted-digipin').innerHTML = `Display Pattern: <strong style="color: var(--primary);">${formatted}</strong>`;
                
                resultBox.style.display = 'block';
            } catch (err) {
                errorBox.innerText = err.message;
                errorBox.style.display = 'block';
            }
        }

        async function handleDecode() {
            let pinInput = document.getElementById('digipin-input').value.trim();
            // Remove spaces/hyphens
            const cleanPin = pinInput.replace(/[\s-]/g, '').toUpperCase();
            
            const resultBox = document.getElementById('decode-result');
            const errorBox = document.getElementById('decode-error');

            resultBox.style.display = 'none';
            errorBox.style.display = 'none';

            try {
                const response = await fetch(`${currentPath}/decode?digipin=${cleanPin}`);
                const data = await response.json();

                if (!response.ok) throw new Error(data.error || 'Server error');

                document.getElementById('output-lat').innerText = data.latitude;
                document.getElementById('output-lon').innerText = data.longitude;
                resultBox.style.display = 'block';
            } catch (err) {
                errorBox.innerText = err.message;
                errorBox.style.display = 'block';
            }
        }

        function copyText(id) {
            const text = document.getElementById(id).innerText;
            navigator.clipboard.writeText(text);
            alert('DIGIPIN copied: ' + text);
        }

        function copyCoords() {
            const lat = document.getElementById('output-lat').innerText;
            const lon = document.getElementById('output-lon').innerText;
            const text = lat + ', ' + lon;
            navigator.clipboard.writeText(text);
            alert('Coordinates copied: ' + text);
        }
    </script>
</body>
</html>
<?php
exit;
