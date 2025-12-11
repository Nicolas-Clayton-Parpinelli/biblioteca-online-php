<?php
require_once '../config.php';

// Se já estiver logado, redirecionar para index
if (isLoggedIn()) {
    header('Location: ../index.php');
    exit;
}

$erro = '';
$dados = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = sanitize($_POST['nome'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmar_senha = $_POST['confirmar_senha'] ?? '';
    
    // Armazenar dados para reexibir em caso de erro
    $dados = compact('nome', 'email');
    
    // Validações
    if (empty($nome) || empty($email) || empty($senha) || empty($confirmar_senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } elseif (strlen($nome) < 2) {
        $erro = 'O nome deve ter pelo menos 2 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Email inválido.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas não coincidem.';
    } else {
        // Verificar se email já existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $erro = 'Este email já está cadastrado.';
        } else {
            // Criar usuário
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios (nome, email, senha, tipo_usuario) 
                    VALUES (?, ?, ?, 'usuario')
                ");
                $stmt->execute([$nome, $email, $senha_hash]);
                
                // Redirecionar para login com mensagem de sucesso
                header('Location: login.php?cadastro=sucesso');
                exit;
                
            } catch (PDOException $e) {
                $erro = 'Erro ao criar conta. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Biblioteca Digital</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .auth-container {
            min-height: calc(100vh - var(--header-height));
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
        }

        .auth-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="white" opacity="0.1"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
            background-position: bottom;
        }
        
        .auth-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 500px;
            position: relative;
            z-index: 10;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .auth-header h1 {
            font-size: 2rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-weight: 700;
            background: var(--gradient-accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .auth-header p {
            color: var(--text-secondary);
            font-size: 1rem;
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(231, 76, 60, 0.2);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: #f8f9fa;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .form-links {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .form-links a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .form-links a:hover {
            text-decoration: underline;
        }
        
        .password-requirements {
            background: rgba(52, 152, 219, 0.1);
            padding: 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            border: 1px solid rgba(52, 152, 219, 0.2);
        }
        
        .password-requirements h4 {
            color: var(--accent-color);
            margin-bottom: 0.75rem;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
        }

        .password-requirements li {
            margin-bottom: 0.25rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            transition: all 0.3s;
            width: 0%;
        }
        
        .strength-weak { background: var(--danger-color); width: 33%; }
        .strength-medium { background: var(--warning-color); width: 66%; }
        .strength-strong { background: var(--success-color); width: 100%; }

        .password-match-message {
            font-size: 0.8rem; 
            margin-top: 0.5rem;
            min-height: 1.2rem;
        }

        .btn-primary {
            width: 100%;
            background: var(--gradient-accent);
            color: white;
            padding: 1rem;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        @media (max-width: 768px) {
            .auth-container {
                padding: 1rem;
            }

            .auth-form {
                padding: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header Principal -->
    <header class="biblioteca-header">
        <div class="header-container">
            <!-- Logo e Brand -->
            <div class="brand-section">
                <a href="../index.php" class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-book-open"></i>
                        <div class="logo-sparkle"></div>
                    </div>
                    <div class="logo-text">
                        <span class="logo-title">Biblioteca</span>
                        <span class="logo-subtitle">Digital</span>
                    </div>
                </a>
            </div>

            <!-- Menu de Navegação -->
            <nav class="main-navigation">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="../index.php" class="nav-link">
                            <i class="fas fa-books"></i>
                            <span>Acervo</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../forum/index.php" class="nav-link">
                            <i class="fas fa-comments"></i>
                            <span>Comunidade</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Seção do Usuário -->
            <div class="user-section">
                <!-- Botões de Autenticação -->
                <div class="auth-buttons logged-out">
                    <a href="login.php" class="btn btn-outline">
                        <i class="fas fa-sign-in-alt"></i>
                        Entrar
                    </a>
                    <a href="register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i>
                        Cadastrar
                    </a>
                </div>

                <!-- Menu Mobile Toggle -->
                <button class="mobile-menu-toggle">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </button>
            </div>
        </div>

        <!-- Menu Mobile Overlay -->
        <div class="mobile-menu-overlay">
            <div class="mobile-menu-content">
                <div class="mobile-menu-header">
                    <div class="mobile-logo">
                        <i class="fas fa-book-open"></i>
                        <span>Biblioteca Digital</span>
                    </div>
                    <button class="mobile-menu-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <nav class="mobile-navigation">
                    <a href="../index.php" class="mobile-nav-link">
                        <i class="fas fa-books"></i>
                        <span>Acervo</span>
                    </a>
                    <a href="../forum/index.php" class="mobile-nav-link">
                        <i class="fas fa-comments"></i>
                        <span>Comunidade</span>
                    </a>
                </nav>

                <div class="mobile-user-section">
                    <div class="mobile-user-actions">
                        <a href="login.php" class="mobile-action-btn">
                            <i class="fas fa-sign-in-alt"></i>
                            Entrar
                        </a>
                        <a href="register.php" class="mobile-action-btn">
                            <i class="fas fa-user-plus"></i>
                            Cadastrar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-form">
            <div class="auth-header">
                <h1>Criar Conta</h1>
                <p>Cadastre-se para acessar nossa biblioteca</p>
            </div>
            
            <?php if ($erro): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $erro; ?>
                </div>
            <?php endif; ?>
            
            <div class="password-requirements">
                <h4>
                    <i class="fas fa-clipboard-list"></i>
                    Requisitos:
                </h4>
                <ul>
                    <li>Nome completo (mín. 2 caracteres)</li>
                    <li>Email válido</li>
                    <li>Senha com pelo menos 6 caracteres</li>
                </ul>
            </div>
            
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label for="nome" class="form-label">Nome Completo</label>
                    <input type="text" id="nome" name="nome" class="form-control" required 
                           value="<?php echo htmlspecialchars($dados['nome'] ?? ''); ?>"
                           minlength="2" maxlength="100">
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           value="<?php echo htmlspecialchars($dados['email'] ?? ''); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" id="senha" name="senha" class="form-control" required 
                               minlength="6" oninput="checkPasswordStrength()">
                        <div class="password-strength">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmar_senha" class="form-label">Confirmar Senha</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-control" required 
                               oninput="checkPasswordMatch()">
                        <div class="password-match-message" id="passwordMatchMessage"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-primary" id="submitBtn">
                        <i class="fas fa-user-plus"></i>
                        Criar Conta
                    </button>
                </div>
                
                <div class="form-links">
                    <p>Já tem uma conta? <a href="login.php">Entrar</a></p>
                    <p><a href="../index.php">← Voltar à biblioteca</a></p>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        'use strict';

        document.addEventListener('DOMContentLoaded', function() {
            initializeHeader();
        });

        function initializeHeader() {
            const header = document.querySelector('.biblioteca-header');
            const mobileToggle = document.querySelector('.mobile-menu-toggle');
            const mobileOverlay = document.querySelector('.mobile-menu-overlay');
            const mobileClose = document.querySelector('.mobile-menu-close');

            // Scroll behavior
            let lastScrollY = window.scrollY;
            
            function handleScroll() {
                const currentScrollY = window.scrollY;
                
                if (header) {
                    header.classList.toggle('scrolled', currentScrollY > 10);
                }
                
                lastScrollY = currentScrollY;
            }

            let scrollTimeout;
            window.addEventListener('scroll', function() {
                if (scrollTimeout) window.cancelAnimationFrame(scrollTimeout);
                scrollTimeout = window.requestAnimationFrame(handleScroll);
            });

            // Mobile menu functions
            const openMobileMenu = () => {
                mobileToggle?.classList.add('active');
                mobileOverlay?.classList.add('active');
                document.body.style.overflow = 'hidden';
            };

            const closeMobileMenu = () => {
                mobileToggle?.classList.remove('active');
                mobileOverlay?.classList.remove('active');
                document.body.style.overflow = '';
            };

            mobileToggle?.addEventListener('click', openMobileMenu);
            mobileClose?.addEventListener('click', closeMobileMenu);
            mobileOverlay?.addEventListener('click', (e) => {
                if (e.target === mobileOverlay) closeMobileMenu();
            });

            // Keyboard navigation
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                }
            });
        }
        
        function checkPasswordStrength() {
            const password = document.getElementById('senha').value;
            const strengthBar = document.getElementById('passwordStrengthBar');
            
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/\d/)) strength++;
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            strengthBar.className = 'password-strength-bar';
            
            if (strength <= 1) {
                strengthBar.classList.add('strength-weak');
            } else if (strength <= 2) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('senha').value;
            const confirmPassword = document.getElementById('confirmar_senha').value;
            const message = document.getElementById('passwordMatchMessage');
            const submitBtn = document.getElementById('submitBtn');
            
            if (confirmPassword === '') {
                message.innerHTML = '';
                submitBtn.disabled = false;
                return;
            }
            
            if (password === confirmPassword) {
                message.innerHTML = '<span style="color: var(--success-color);"><i class="fas fa-check"></i> Senhas coincidem</span>';
                submitBtn.disabled = false;
            } else {
                message.innerHTML = '<span style="color: var(--danger-color);"><i class="fas fa-times"></i> Senhas não coincidem</span>';
                submitBtn.disabled = true;
            }
        }
        
        // Validação em tempo real
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('senha').value;
            const confirmPassword = document.getElementById('confirmar_senha').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('As senhas não coincidem!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('A senha deve ter pelo menos 6 caracteres!');
                return false;
            }
        });
    </script>
</body>
</html>