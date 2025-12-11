<?php
require_once '../config.php';


if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];


function getUserPhotoPath($foto_perfil) {
    if (empty($foto_perfil)) {
        return 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff';
    }
    
 
    if (strpos($foto_perfil, 'http') === 0) {
        return $foto_perfil;
    }
    
   
    if (strpos($foto_perfil, 'uploads/') === 0) {
        return '../' . $foto_perfil;
    }
    
  
    return '../uploads/profiles/fotopadrao.jpg';
}


function getBookImagePath($imagem) {
    if (empty($imagem)) {
        return 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=300&h=250&fit=crop&auto=format';
    }
    
  
    if (strpos($imagem, 'http') === 0) {
        return $imagem;
    }
    

    if (strpos($imagem, 'uploads/') === 0 || strpos($imagem, 'images/') === 0) {
        return '../' . $imagem;
    }
    
   
    return '../uploads/books/' . $imagem;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_favorite') {
    header('Content-Type: application/json');
    
    $livro_id = filter_input(INPUT_POST, 'livro_id', FILTER_VALIDATE_INT);
    
    if (!$livro_id) {
        echo json_encode(['success' => false, 'message' => 'ID do livro inválido']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND livro_id = ?");
        $success = $stmt->execute([$usuario_id, $livro_id]);
        
        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Livro removido dos favoritos']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao remover favorito']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro no servidor']);
    }
    exit;
}


$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

try {
    $sql = "
        SELECT 
            l.idliv, l.titulo, l.autor, l.descricao, l.categoria, 
            l.ano, l.imagem, l.visualizacoes, l.downloads,
            f.data_favorito
        FROM favoritos f
        INNER JOIN livros l ON f.livro_id = l.idliv
        WHERE f.usuario_id = ? AND l.ativo = 1
    ";
    
    $params = [$usuario_id];
    
    if ($search) {
        $sql .= " AND (l.titulo LIKE ? OR l.autor LIKE ? OR l.categoria LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($category && $category !== 'all') {
        $sql .= " AND l.categoria = ?";
        $params[] = $category;
    }
    
    $sql .= " ORDER BY f.data_favorito DESC LIMIT 50";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $favoritos = $stmt->fetchAll();
    
   
    $stmt = $pdo->prepare("
        SELECT l.categoria, COUNT(*) as total 
        FROM favoritos f
        INNER JOIN livros l ON f.livro_id = l.idliv
        WHERE f.usuario_id = ? AND l.ativo = 1
        GROUP BY l.categoria 
        ORDER BY l.categoria
    ");
    $stmt->execute([$usuario_id]);
    $categorias = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $favoritos = [];
    $categorias = [];
    error_log("Erro ao buscar favoritos: " . $e->getMessage());
}

// Função para formatar data
function formatarDataFavorito($data) {
    $datetime = new DateTime($data);
    $now = new DateTime();
    $diff = $now->diff($datetime);
    
    if ($diff->days == 0) {
        return 'Hoje';
    } elseif ($diff->days == 1) {
        return 'Ontem';
    } elseif ($diff->days < 7) {
        return $diff->days . ' dias atrás';
    } else {
        return $datetime->format('d/m/Y');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Favoritos - Biblioteca Digital</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .favorite-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: var(--danger-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: var(--border-radius-sm);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            z-index: 10;
        }

        .remove-favorite-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            color: var(--danger-color);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: var(--transition);
            z-index: 10;
            backdrop-filter: blur(10px);
        }

        .remove-favorite-btn:hover {
            background: var(--danger-color);
            color: white;
            transform: scale(1.1);
        }

        .favorite-date {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 1rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
    </style>
</head>
<body>
   
    <header class="biblioteca-header">
        <div class="header-container">
        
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

        
            <nav class="main-navigation">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="../forum/index.php" class="nav-link">
                            <i class="fas fa-comments"></i>
                            <span>Comunidade</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="favorites.php" class="nav-link active">
                            <i class="fas fa-heart"></i>
                            <span>Favoritos</span>
                        </a>
                    </li>
                </ul>
            </nav>

        
            <div class="user-section">
             
                <div class="quick-search">
                    <form method="GET" class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder="Buscar nos favoritos..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <button class="search-btn" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

           
                <div class="user-menu">
                    <div class="user-profile logged-in">
                        <div class="user-info">
                            <span class="user-greeting">Olá,</span>
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span>
                        </div>
                        <div class="user-avatar-container">
                            <img src="<?php echo getUserPhotoPath($_SESSION['foto_perfil'] ?? null); ?>" 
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
                                <a href="profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i>
                                    Perfil
                                </a>
                                <a href="favorites.php" class="dropdown-item">
                                    <i class="fas fa-heart"></i>
                                    Favoritos
                                </a>
                                <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="../admin/painel.php" class="dropdown-item admin-only">
                                        <i class="fas fa-shield-alt"></i>
                                        Administração
                                    </a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="logout.php" class="dropdown-item logout">
                                    <i class="fas fa-sign-out-alt"></i>
                                    Sair
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

             
                <button class="mobile-menu-toggle">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </button>
            </div>
        </div>

 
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
                
               
                <div class="mobile-search">
                    <form method="GET" class="mobile-search-form">
                        <div class="mobile-search-wrapper">
                            <i class="fas fa-search mobile-search-icon"></i>
                            <input type="text" name="search" class="mobile-search-input" 
                                   placeholder="Buscar favoritos..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                            <button class="mobile-search-btn" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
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
                    <a href="favorites.php" class="mobile-nav-link active">
                        <i class="fas fa-heart"></i>
                        <span>Favoritos</span>
                    </a>
                </nav>

                <div class="mobile-user-section">
                    <div class="mobile-user-info">
                        <div class="mobile-avatar">
                            <img src="<?php echo getUserPhotoPath($_SESSION['foto_perfil'] ?? null); ?>" 
                                 alt="Avatar">
                        </div>
                        <div class="mobile-user-details">
                            <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                            <span><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Email não disponível'); ?></span>
                        </div>
                    </div>
                    
                    <div class="mobile-user-actions">
                        <a href="profile.php" class="mobile-action-btn">
                            <i class="fas fa-user"></i>
                            Perfil
                        </a>
                        <?php if (function_exists('isAdmin') && isAdmin()): ?>
                            <a href="../admin/painel.php" class="mobile-action-btn">
                                <i class="fas fa-shield-alt"></i>
                                Administração
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="mobile-action-btn logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Sair
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

  
    <div class="main-wrapper">
    
        <aside class="categories-sidebar">
            <div class="sidebar-header">
                <h2>
                    <i class="fas fa-heart"></i>
                    Meus Favoritos
                </h2>
            </div>
            
            <div class="categories-list">
                <a href="?<?php echo $search ? 'search=' . urlencode($search) : ''; ?>" 
                   class="category-item <?php echo (!$category || $category === 'all') ? 'active' : ''; ?>">
                    <span>Todas as Categorias</span>
                    <span class="category-count"><?php echo count($favoritos); ?></span>
                </a>
                
                <?php if (!empty($categorias)): ?>
                    <?php foreach ($categorias as $cat): ?>
                        <a href="?category=<?php echo urlencode($cat['categoria']) . ($search ? '&search=' . urlencode($search) : ''); ?>" 
                           class="category-item <?php echo $category === $cat['categoria'] ? 'active' : ''; ?>">
                            <span><?php echo htmlspecialchars($cat['categoria']); ?></span>
                            <span class="category-count"><?php echo $cat['total']; ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>

      
        <main class="content-area">
        
            <section class="acervo-header">
                <div class="acervo-header-content">
                    <div class="acervo-info">
                        <h1 class="acervo-title">
                            <i class="fas fa-heart"></i>
                            Meus Favoritos
                        </h1>
                        <p class="acervo-subtitle">Seus livros favoritos em um só lugar</p>
                        
                        <div class="acervo-stats">
                            <div class="stat-card">
                                <i class="fas fa-heart"></i>
                                <div class="stat-info">
                                    <span class="stat-number"><?php echo count($favoritos); ?></span>
                                    <span class="stat-label">Favoritos</span>
                                </div>
                            </div>
                            <div class="stat-card">
                                <i class="fas fa-layer-group"></i>
                                <div class="stat-info">
                                    <span class="stat-number"><?php echo count($categorias); ?></span>
                                    <span class="stat-label">Categorias</span>
                                </div>
                            </div>
                            <div class="stat-card">
                                <i class="fas fa-calendar-alt"></i>
                                <div class="stat-info">
                                    <span class="stat-number">
                                        <?php 
                                        if (!empty($favoritos)) {
                                            $ultimoFavorito = reset($favoritos);
                                            echo formatarDataFavorito($ultimoFavorito['data_favorito']);
                                        } else {
                                            echo 'Nenhum';
                                        }
                                        ?>
                                    </span>
                                    <span class="stat-label">Último Favorito</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="acervo-visual">
                        <div class="floating-books">
                            <div class="book-float book-1">
                                <i class="fas fa-heart"></i>
                            </div>
                            <div class="book-float book-2">
                                <i class="fas fa-bookmark"></i>
                            </div>
                            <div class="book-float book-3">
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

          
            <section class="advanced-filters">
                <div class="filters-header">
                    <div class="results-info">
                        <h3>
                            <?php if ($search || $category): ?>
                                Resultados da Busca
                            <?php else: ?>
                                Todos os Favoritos
                            <?php endif; ?>
                        </h3>
                        <p class="results-count">
                            <?php echo count($favoritos); ?> 
                            <?php echo count($favoritos) === 1 ? 'favorito encontrado' : 'favoritos encontrados'; ?>
                            <?php if ($search): ?>
                                para "<strong><?php echo htmlspecialchars($search); ?></strong>"
                            <?php endif; ?>
                            <?php if ($category && $category !== 'all'): ?>
                                na categoria "<strong><?php echo htmlspecialchars($category); ?></strong>"
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <div class="filters-controls">
                        <div class="view-toggle">
                            <button class="view-btn active" data-view="grid" title="Visualização em grade">
                                <i class="fas fa-th-large"></i>
                            </button>
                            <button class="view-btn" data-view="list" title="Visualização em lista">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                        
                        <?php if ($search || $category): ?>
                            <a href="favorites.php" class="clear-filters-btn">
                                <i class="fas fa-times"></i>
                                Limpar Filtros
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
             
                <?php if ($search || $category): ?>
                    <div class="active-filters">
                        <span class="filter-label">Filtros ativos:</span>
                        <?php if ($search): ?>
                            <span class="filter-tag">
                                <i class="fas fa-search"></i>
                                <?php echo htmlspecialchars($search); ?>
                                <a href="?<?php echo $category ? 'category=' . urlencode($category) : ''; ?>" class="remove-filter">
                                    <i class="fas fa-times"></i>
                                </a>
                            </span>
                        <?php endif; ?>
                        <?php if ($category && $category !== 'all'): ?>
                            <span class="filter-tag">
                                <i class="fas fa-tag"></i>
                                <?php echo htmlspecialchars($category); ?>
                                <a href="?<?php echo $search ? 'search=' . urlencode($search) : ''; ?>" class="remove-filter">
                                    <i class="fas fa-times"></i>
                                </a>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

           
            <?php if (empty($favoritos)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="far fa-heart"></i>
                    </div>
                    <h3 class="empty-title">
                        <?php if ($search || $category): ?>
                            Nenhum favorito encontrado
                        <?php else: ?>
                            Você ainda não tem favoritos
                        <?php endif; ?>
                    </h3>
                    <p class="empty-description">
                        <?php if ($search || $category): ?>
                            Não encontramos favoritos que correspondam aos seus critérios de busca. 
                            Tente usar palavras-chave diferentes ou explore outras categorias.
                        <?php else: ?>
                            Comece explorando nossa biblioteca e salvando os livros que mais lhe interessam. 
                            Use o ícone de coração nos livros para adicioná-los aos seus favoritos!
                        <?php endif; ?>
                    </p>
                    <div style="margin-top: 1.5rem;">
                        <?php if ($search || $category): ?>
                            <a href="favorites.php" class="btn btn-primary">
                                <i class="fas fa-heart"></i>
                                Ver Todos os Favoritos
                            </a>
                        <?php endif; ?>
                        <a href="../index.php" class="btn btn-secondary">
                            <i class="fas fa-books"></i>
                            Explorar Biblioteca
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="books-grid">
                    <?php foreach ($favoritos as $favorito): ?>
                        <article class="book-card">
                            <div class="book-image-container">
                                <img src="<?php echo getBookImagePath($favorito['imagem']); ?>" 
                                     alt="Capa do livro <?php echo htmlspecialchars($favorito['titulo']); ?>" 
                                     class="book-image"
                                     onerror="this.src='https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=300&h=250&fit=crop&auto=format'">
                                
                                <div class="favorite-badge">
                                    Favorito
                                </div>
                                
                                <button class="remove-favorite-btn" 
                                        onclick="removeFavorite(<?php echo $favorito['idliv']; ?>)"
                                        title="Remover dos favoritos"
                                        aria-label="Remover dos favoritos">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <div class="book-content">
                                <h3 class="book-title"><?php echo htmlspecialchars($favorito['titulo']); ?></h3>
                                
                                <p class="book-author">
                                    <i class="fas fa-user-edit"></i>
                                    <?php echo htmlspecialchars($favorito['autor']); ?>
                                </p>
                                
                                <?php if (!empty($favorito['descricao'])): ?>
                                    <p class="book-description">
                                        <?php echo htmlspecialchars($favorito['descricao']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="favorite-date">
                                    <i class="fas fa-heart"></i>
                                    Favoritado <?php echo formatarDataFavorito($favorito['data_favorito']); ?>
                                </div>
                                
                                <div class="book-meta">
                                    <?php if (!empty($favorito['visualizacoes'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-eye"></i>
                                            <span><?php echo number_format($favorito['visualizacoes']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($favorito['downloads'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-download"></i>
                                            <span><?php echo number_format($favorito['downloads']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($favorito['ano'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?php echo $favorito['ano']; ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="book-actions">
                                    <a href="../view_book.php?id=<?php echo $favorito['idliv']; ?>" 
                                       class="btn btn-primary" target="_blank"
                                       aria-label="Ler <?php echo htmlspecialchars($favorito['titulo']); ?> online">
                                        <i class="fas fa-book-reader"></i>
                                        Ler Online
                                    </a>
                                    <a href="../download_book.php?id=<?php echo $favorito['idliv']; ?>" 
                                       class="btn btn-secondary"
                                       aria-label="Baixar <?php echo htmlspecialchars($favorito['titulo']); ?>">
                                        <i class="fas fa-download"></i>
                                        Download
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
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

        
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                }
            });

          
            updateActiveNavigation();
        }

        function updateActiveNavigation() {
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-link, .mobile-nav-link');
            
            navLinks.forEach(link => {
                link.classList.remove('active');
                
                const linkPath = new URL(link.href).pathname;
                if (currentPath.includes('favorites')) {
                    if (linkPath.includes('favorites')) {
                        link.classList.add('active');
                    }
                }
            });
        }

        async function removeFavorite(livroId) {
            if (!confirm('Tem certeza que deseja remover este livro dos favoritos?')) {
                return;
            }

            const button = document.querySelector(`[onclick="removeFavorite(${livroId})"]`);
            const card = button.closest('.book-card');
            
           
            button.style.opacity = '0.5';
            button.style.pointerEvents = 'none';
            card.style.opacity = '0.7';

            try {
                const response = await fetch('favorites.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `action=remove_favorite&livro_id=${livroId}`
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const data = await response.json();
                
                if (data.success) {
                   
                    card.style.transform = 'scale(0.8)';
                    card.style.opacity = '0';
                    
                    setTimeout(() => {
                        card.remove();
                        updateFavoritesCount();
                        
                        
                        const remainingCards = document.querySelectorAll('.book-card');
                        if (remainingCards.length === 0) {
                            location.reload(); 
                        }
                    }, 300);
                    
                    showNotification('Livro removido dos favoritos', 'info');
                } else {
                    throw new Error(data.message || 'Erro ao remover favorito');
                }
            } catch (error) {
                console.error('Erro:', error);
                
                
                button.style.opacity = '1';
                button.style.pointerEvents = 'auto';
                card.style.opacity = '1';
                
                showNotification('Erro ao remover favorito. Tente novamente.', 'error');
            }
        }

        function updateFavoritesCount() {
            const remainingCards = document.querySelectorAll('.book-card').length - 1;
            const countElement = document.querySelector('.stat-number');
            const resultsInfo = document.querySelector('.results-count');
            
            if (countElement) {
                countElement.textContent = remainingCards;
            }
            
            if (resultsInfo) {
                const text = remainingCards === 1 ? 'favorito encontrado' : 'favoritos encontrados';
                resultsInfo.textContent = `${remainingCards} ${text}`;
            }
        }

        function showNotification(message, type = 'info', duration = 4000) {
            
            const existing = document.querySelector('.notification');
            existing?.remove();

            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${getNotificationIcon(type)}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, duration);
        }

        function getNotificationIcon(type) {
            const icons = {
                success: 'check-circle',
                error: 'exclamation-triangle',
                info: 'info-circle',
                warning: 'exclamation-circle'
            };
            return icons[type] || 'bell';
        }

        console.log('Página de favoritos inicializada com sucesso!');
    </script>
</body>
</html>