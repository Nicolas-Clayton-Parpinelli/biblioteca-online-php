<?php
require_once 'config.php';

// Validação de entrada
$livro_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$livro_id || $livro_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

try {
    // Buscar livro no banco de dados
    $stmt = $pdo->prepare("
        SELECT 
            idliv, titulo, autor, descricao, categoria, ano, 
            pdf, imagem, editora, isbn,
            data_cadastro, visualizacoes, downloads, ativo
        FROM livros 
        WHERE idliv = ? AND ativo = 1
    ");
    $stmt->execute([$livro_id]);
    $livro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$livro) {
        header('Location: index.php?error=book_not_found');
        exit;
    }

    // Incrementar visualizações
    $stmt_view = $pdo->prepare("UPDATE livros SET visualizacoes = COALESCE(visualizacoes, 0) + 1 WHERE idliv = ?");
    $stmt_view->execute([$livro_id]);

    // Registrar acesso se usuário estiver logado
    if (isLoggedIn()) {
        registrarAcesso($pdo, $_SESSION['usuario_id'], $livro_id, 'visualizacao');
    }

    // Verificar se o arquivo PDF existe
    $pdf_exists = !empty($livro['pdf']) && file_exists($livro['pdf']);
    
    // Buscar livros relacionados
    $stmt_related = $pdo->prepare("
        SELECT idliv, titulo, autor, imagem 
        FROM livros 
        WHERE categoria = ? AND idliv != ? AND ativo = 1 
        ORDER BY RAND() 
        LIMIT 4
    ");
    $stmt_related->execute([$livro['categoria'], $livro_id]);
    $livros_relacionados = $stmt_related->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Erro ao carregar livro ID {$livro_id}: " . $e->getMessage());
    header('Location: index.php?error=system_error');
    exit;
}

// Função para formatar data
function formatarData($data) {
    if (!$data) return 'Data não disponível';
    return date('d/m/Y', strtotime($data));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($livro['titulo']); ?> - Biblioteca Digital</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Estilos específicos para o visualizador */
        .viewer-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .book-header-section {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .book-cover-container {
            flex-shrink: 0;
        }

        .book-cover {
            width: 200px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .book-info {
            flex: 1;
        }

        .book-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .book-author {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 15px;
        }

        .book-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .meta-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .meta-label {
            font-weight: bold;
            color: #555;
            font-size: 0.9rem;
        }

        .meta-value {
            color: #333;
            margin-top: 5px;
        }

        .book-description {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .book-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--accent-color);
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .btn-outline {
            background: transparent;
            color: var(--accent-color);
            border: 2px solid var(--accent-color);
        }

        .btn-outline:hover {
            background: var(--accent-color);
            color: white;
        }

        .pdf-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .pdf-viewer {
            width: 100%;
            height: 600px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }

        .related-books {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #eee;
        }

        .related-books h3 {
            margin-bottom: 20px;
            color: #333;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 20px;
        }

        .related-book {
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: transform 0.3s ease;
        }

        .related-book:hover {
            transform: translateY(-5px);
        }

        .related-cover {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .related-title {
            font-weight: bold;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .related-author {
            font-size: 0.8rem;
            color: #666;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .viewer-container {
                margin: 10px;
                padding: 15px;
            }

            .book-header-section {
                flex-direction: column;
                text-align: center;
            }

            .book-cover {
                width: 150px;
                margin: 0 auto;
            }

            .book-title {
                font-size: 1.5rem;
            }

            .book-meta {
                grid-template-columns: 1fr;
            }

            .book-actions {
                justify-content: center;
            }

            .pdf-viewer {
                height: 400px;
            }

            .related-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 40px;
        }

        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--accent-color);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Header Principal -->
    <header class="biblioteca-header">
        <div class="header-container">
            <!-- Logo e Brand -->
            <div class="brand-section">
                <a href="index.php" class="logo">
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
                        <a href="forum/index.php" class="nav-link">
                            <i class="fas fa-comments"></i>
                            <span>Comunidade</span>
                        </a>
                    </li>
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <li class="nav-item">
                            <a href="auth/favorites.php" class="nav-link">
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
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <!-- Usuário Logado -->
                        <div class="user-profile logged-in">
                            <div class="user-info">
                                <span class="user-greeting">Olá,</span>
                                <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span>
                            </div>
                            <div class="user-avatar-container">
                                <img src="<?php echo function_exists('getUserPhoto') ? getUserPhoto($_SESSION['foto_perfil'] ?? null) : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff'; ?>" 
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
                                    <a href="auth/profile.php" class="dropdown-item">
                                        <i class="fas fa-user"></i>
                                        Perfil
                                    </a>
                                    <a href="auth/favorites.php" class="dropdown-item">
                                        <i class="fas fa-heart"></i>
                                        Favoritos
                                    </a>
                                    <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                        <div class="dropdown-divider"></div>
                                        <a href="admin/painel.php" class="dropdown-item admin-only">
                                            <i class="fas fa-shield-alt"></i>
                                            Administração
                                        </a>
                                    <?php endif; ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="auth/logout.php" class="dropdown-item logout">
                                        <i class="fas fa-sign-out-alt"></i>
                                        Sair
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Usuário Não Logado -->
                        <div class="auth-buttons logged-out">
                            <a href="auth/login.php" class="btn btn-outline">
                                <i class="fas fa-sign-in-alt"></i>
                                Entrar
                            </a>
                            <a href="auth/register.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i>
                                Cadastrar
                            </a>
                        </div>
                    <?php endif; ?>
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
                    <a href="index.php" class="mobile-nav-link">
                        <i class="fas fa-books"></i>
                        <span>Acervo</span>
                    </a>
                    <a href="forum/index.php" class="mobile-nav-link">
                        <i class="fas fa-comments"></i>
                        <span>Comunidade</span>
                    </a>
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <a href="auth/favorites.php" class="mobile-nav-link">
                            <i class="fas fa-heart"></i>
                            <span>Favoritos</span>
                        </a>
                    <?php endif; ?>
                </nav>

                <div class="mobile-user-section">
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <div class="mobile-user-info">
                            <div class="mobile-avatar">
                                <img src="<?php echo function_exists('getUserPhoto') ? getUserPhoto($_SESSION['foto_perfil'] ?? null) : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff'; ?>" 
                                     alt="Avatar">
                            </div>
                            <div class="mobile-user-details">
                                <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                                <span><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Email não disponível'); ?></span>
                            </div>
                        </div>
                        
                        <div class="mobile-user-actions">
                            <a href="auth/profile.php" class="mobile-action-btn">
                                <i class="fas fa-user"></i>
                                Perfil
                            </a>
                            <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                <a href="admin/painel.php" class="mobile-action-btn">
                                    <i class="fas fa-shield-alt"></i>
                                    Administração
                                </a>
                            <?php endif; ?>
                            <a href="auth/logout.php" class="mobile-action-btn logout">
                                <i class="fas fa-sign-out-alt"></i>
                                Sair
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="mobile-user-actions">
                            <a href="auth/login.php" class="mobile-action-btn">
                                <i class="fas fa-sign-in-alt"></i>
                                Entrar
                            </a>
                            <a href="auth/register.php" class="mobile-action-btn">
                                <i class="fas fa-user-plus"></i>
                                Cadastrar
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <div class="viewer-container">
        <!-- Informações do livro -->
        <div class="book-header-section">
            <div class="book-cover-container">
                <?php if ($livro['imagem'] && file_exists($livro['imagem'])): ?>
                    <img src="<?php echo htmlspecialchars($livro['imagem']); ?>" 
                         alt="<?php echo htmlspecialchars($livro['titulo']); ?>" 
                         class="book-cover">
                <?php else: ?>
                    <div class="book-cover" style="background: #ddd; display: flex; align-items: center; justify-content: center; color: #666;">
                        Sem Imagem
                    </div>
                <?php endif; ?>
            </div>

            <div class="book-info">
                <h1 class="book-title"><?php echo htmlspecialchars($livro['titulo']); ?></h1>
                <p class="book-author">por <?php echo htmlspecialchars($livro['autor']); ?></p>

                <div class="book-meta">
                    <div class="meta-item">
                        <div class="meta-label">Categoria</div>
                        <div class="meta-value"><?php echo htmlspecialchars($livro['categoria']); ?></div>
                    </div>

                    <?php if ($livro['ano']): ?>
                    <div class="meta-item">
                        <div class="meta-label">Ano</div>
                        <div class="meta-value"><?php echo htmlspecialchars($livro['ano']); ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($livro['editora']): ?>
                    <div class="meta-item">
                        <div class="meta-label">Editora</div>
                        <div class="meta-value"><?php echo htmlspecialchars($livro['editora']); ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($livro['isbn']): ?>
                    <div class="meta-item">
                        <div class="meta-label">ISBN</div>
                        <div class="meta-value"><?php echo htmlspecialchars($livro['isbn']); ?></div>
                    </div>
                    <?php endif; ?>

                    <div class="meta-item">
                        <div class="meta-label">Visualizações</div>
                        <div class="meta-value"><?php echo number_format($livro['visualizacoes'] ?? 0); ?></div>
                    </div>

                    <div class="meta-item">
                        <div class="meta-label">Downloads</div>
                        <div class="meta-value"><?php echo number_format($livro['downloads'] ?? 0); ?></div>
                    </div>
                </div>

                <?php if ($livro['descricao']): ?>
                <div class="book-description">
                    <h3>Descrição</h3>
                    <p><?php echo nl2br(htmlspecialchars($livro['descricao'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ações do livro -->
        <div class="book-actions">
            <a href="index.php" class="btn btn-outline">← Voltar à Biblioteca</a>
            
            <?php if ($pdf_exists): ?>
                <button onclick="togglePdfViewer()" class="btn btn-primary" id="viewBtn">
                    Ver PDF
                </button>
                <a href="download_book.php?id=<?php echo $livro['idliv']; ?>" class="btn btn-secondary">
                    <i class="fas fa-download"></i> Download
                </a>
            <?php else: ?>
                <span class="btn" style="background: #e74c3c; color: white; cursor: not-allowed;">
                    PDF Indisponível
                </span>
            <?php endif; ?>
        </div>

        <!-- Visualizador PDF -->
        <?php if ($pdf_exists): ?>
        <div id="pdfContainer" class="pdf-container" style="display: none;">
            <div class="loading" id="pdfLoading">
                <div class="loading-spinner"></div>
                <p>Carregando PDF...</p>
            </div>
            
            <iframe id="pdfViewer" 
                    src="" 
                    class="pdf-viewer"
                    style="display: none;"
                    onload="hidePdfLoading()">
                <p>Seu navegador não suporta visualização de PDF. 
                   <a href="download_book.php?id=<?php echo $livro['idliv']; ?>">Clique aqui para baixar</a>
                </p>
            </iframe>
        </div>
        <?php else: ?>
        <div class="error-message">
            <h3>⚠️ Arquivo PDF não encontrado</h3>
            <p>O arquivo PDF deste livro não está disponível no momento. 
               Entre em contato com o administrador.</p>
        </div>
        <?php endif; ?>

        <!-- Livros relacionados -->
        <?php if (!empty($livros_relacionados)): ?>
        <div class="related-books">
            <h3>Livros Relacionados</h3>
            <div class="related-grid">
                <?php foreach ($livros_relacionados as $relacionado): ?>
                    <a href="view_book.php?id=<?php echo $relacionado['idliv']; ?>" class="related-book">
                        <?php if ($relacionado['imagem'] && file_exists($relacionado['imagem'])): ?>
                            <img src="<?php echo htmlspecialchars($relacionado['imagem']); ?>" 
                                 alt="<?php echo htmlspecialchars($relacionado['titulo']); ?>"
                                 class="related-cover">
                        <?php else: ?>
                            <div class="related-cover" style="background: #ddd; display: flex; align-items: center; justify-content: center; color: #666; font-size: 0.8rem;">
                                Sem Imagem
                            </div>
                        <?php endif; ?>
                        <div class="related-title"><?php echo htmlspecialchars($relacionado['titulo']); ?></div>
                        <div class="related-author"><?php echo htmlspecialchars($relacionado['autor']); ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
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
            const userProfile = document.querySelector('.user-profile');
            const userDropdown = document.querySelector('.user-dropdown');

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
            }

            // Keyboard navigation
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                }
            });
        }

        let pdfVisible = false;

        function togglePdfViewer() {
            const container = document.getElementById('pdfContainer');
            const viewer = document.getElementById('pdfViewer');
            const btn = document.getElementById('viewBtn');
            const loading = document.getElementById('pdfLoading');

            if (!pdfVisible) {
                container.style.display = 'block';
                loading.style.display = 'block';
                viewer.style.display = 'none';
                
                // Carregar PDF
                viewer.src = '<?php echo htmlspecialchars($livro['pdf']); ?>#toolbar=1';
                btn.textContent = 'Ocultar PDF';
                pdfVisible = true;
                
                // Scroll suave para o PDF
                container.scrollIntoView({ behavior: 'smooth' });
            } else {
                container.style.display = 'none';
                viewer.src = '';
                btn.textContent = 'Ver PDF';
                pdfVisible = false;
            }
        }

        function hidePdfLoading() {
            setTimeout(() => {
                const loading = document.getElementById('pdfLoading');
                const viewer = document.getElementById('pdfViewer');
                
                if (loading) loading.style.display = 'none';
                if (viewer) viewer.style.display = 'block';
            }, 500);
        }

        // Tratamento de erros
        document.addEventListener('DOMContentLoaded', function() {
            const viewer = document.getElementById('pdfViewer');
            if (viewer) {
                viewer.addEventListener('error', function() {
                    const loading = document.getElementById('pdfLoading');
                    if (loading) {
                        loading.innerHTML = `
                            <div style="color: #e74c3c;">
                                <h3>⚠️ Erro ao carregar PDF</h3>
                                <p>Não foi possível carregar o arquivo.</p>
                                <a href="download_book.php?id=<?php echo $livro['idliv']; ?>" class="btn btn-secondary">
                                    Tentar Download
                                </a>
                            </div>
                        `;
                    }
                });
            }
        });

        // Timeout para detectar problemas no carregamento
        setTimeout(() => {
            const loading = document.getElementById('pdfLoading');
            const viewer = document.getElementById('pdfViewer');
            
            if (loading && loading.style.display !== 'none' && pdfVisible) {
                loading.innerHTML = `
                    <div style="color: #f39c12;">
                        <h3>⏱️ Carregamento Lento</h3>
                        <p>O PDF está demorando para carregar...</p>
                        <a href="download_book.php?id=<?php echo $livro['idliv']; ?>" class="btn btn-secondary">
                            Fazer Download
                        </a>
                    </div>
                `;
            }
        }, 15000);
    </script>
</body>
</html>