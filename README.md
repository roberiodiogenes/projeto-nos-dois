# 💕 Projeto Nós Dois

Uma rede social exclusiva para casais — a história de vocês dois, guardada com carinho.

---

## 📁 Estrutura do Projeto

```
projeto-nos-dois/
├── index.php                  ← Página de login/cadastro
├── .htaccess                  ← Segurança e otimização
├── .gitignore
├── database.sql               ← Schema completo do banco
│
├── includes/
│   ├── config.php             ← Configuração central (BD, funções)
│   ├── header.php             ← Cabeçalho / sidebar / nav
│   └── footer.php             ← Rodapé + JS global
│
├── pages/
│   ├── dashboard.php          ← Tela inicial do casal
│   ├── timeline.php           ← Linha do tempo
│   ├── albums.php             ← Álbum de fotos
│   ├── capsule.php            ← Cápsula do tempo
│   ├── letters.php            ← Cartas
│   ├── vouchers.php           ← Vales & cupons
│   ├── couple-profile.php     ← Perfil do casal
│   └── connect-partner.php    ← Conectar parceiro(a)
│
├── api/
│   ├── auth.php               ← Login/logout API
│   └── theme.php              ← Troca de tema via JS
│
├── admin/
│   ├── index.php              ← Login do admin
│   ├── dashboard.php          ← Painel principal
│   ├── nav-manager.php        ← Gerenciar menu de navegação
│   ├── themes.php             ← Temas, cores e agendamentos
│   ├── settings.php           ← Configurações gerais
│   ├── users.php              ← Gerenciar usuários
│   ├── couples.php            ← Gerenciar casais
│   ├── logout.php
│   └── includes/
│       ├── admin-config.php
│       ├── admin-header.php
│       └── admin-footer.php
│
├── assets/
│   └── images/
│       └── avatar-placeholder.svg
│
└── uploads/                   ← Criado automaticamente (não versionar)
    ├── photos/
    └── avatars/
```

---

## 🚀 Instalação Local (XAMPP)

### 1. Copiar arquivos
```
Copie a pasta `projeto-nos-dois/` para:
C:\xampp\htdocs\projeto-nos-dois\
```

### 2. Criar o banco de dados
1. Inicie o Apache e MySQL no XAMPP
2. Acesse `http://localhost/phpmyadmin`
3. Crie um banco chamado `projeto_nos_dois`
4. Importe o arquivo `database.sql`

### 3. Configurar conexão
Edite `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'projeto_nos_dois');
define('DB_USER', 'root');
define('DB_PASS', '');       // senha padrão do XAMPP é vazia
```

### 4. Criar pasta de uploads
Crie a pasta `uploads/` na raiz do projeto. O PHP cria as subpastas automaticamente.

### 5. Acessar o site
- **Site:** `http://localhost/projeto-nos-dois/`
- **Admin:** `http://localhost/projeto-nos-dois/admin/`
  - E-mail: `admin@projetonosdois.com`
  - Senha: `password` ← **TROQUE IMEDIATAMENTE**

---

## 🌐 Deploy no HostGator

### 1. Banco de dados
No painel HostGator → MySQL → crie um banco e usuário → importe o `database.sql`

### 2. Configurar produção
Em `includes/config.php`, mude:
```php
define('APP_ENV', 'production');
```
E preencha as credenciais de produção:
```php
define('DB_NAME', 'seu_banco');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');
```

### 3. Upload via FTP
Envie todos os arquivos (exceto `.git/`) para `public_html/` ou o subdiretório desejado.

### 4. Chave secreta
Troque o valor de `SECRET_KEY` em `config.php` por uma string aleatória segura de 32+ caracteres.

---

## 🎨 Temas

O site tem 3 temas:
| Tema | Slug | Indicado para |
|------|------|---------------|
| Clássico | `classic` | Padrão — neutro e elegante |
| Masculino | `masculine` | Tons sóbrios e refinados |
| Feminino | `feminine` | Tons suaves e delicados |

**Para gerenciar temas:** Admin → Temas & Cores

**Para agendar tema:** Admin → Temas & Cores → Agendamentos (ex: tema especial para o Natal)

---

## 🧩 Funcionalidades

| Módulo | Página | Descrição |
|--------|--------|-----------|
| Dashboard | `/pages/dashboard.php` | Resumo, dias juntos, ações rápidas |
| Linha do Tempo | `/pages/timeline.php` | Registrar momentos por data e tipo |
| Álbum de Fotos | `/pages/albums.php` | Criar álbuns, upload e galeria |
| Cápsula do Tempo | `/pages/capsule.php` | Guardar e abrir na data certa |
| Cartas | `/pages/letters.php` | Cartas abertas, agendadas e especiais |
| Vales & Cupons | `/pages/vouchers.php` | Criar e resgatar vales personalizados |
| Perfil do Casal | `/pages/couple-profile.php` | Editar dados do casal e pessoais |

---

## ⚙️ Painel Admin

| Página | Função |
|--------|--------|
| Dashboard | Visão geral de usuários e conteúdo |
| Menu / Nav | Adicionar/remover/reordenar itens do menu por drag & drop |
| Temas & Cores | Editar cores CSS de cada tema com color picker + resetar padrão |
| Agendamentos | Ativar tema automaticamente em datas (Natal, etc.) |
| Configurações | Nome do site, cadastro aberto/fechado, modo manutenção |
| Usuários | Listar, ativar/desativar, excluir |
| Casais | Listar casais e suas estatísticas |

---

## 📝 Próximos passos sugeridos

- [ ] Sistema de e-mail para convites de parceiro (PHPMailer)
- [ ] Upload real de áudios na cápsula do tempo
- [ ] Notificações de datas comemorativas
- [ ] App mobile (PWA)
- [ ] Backup automático dos dados do casal
- [ ] Substituir imagens placeholder por imagens definitivas

---

## 🔐 Segurança

- Senhas armazenadas com `bcrypt` (custo 12)
- Prepared Statements em todas as queries
- Sanitização de output com `htmlspecialchars`
- Session httponly + samesite
- `.htaccess` bloqueando acesso a arquivos sensíveis
- **Lembre-se:** Troque `SECRET_KEY` e a senha do admin antes de ir ao ar!
