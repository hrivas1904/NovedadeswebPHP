<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | Sistema de Gestión</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --color-default: #004a7c;
            /* Azul Marino Logo */
            --color-second: #0091d5;
            /* Azul Brillante Logo */
            --color-accent: #00b18d;
            /* Verde Logo */
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;

            background: url("{{ asset('img/background.png') }}") no-repeat center center/cover;
            position: relative;
        }

        body::before {
            content: "";
            position: absolute;
            inset: 0;
            backdrop-filter: blur(8px);
            background: rgba(255, 255, 255, 0.2);
            /* leve aclarado */
            z-index: 0;
        }

        .login-card {
            position: relative;
            z-index: 1;

            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(12px);

            padding: 2.5rem;
            border-radius: 20px;

            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);

            width: 100%;
            max-width: 550px;

            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .form-control {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(5px);
        }

        .login-logo {
            display: block;
            margin: 0 auto 1.6rem;
            max-width: 220px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-header h2 {
            color: var(--color-default);
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Estilos modernos para los inputs */
        .form-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: var(--color-second);
            box-shadow: 0 0 0 4px rgba(0, 145, 213, 0.1);
            outline: none;
        }

        .btn-login {
            background-color: var(--color-default);
            color: white;
            font-weight: 600;
            padding: 0.75rem;
            border-radius: 10px;
            border: none;
            width: 100%;
            margin-top: 1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 6px -1px rgba(0, 74, 124, 0.2);
        }

        .btn-login:hover {
            background-color: var(--color-second);
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(0, 145, 213, 0.2);
        }

        .btn-Usuario {
            background-color: var(--color-accent);
            color: white;
            font-weight: 600;
            padding: 0.75rem;
            border-radius: 10px;
            border: none;
            width: 100%;
            margin-top: 1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 6px -1px rgba(0, 74, 124, 0.2);
        }

        .error-message {
            background-color: #fef2f2;
            color: #991b1b;
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
            border: 1px solid #fee2e2;
        }

        .loader-overlay {
            position: fixed;
            inset: 0;
            background: white;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loader-content {
            text-align: center;
        }

        .logo-spinner {
            width: 200px;
            max-width: 70vw;
            animation: pulse 1.5s infinite ease-in-out;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: .6;
            }

            50% {
                transform: scale(1.15);
                opacity: 1;
            }

            100% {
                transform: scale(1);
                opacity: .6;
            }
        }

        .dots span {
            display: inline-block;
            width: 8px;
            height: 8px;
            margin: 0 4px;
            background: var(--color-default);
            border-radius: 50%;
            opacity: 0.3;
            animation: blink 1.4s infinite;
        }

        .dots span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .dots span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes blink {

            0%,
            80%,
            100% {
                opacity: 0.3;
                transform: scale(0.8);
            }

            40% {
                opacity: 1;
                transform: scale(1.2);
            }
        }
    </style>
</head>

<body>

    <div id="loader" class="loader-overlay d-none">
        <div class="loader-content">
            <img src="{{ asset('img/logo_2.png') }}" class="logo-spinner" alt="Cargando...">
            <h5 class="fw-semibold mt-5" style="color: var(--color-accent)">Iniciando sesión...</h5>
            <div class="dots mt-3">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>

    <div class="login-card">
        <div class="login-header">
            <img src="{{ asset('img/logo_2.png') }}" alt="Empresa Logo" class="login-logo">
            <!--<h2>Bienvenido</h2>
            <p>Por favor, ingresa usuario y contraseña</p>-->
        </div>

        @if ($errors->any())
            <div class="error-message">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" onsubmit="showLoader()">
            @csrf
            <div class="mb-3">
                <label class="form-label">USUARIO/LEGAJO</label>
                <input type="text" name="username" class="form-control" placeholder="Ingrese Usuario o Legajo"
                    required>
            </div>
            <div class="mb-3">
                <label class="form-label">CONTRASEÑA</label>
                <input id="inputPassword" type="password" name="password" class="form-control"
                    placeholder="Ingrese Contraseña" required>
                <div class="row-cols d-flex justify-content-end mt-2">
                    <button type="button" id="btn-verPassword"
                        style="color: #0b3c6d; background-color: transparent; border: none" onclick="mostrarPassword()">
                        Mostrar contraseña
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-login">INGRESAR</button>
            @if (config('accesos.autogestion_usuarios'))
            <a href="{{ route('usuario') }}" class="btn-Usuario text-center d-block" style="text-decoration: none;">
                CREAR USUARIO
            </a>
            {{-- Oculto en producción
            <a href="{{ route('forgotPassword') }}" class="text-center d-block mt-2" style="color: #0b3c6d; background-color: transparent; border: none; text-decoration:none;">
                Olvidé mi contraseña
            </a>
            --}}
            @else
            <p class="text-center text-muted small mt-3 mb-0">¿No tenés usuario u olvidaste tu contraseña? Comunicate con RRHH.</p>
            @endif
        </form>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
        function mostrarPassword() {
            const inputPass = document.getElementById('inputPassword');
            const btn = document.getElementById('btn-verPassword');

            if (inputPass.type === 'password') {
                inputPass.type = 'text';
                btn.textContent = 'Ocultar contraseña';
            } else {
                inputPass.type = 'password';
                btn.textContent = 'Mostrar contraseña';
            }
        }

        function showLoader() {
            $("#loader").removeClass("d-none");
        }

        function hideLoader() {
            $("#loader").addClass("d-none");
        }
    </script>

</body>

</html>
