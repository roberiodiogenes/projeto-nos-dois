<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página não encontrada — Projeto Nós Dois</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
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
            text-align: center;
        }
        .container { max-width: 480px; }
        .code {
            font-family: 'Cormorant Garamond', serif;
            font-size: 6rem;
            font-weight: 600;
            color: #DDD5CB;
            line-height: 1;
            margin-bottom: 16px;
        }
        h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            margin-bottom: 12px;
        }
        p { color: #7F8C8D; line-height: 1.7; margin-bottom: 24px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: #2C3E50;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            transition: opacity .2s;
        }
        .btn:hover { opacity: .85; }
    </style>
</head>
<body>
    <div class="container">
        <div class="code">404</div>
        <h1>Essa página se perdeu no caminho... 💔</h1>
        <p>A página que você procura não existe ou foi movida. Mas a história de vocês dois está salva!</p>
        <?php
        session_start();
        $base = 'http://localhost/projeto-nos-dois';
        $dest = isset($_SESSION['user_id']) ? $base . '/pages/dashboard.php' : $base . '/index.php';
        ?>
        <a href="<?= $dest ?>" class="btn">♥ Voltar ao início</a>
    </div>
</body>
</html>
