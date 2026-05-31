<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Em Manutenção — Projeto Nós Dois</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Lato:wght@300;400&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Lato', sans-serif;
            background: #F8F6F3;
            color: #2C3E50;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .container { text-align: center; max-width: 480px; }
        .icon { font-size: 4rem; margin-bottom: 24px; animation: spin 8s linear infinite; display: inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }
        h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 12px;
        }
        p { color: #7F8C8D; line-height: 1.7; margin-bottom: 8px; }
        .heart { color: #C0392B; animation: heartbeat 1.5s ease infinite; display: inline-block; }
        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            14% { transform: scale(1.2); }
            28% { transform: scale(1); }
            42% { transform: scale(1.1); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">⚙️</div>
        <h1>Estamos cuidando do site <span class="heart">♥</span></h1>
        <p>O <strong>Projeto Nós Dois</strong> está passando por uma manutenção rápida.</p>
        <p>Voltamos em breve para continuar guardando a história de vocês!</p>
        <p style="margin-top: 24px; font-size: 0.85rem;">Dúvidas? Fale com a gente em <a href="mailto:contato@projetonosdois.com">contato@projetonosdois.com</a></p>
    </div>
</body>
</html>
