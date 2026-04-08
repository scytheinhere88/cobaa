<?php
require_once __DIR__ . '/config.php';
http_response_code(503);
header('Retry-After: 3600');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Maintenance | Dorve.id</title>
    <link rel="icon" type="image/svg+xml" href="/public/images/favicon.svg">
    <link rel="icon" type="image/x-icon" href="/public/images/fav.ico">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --white: #FFFFFF;
            --blush: #FFF5F7;
            --rose-gold: #C9A992;
            --charcoal: #2C2C2C;
            --grey: #6B6B6B;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--blush) 0%, #FFE8ED 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(201, 169, 146, 0.15) 0%, transparent 70%);
            animation: float 20s ease-in-out infinite;
        }

        body::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(201, 169, 146, 0.1) 0%, transparent 70%);
            animation: float 25s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(20px, -20px) rotate(5deg); }
            50% { transform: translate(-10px, 10px) rotate(-5deg); }
            75% { transform: translate(15px, 15px) rotate(3deg); }
        }

        .maintenance-container {
            background: var(--white);
            border-radius: 24px;
            box-shadow:
                0 25px 50px -12px rgba(0, 0, 0, 0.1),
                0 0 0 1px rgba(0, 0, 0, 0.05);
            padding: 60px 40px;
            max-width: 700px;
            width: 100%;
            text-align: center;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            max-width: 180px;
            height: auto;
            margin-bottom: 40px;
            opacity: 0.9;
        }

        .maintenance-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            position: relative;
        }

        .gear {
            width: 100%;
            height: 100%;
            fill: var(--rose-gold);
            filter: drop-shadow(0 4px 20px rgba(201, 169, 146, 0.3));
            animation: rotate 4s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .maintenance-title {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 600;
            background: linear-gradient(135deg, var(--charcoal) 0%, var(--rose-gold) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            letter-spacing: -0.5px;
        }

        .maintenance-subtitle {
            color: var(--grey);
            font-size: 18px;
            line-height: 1.7;
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .info-box {
            background: linear-gradient(135deg, var(--blush) 0%, #FFE8ED 100%);
            border-radius: 16px;
            padding: 30px;
            margin: 30px 0;
            border: 2px solid rgba(201, 169, 146, 0.2);
        }

        .info-title {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 600;
            color: var(--charcoal);
            margin-bottom: 12px;
        }

        .info-text {
            color: var(--grey);
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 0;
        }

        .contact-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .contact-title {
            font-weight: 600;
            color: var(--charcoal);
            margin-bottom: 16px;
            font-size: 16px;
        }

        .contact-links {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .contact-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: var(--white);
            color: var(--charcoal);
            border: 2px solid rgba(44, 44, 44, 0.15);
        }

        .contact-btn:hover {
            border-color: var(--rose-gold);
            color: var(--rose-gold);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(201, 169, 146, 0.3);
        }

        .icon {
            width: 18px;
            height: 18px;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: rgba(201, 169, 146, 0.1);
            border-radius: 20px;
            font-size: 13px;
            color: var(--grey);
            margin-top: 20px;
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            background: var(--rose-gold);
            border-radius: 50%;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.5;
                transform: scale(1.2);
            }
        }

        @media (max-width: 640px) {
            .maintenance-container {
                padding: 40px 24px;
            }

            .maintenance-title {
                font-size: 28px;
            }

            .maintenance-subtitle {
                font-size: 16px;
            }

            .info-box {
                padding: 20px;
            }

            .contact-links {
                flex-direction: column;
            }

            .contact-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="maintenance-container">
        <img src="/public/images/logoblackline.png" alt="Dorve.id" class="logo">

        <div class="maintenance-icon">
            <svg class="gear" viewBox="0 0 24 24">
                <path d="M12 15.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5zm0-5c-.827 0-1.5.673-1.5 1.5s.673 1.5 1.5 1.5 1.5-.673 1.5-1.5-.673-1.5-1.5-1.5zm7.796-3.202l-1.53-1.53-1.414 1.414 1.53 1.53a8.972 8.972 0 0 1 1.414-1.414zm-13.178 0a8.972 8.972 0 0 1 1.414 1.414l1.53-1.53-1.414-1.414-1.53 1.53zM12 3.5v2c2.206 0 4 1.794 4 4h2c0-3.309-2.691-6-6-6zm0 11c-2.206 0-4-1.794-4-4H6c0 3.309 2.691 6 6 6v2l3-3-3-3v2z"/>
            </svg>
        </div>

        <h1 class="maintenance-title">Sedang Dalam Perbaikan</h1>

        <p class="maintenance-subtitle">
            Kami sedang melakukan pemeliharaan sistem untuk memberikan pengalaman berbelanja yang lebih baik untuk Anda.
        </p>

        <div class="info-box">
            <div class="info-title">Estimasi Waktu</div>
            <div class="info-text">
                Website akan kembali online dalam beberapa saat. Kami mohon maaf atas ketidaknyamanan ini.
            </div>
        </div>

        <div class="status-indicator">
            <span class="pulse-dot"></span>
            Sistem sedang dalam pemeliharaan
        </div>

        <div class="contact-section">
            <div class="contact-title">Butuh Bantuan? Hubungi Kami:</div>
            <div class="contact-links">
                <a href="https://instagram.com/dorve.id" target="_blank" class="contact-btn">
                    <svg class="icon" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073z"/>
                    </svg>
                    Instagram
                </a>
                <a href="mailto:dorveofficial@gmail.com" class="contact-btn">
                    <svg class="icon" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                    </svg>
                    Email
                </a>
                <a href="https://wa.me/6281234567890" target="_blank" class="contact-btn">
                    <svg class="icon" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    WhatsApp
                </a>
            </div>
        </div>
    </div>
</body>
</html>
