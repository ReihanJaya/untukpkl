<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Inventory App')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .header-kementerian {
            background: linear-gradient(135deg, #0d1b2a 0%, #1b263b 100%);
            padding: 1rem 0;
            border-bottom: 4px solid #e63946;
        }
        .header-title {
            color: #fff;
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        @media (max-width: 768px) {
            .header-title {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header Kementerian -->
    <div class="header-kementerian">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col text-center">
                    <h1 class="header-title">
                        <i class="bi bi-building me-2"></i>Kementerian Hukum DJKI
                    </h1>
                </div>
                @auth
                <div class="col-auto">
                    <form action="/logout" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </button>
                    </form>
                </div>
                @endauth
            </div>
        </div>
    </div>
    
    <div class="container-fluid mt-3">
        @yield('content')
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
