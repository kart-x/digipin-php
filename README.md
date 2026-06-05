# DIGIPIN PHP (Unofficial Fork)

> Fork modification notice: This repository is an independently maintained, unofficial fork of the DIGIPIN reference implementation and is not an official Department of Posts, Government of India repository.

> Trademark and branding notice: India Post / Government names, marks, and logos are owned by their respective holders. Their mention here is for attribution and source identification only.

**DIGIPIN (Digital PIN)** is a geospatial addressing grid system that assigns a unique 10-digit alphanumeric code representing a ~4m x 4m area based on geographic coordinates.

This package is a composer-installable PHP library and standalone microservice providing API endpoints for encoding and decoding DIGIPINs.

[![License](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](https://opensource.org/licenses/Apache-2.0)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.0-777bb4.svg)](https://www.php.net/)
[![Composer](https://img.shields.io/badge/Composer-v2.x-orange.svg)](https://getcomposer.org/)

---

## 🏛️ About DIGIPIN

The original DIGIPIN initiative was developed by the Department of Posts in collaboration with IIT Hyderabad and NRSC (ISRO), and is an open-source national-level addressing grid forming the Digital Public Infrastructure (DPI) for geocoded addressing in India.

---

## ⚙️ Features

- **PHP Library**: Straightforward, class-based API to integrate with existing Laravel, Symfony, or custom PHP applications.
- **Standalone API Server**: A single `index.php` that implements the official HTTP routes.
- **Interactive UI**: A modern, sleek browser interface at the server root for testing.
- **Self-Hosted OpenAPI Docs**: Interactive Swagger UI served directly at `/api-docs`.
- **Zero Heavy Dependencies**: Lightweight, clean, and highly performant.

---

## 📦 Installation

### 1. Integrating with a PHP Application

You can install this package in any PHP project via Composer.

#### Option A: VCS Repository Integration (Git)
Add the Git repository configuration to your project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/kart-x/digipin-php.git"
        }
    ],
    "require": {
        "kart-x/digipin-php": "dev-main"
    }
}
```

#### Option B: Local Path Integration (For Development/Monorepo)
For local development, you can reference the path directly:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "/path/to/digipin-php"
        }
    ],
    "require": {
        "kart-x/digipin-php": "*"
    }
}
```

Then run:
```bash
composer update
```

### 2. Standalone Server Setup (for local development)

1. Clone or copy the package folder:
   ```bash
   cd digipin-php
   ```
2. Install testing dependencies:
   ```bash
   composer install
   ```
3. Start the built-in PHP development server:
   ```bash
   php -S localhost:5000 index.php
   ```
4. Access the interactive web interface at `http://localhost:5000` or the Swagger docs at `http://localhost:5000/api-docs`.

---

## 🚀 Library Usage

Once installed, include the Composer autoloader and call `IndiaPost\DigiPin\DigiPin` methods.

### Encode Coordinates to DIGIPIN
Convert a latitude and longitude coordinate set into a continuous 10-character DIGIPIN string:

```php
use IndiaPost\DigiPin\DigiPin;

try {
    $latitude = 13.11179621;
    $longitude = 80.20264269;
    
    $digiPin = DigiPin::encode($latitude, $longitude);
    echo "DIGIPIN: " . $digiPin; // Output: 4T396F42L7
} catch (\InvalidArgumentException $e) {
    echo "Validation Error: " . $e->getMessage();
}
```

### Decode DIGIPIN to Coordinates
Translate a 10-character DIGIPIN back into its center point latitude and longitude coordinates:

```php
use IndiaPost\DigiPin\DigiPin;

try {
    $digiPin = "4P3JK852C9";
    $coords = DigiPin::decode($digiPin);
    
    echo "Latitude: " . $coords['latitude'] . "\n";   // Output: 12.971601
    echo "Longitude: " . $coords['longitude'] . "\n"; // Output: 77.594584
} catch (\InvalidArgumentException $e) {
    echo "Invalid DIGIPIN: " . $e->getMessage();
}
```

---

## 📡 API Usage

When running `index.php` as a standalone server, the following routes are exposed:

### 1. Encode API
* **Endpoint**: `GET /api/digipin/encode` or `POST /api/digipin/encode`
* **Query Parameters (GET)**: `latitude`, `longitude`
* **JSON Body (POST)**: `{"latitude": 13.11179621, "longitude": 80.20264269}`
* **Response**:
  ```json
  {
    "digipin": "4T396F42L7"
  }
  ```

### 2. Decode API
* **Endpoint**: `GET /api/digipin/decode` or `POST /api/digipin/decode`
* **Query Parameters (GET)**: `digipin`
* **JSON Body (POST)**: `{"digipin": "4T396F42L7"}`
* **Response**:
  ```json
  {
    "latitude": "13.067526",
    "longitude": "80.270956"
  }
  ```

### 3. Interactive Documentation
Access the Swagger UI at `http://localhost:5000/api-docs` to interactively execute API requests.

---

## 🧪 Running Tests

Unit tests are written using PHPUnit. Run them using the following vendor binary:

```bash
vendor/bin/phpunit tests/DigiPinTest.php
```

---

## ⚖️ Legal & Licensing

This project is licensed under the Apache License, Version 2.0. See the [LICENSE](LICENSE) file for details.
- [Privacy Policy](docs/privacy-policy.md)
- [Disclaimer](docs/disclaimer.md)
- [Fork Notice](FORK_NOTICE.md)
