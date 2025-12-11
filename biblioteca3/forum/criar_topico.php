<?php
require_once '../config.php';

// Verificar login
requireLogin();

// Verificar se usuário está banido
function verificarBan($pdo, $usuario_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM usuarios_banidos 
        WHERE usuario_id = ? AND 
        (tipo_ban = 'permanente' OR (tipo_ban = 'temporario' AND data_fim > NOW()))
    ");
    $stmt->execute([$usuario_id]);
    return $stmt->fetch();
}

$usuario_banido = verificarBan($pdo, $_SESSION['usuario_id']);

if ($usuario_banido) {
    $_SESSION['error'] = 'Você está banido do fórum: ' . $usuario_banido['motivo'];
    header('Location: index.php');
    exit;
}

// Processar criação do tópico
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    
    $errors = [];
    
    if (empty($titulo)) $errors[] = 'Título é obrigatório.';
    if (empty($categoria)) $errors[] = 'Categoria é obrigatória.';
    if (empty($descricao)) $errors[] = 'Descrição é obrigatória.';
    
    if (strlen($titulo) < 10) $errors[] = 'Título deve ter pelo menos 10 caracteres.';
    if (strlen($titulo) > 255) $errors[] = 'Título não pode ter mais de 255 caracteres.';
    if (strlen($descricao) < 20) $errors[] = 'Descrição deve ter pelo menos 20 caracteres.';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO forum_topicos (titulo, descricao, categoria, usuario_id) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$titulo, $descricao, $categoria, $_SESSION['usuario_id']]);
            
            $topico_id = $pdo->lastInsertId();
            $_SESSION['success'] = 'Tópico criado com sucesso!';
            header("Location: topico.php?id=$topico_id");
            exit;
            
        } catch (Exception $e) {
            $errors[] = 'Erro ao criar tópico. Tente novamente.';
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode(' ', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Novo Tópico - Fórum</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .create-form {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--accent-color);
        }

        .form-header h1 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            font-family: inherit;
        }

        .form-control:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .char-counter {
            text-align: right;
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }

        .char-counter.warning {
            color: var(--warning-color);
        }

        .char-counter.danger {
            color: var(--danger-color);
        }

        .form-tips {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid var(--accent-color);
            margin-bottom: 25px;
        }

        .form-tips h3 {
            margin: 0 0 15px 0;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .form-tips ul {
            margin: 0;
            padding-left: 20px;
            color: #666;
        }

        .form-tips li {
            margin-bottom: 5px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .breadcrumb {
            background: rgba(255,255,255,0.9);
            padding: 15px 25px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .breadcrumb a {
            color: var(--accent-color);
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .preview-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 15px;
            border: 2px dashed #ccc;
        }

        .preview-section h4 {
            margin: 0 0 15px 0;
            color: var(--primary-color);
        }

        .preview-content {
            background: white;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
            min-height: 100px;
        }

        @media (max-width: 768px) {
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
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
                        <a href="index.php" class="nav-link active">
                            <i class="fas fa-comments"></i>
                            <span>Comunidade</span>
                        </a>
                    </li>
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <li class="nav-item">
                            <a href="../auth/favorites.php" class="nav-link">
                                <i class="fas fa-heart"></i>
                                <span>Favoritos</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- Seção do Usuário -->
            <div class="user-section">
                <!-- Menu do Usuário -->
                <div class="user-menu">
                    <div class="user-profile logged-in">
                        <div class="user-info">
                            <span class="user-greeting">Olá,</span>
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span>
                        </div>
                        <div class="user-avatar-container">
                            <img src="<?php echo function_exists('getUserPhoto') ? '../' . getUserPhoto($_SESSION['foto_perfil'] ?? null) : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff'; ?>" 
                                 alt="Avatar" class="user-avatar">
                            <div class="status-indicator online"></div>
                        </div>
                        <div class="user-dropdown">
                            <div class="dropdown-header">
                                <div class="user-details">
                                    <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                                    <span><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Email não disponível'); ?></span>
                                </div>
                            </div>
                            <div class="dropdown-menu">
                                <a href="../auth/profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i>
                                    Perfil
                                </a>
                                <a href="../auth/favorites.php" class="dropdown-item">
                                    <i class="fas fa-heart"></i>
                                    Favoritos
                                </a>
                                <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="../admin/painel.php" class="dropdown-item admin-only">
                                        <i class="fas fa-shield-alt"></i>
                                        Administração
                                    </a>
                                    <a href="admin.php" class="dropdown-item admin-only">
                                        <i class="fas fa-gavel"></i>
                                        Moderação Fórum
                                    </a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="../auth/logout.php" class="dropdown-item logout">
                                    <i class="fas fa-sign-out-alt"></i>
                                    Sair
                                </a>
                            </div>
                        </div>
                    </div>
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
                    <a href="index.php" class="mobile-nav-link active">
                        <i class="fas fa-comments"></i>
                        <span>Comunidade</span>
                    </a>
                    <a href="../auth/favorites.php" class="mobile-nav-link">
                        <i class="fas fa-heart"></i>
                        <span>Favoritos</span>
                    </a>
                </nav>

                <div class="mobile-user-section">
                    <div class="mobile-user-info">
                        <div class="mobile-avatar">
                            <img src="<?php echo function_exists('getUserPhoto') ? '../' . getUserPhoto($_SESSION['foto_perfil'] ?? null) : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff'; ?>" 
                                 alt="Avatar">
                        </div>
                        <div class="mobile-user-details">
                            <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                            <span><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Email não disponível'); ?></span>
                        </div>
                    </div>
                    
                    <div class="mobile-user-actions">
                        <a href="../auth/profile.php" class="mobile-action-btn">
                            <i class="fas fa-user"></i>
                            Perfil
                        </a>
                        <?php if (function_exists('isAdmin') && isAdmin()): ?>
                            <a href="../admin/painel.php" class="mobile-action-btn">
                                <i class="fas fa-shield-alt"></i>
                                Administração
                            </a>
                            <a href="admin.php" class="mobile-action-btn">
                                <i class="fas fa-gavel"></i>
                                Moderação
                            </a>
                        <?php endif; ?>
                        <a href="../auth/logout.php" class="mobile-action-btn logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Sair
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="create-form">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="../index.php">Início</a> > 
            <a href="index.php">Fórum</a> > 
            Criar Tópico
        </div>

        <!-- Mensagem de erro -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="error-message">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-header">
                <h1>Criar Novo Tópico</h1>
                <p>Compartilhe suas ideias e inicie uma discussão interessante</p>
            </div>

            <div class="form-tips">
                <h3>Dicas para um bom tópico:</h3>
                <ul>
                    <li>Use um título claro e descritivo</li>
                    <li>Escolha a categoria apropriada</li>
                    <li>Explique bem sua ideia na descrição</li>
                    <li>Seja respeitoso com outros usuários</li>
                    <li>Evite spam ou conteúdo ofensivo</li>
                </ul>
            </div>

            <form method="POST" id="createTopicForm">
                <div class="form-group">
                    <label for="titulo">Título do Tópico *</label>
                    <input type="text" 
                           id="titulo" 
                           name="titulo" 
                           class="form-control" 
                           placeholder="Ex: Qual sua opinião sobre o livro 1984?"
                           value="<?php echo htmlspecialchars($_POST['titulo'] ?? ''); ?>"
                           maxlength="255"
                           required>
                    <div class="char-counter">
                        <span id="titulo-counter">0</span>/255 caracteres (mínimo 10)
                    </div>
                </div>

                <div class="form-group">
                    <label for="categoria">Categoria *</label>
                    <select id="categoria" name="categoria" class="form-control" required>
                        <option value="">Selecione uma categoria</option>
                        <option value="Discussão Geral" <?php echo ($_POST['categoria'] ?? '') === 'Discussão Geral' ? 'selected' : ''; ?>>Discussão Geral</option>
                        <option value="Recomendações" <?php echo ($_POST['categoria'] ?? '') === 'Recomendações' ? 'selected' : ''; ?>>Recomendações</option>
                        <option value="Análises e Críticas" <?php echo ($_POST['categoria'] ?? '') === 'Análises e Críticas' ? 'selected' : ''; ?>>Análises e Críticas</option>
                        <option value="Eventos Literários" <?php echo ($_POST['categoria'] ?? '') === 'Eventos Literários' ? 'selected' : ''; ?>>Eventos Literários</option>
                        <option value="Dúvidas e Ajuda" <?php echo ($_POST['categoria'] ?? '') === 'Dúvidas e Ajuda' ? 'selected' : ''; ?>>Dúvidas e Ajuda</option>
                        <option value="Clube do Livro" <?php echo ($_POST['categoria'] ?? '') === 'Clube do Livro' ? 'selected' : ''; ?>>Clube do Livro</option>
                        <option value="Autores" <?php echo ($_POST['categoria'] ?? '') === 'Autores' ? 'selected' : ''; ?>>Autores</option>
                        <option value="Off-Topic" <?php echo ($_POST['categoria'] ?? '') === 'Off-Topic' ? 'selected' : ''; ?>>Off-Topic</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="descricao">Descrição *</label>
                    <textarea id="descricao" 
                              name="descricao" 
                              class="form-control" 
                              placeholder="Descreva seu tópico em detalhes. Explique o contexto, faça perguntas específicas ou compartilhe suas ideias..."
                              required><?php echo htmlspecialchars($_POST['descricao'] ?? ''); ?></textarea>
                    <div class="char-counter">
                        <span id="descricao-counter">0</span> caracteres (mínimo 20)
                    </div>
                </div>

                <!-- Visualização prévia -->
                <div class="form-group">
                    <button type="button" id="preview-btn" class="btn btn-secondary" onclick="togglePreview()">
                        Visualizar Prévia
                    </button>
                    
                    <div id="preview-section" class="preview-section" style="display: none;">
                        <h4>Prévia do Tópico</h4>
                        <div class="preview-content">
                            <h3 id="preview-title">Título aparecerá aqui</h3>
                            <div style="margin: 10px 0;">
                                <span id="preview-category" style="background: var(--accent-color); color: white; padding: 4px 12px; border-radius: 15px; font-size: 0.8rem;">Categoria</span>
                            </div>
                            <p id="preview-description">Descrição aparecerá aqui</p>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Criar Tópico</button>
                    <button type="button" onclick="window.location.href='index.php'" class="btn btn-secondary">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        'use strict';

        document.addEventListener('DOMContentLoaded', function() {
            initializeHeader();
            initializeForm();
        });

        function initializeHeader() {
            const header = document.querySelector('.biblioteca-header');
            const mobileToggle = document.querySelector('.mobile-menu-toggle');
            const mobileOverlay = document.querySelector('.mobile-menu-overlay');
            const mobileClose = document.querySelector('.mobile-menu-close');
            const userProfile = document.querySelector('.user-profile');
            const userDropdown = document.querySelector('.user-dropdown');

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

            // User dropdown
            if (userProfile) {
                let dropdownTimeout;

                const showUserDropdown = () => {
                    clearTimeout(dropdownTimeout);
                    if (userDropdown) {
                        userDropdown.style.opacity = '1';
                        userDropdown.style.visibility = 'visible';
                        userDropdown.style.transform = 'translateY(0)';
                    }
                };

                const hideUserDropdown = () => {
                    dropdownTimeout = setTimeout(() => {
                        if (userDropdown) {
                            userDropdown.style.opacity = '0';
                            userDropdown.style.visibility = 'hidden';
                            userDropdown.style.transform = 'translateY(-10px)';
                        }
                    }, 100);
                };

                userProfile.addEventListener('mouseenter', showUserDropdown);
                userProfile.addEventListener('mouseleave', hideUserDropdown);

                if (userDropdown) {
                    userDropdown.addEventListener('mouseenter', () => clearTimeout(dropdownTimeout));
                    userDropdown.addEventListener('mouseleave', hideUserDropdown);
                }

                userProfile.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const isVisible = userDropdown.style.visibility === 'visible';
                    
                    if (isVisible) {
                        hideUserDropdown();
                    } else {
                        showUserDropdown();
                    }
                });
            }

            // Fechar dropdown ao clicar fora
            document.addEventListener('click', (e) => {
                if (!userProfile?.contains(e.target)) {
                    if (userDropdown) {
                        userDropdown.style.opacity = '0';
                        userDropdown.style.visibility = 'hidden';
                        userDropdown.style.transform = 'translateY(-10px)';
                    }
                }
            });

            // Keyboard navigation
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                    if (userDropdown) {
                        userDropdown.style.opacity = '0';
                        userDropdown.style.visibility = 'hidden';
                        userDropdown.style.transform = 'translateY(-10px)';
                    }
                }
            });
        }

        function initializeForm() {
            // Contadores de caracteres
            document.getElementById('titulo').addEventListener('input', function() {
                const counter = document.getElementById('titulo-counter');
                const length = this.value.length;
                counter.textContent = length;
                
                const counterDiv = counter.parentElement;
                counterDiv.className = 'char-counter';
                
                if (length < 10) {
                    counterDiv.classList.add('danger');
                } else if (length > 200) {
                    counterDiv.classList.add('warning');
                }
            });

            document.getElementById('descricao').addEventListener('input', function() {
                const counter = document.getElementById('descricao-counter');
                const length = this.value.length;
                counter.textContent = length;
                
                const counterDiv = counter.parentElement;
                counterDiv.className = 'char-counter';
                
                if (length < 20) {
                    counterDiv.classList.add('danger');
                } else if (length > 1000) {
                    counterDiv.classList.add('warning');
                }
            });

            // Atualizar contadores no carregamento
            document.getElementById('titulo').dispatchEvent(new Event('input'));
            document.getElementById('descricao').dispatchEvent(new Event('input'));

            // Atualizar prévia automaticamente
            ['titulo', 'categoria', 'descricao'].forEach(id => {
                document.getElementById(id).addEventListener('input', updatePreview);
            });

            // Validação do formulário
            document.getElementById('createTopicForm').addEventListener('submit', function(e) {
                const titulo = document.getElementById('titulo').value.trim();
                const categoria = document.getElementById('categoria').value;
                const descricao = document.getElementById('descricao').value.trim();
                
                let errors = [];
                
                if (titulo.length < 10) {
                    errors.push('Título deve ter pelo menos 10 caracteres');
                }
                
                if (!categoria) {
                    errors.push('Selecione uma categoria');
                }
                
                if (descricao.length < 20) {
                    errors.push('Descrição deve ter pelo menos 20 caracteres');
                }
                
                if (errors.length > 0) {
                    e.preventDefault();
                    alert('Erros encontrados:\n\n' + errors.join('\n'));
                }
            });
        }

        // Função de prévia
        function togglePreview() {
            const previewSection = document.getElementById('preview-section');
            const btn = document.getElementById('preview-btn');
            
            if (previewSection.style.display === 'none') {
                updatePreview();
                previewSection.style.display = 'block';
                btn.textContent = 'Ocultar Prévia';
            } else {
                previewSection.style.display = 'none';
                btn.textContent = 'Visualizar Prévia';
            }
        }

        function updatePreview() {
            const titulo = document.getElementById('titulo').value || 'Título aparecerá aqui';
            const categoria = document.getElementById('categoria').value || 'Categoria';
            const descricao = document.getElementById('descricao').value || 'Descrição aparecerá aqui';
            
            document.getElementById('preview-title').textContent = titulo;
            document.getElementById('preview-category').textContent = categoria;
            document.getElementById('preview-description').textContent = descricao;
        }

        console.log('Página de criar tópico inicializada com sucesso!');
    </script>
</body>
</html>