<?php
require_once 'config.php';


    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1");
    $stmt->execute();
    $total_usuarios = $stmt->fetchColumn();


$status_message = '';
if (isset($_GET['status'])) {
    switch ($_GET['status']) {
        case 'success':
            $status_message = '<div class="notification success">Livro cadastrado com sucesso!</div>';
            break;
        case 'login_success':
            $status_message = '<div class="notification success">Login realizado com sucesso!</div>';
            break;
        case 'logout':
            $status_message = '<div class="notification success">Logout realizado com sucesso!</div>';
            break;
        case 'register_success':
            $status_message = '<div class="notification success">Cadastro realizado com sucesso!</div>';
            break;
        case 'favorite_added':
            $status_message = '<div class="notification success">Livro adicionado aos favoritos!</div>';
            break;
        case 'favorite_removed':
            $status_message = '<div class="notification info">Livro removido dos favoritos!</div>';
            break;
    }
}


$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

try {
    $sql = "SELECT * FROM livros WHERE ativo = 1";
    $params = [];

    if ($search) {
        $sql .= " AND (titulo LIKE ? OR autor LIKE ? OR categoria LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($category && $category !== 'all') {
        $sql .= " AND categoria = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY data_cadastro DESC LIMIT 50";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $livros = $stmt->fetchAll();

  
    $stmt = $pdo->prepare("
        SELECT categoria, COUNT(*) as total 
        FROM livros 
        WHERE ativo = 1 
        GROUP BY categoria 
        ORDER BY categoria
    ");
    $stmt->execute();
    $categorias = $stmt->fetchAll();

} catch (PDOException $e) {
    $livros = [];
    $categorias = [];
    error_log("Erro na consulta do banco: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca Digital - Acervo Online Completo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="biblioteca-header">
        <div class="header-container">
         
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

           
            <div class="user-section">
          
                <div class="quick-search">
                    <form method="GET" class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder="Buscar por título, autor..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <button class="search-btn" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

              
                <div class="user-menu">
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                     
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
                
                <!-- Busca Mobile -->
                <div class="mobile-search">
                    <form method="GET" class="mobile-search-form">
                        <div class="mobile-search-wrapper">
                            <i class="fas fa-search mobile-search-icon"></i>
                            <input type="text" name="search" class="mobile-search-input" 
                                   placeholder="Buscar livros..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                            <button class="mobile-search-btn" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
                <nav class="mobile-navigation">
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

    <!-- Notificação -->
    <?php if ($status_message): ?>
        <?php echo $status_message; ?>
    <?php endif; ?>

    <!-- Layout Principal -->
    <div class="main-wrapper">
        <!-- Sidebar de Categorias -->
        <aside class="categories-sidebar">
            <div class="sidebar-header">
                <h2>
                    <i class="fas fa-layer-group"></i>
                    Categorias
                </h2>
            </div>
            
            <div class="categories-list">
                <a href="?<?php echo $search ? 'search=' . urlencode($search) : ''; ?>" 
                   class="category-item <?php echo (!$category || $category === 'all') ? 'active' : ''; ?>">
                    <span>Todas as Categorias</span>
                    <span class="category-count"><?php echo count($livros); ?></span>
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

        <!-- Área de Conteúdo -->
        <main class="content-area">
            <!-- Header do Acervo -->
            <section class="acervo-header">
                <div class="acervo-header-content">
                    <div class="acervo-info">
                        <h1 class="acervo-title">
                            <i class="fas fa-books"></i>
                            Biblioteca Digital
                        </h1>
                        <p class="acervo-subtitle">Explore nossa coleção completa de livros digitais</p>
                        
                        <div class="acervo-stats">
                            <div class="stat-card">
                                <i class="fas fa-book"></i>
                                <div class="stat-info">
                                    <span class="stat-number"><?php echo count($livros); ?></span>
                                    <span class="stat-label">Livros</span>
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
                                <i class="fas fa-users"></i>
                                <div class="stat-info">
                                    <span class="stat-number"><?php echo number_format($total_usuarios); ?></span>
                                    <span class="stat-label">Leitores</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="acervo-visual">
                        <div class="floating-books">
                            <div class="book-float book-1">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="book-float book-2">
                                <i class="fas fa-book-open"></i>
                            </div>
                            <div class="book-float book-3">
                                <i class="fas fa-bookmark"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Filtros Avançados -->
            <section class="advanced-filters">
                <div class="filters-header">
                    <div class="results-info">
                        <h3>
                            <?php if ($search || $category): ?>
                                Resultados da Busca
                            <?php else: ?>
                                Todos os Livros
                            <?php endif; ?>
                        </h3>
                        <p class="results-count">
                            <?php echo count($livros); ?> 
                            <?php echo count($livros) === 1 ? 'livro encontrado' : 'livros encontrados'; ?>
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
                        
                        <select class="sort-select" onchange="handleSort(this.value)">
                            <option value="recent">Mais Recentes</option>
                            <option value="title">Título A-Z</option>
                            <option value="author">Autor A-Z</option>
                            <option value="popular">Mais Populares</option>
                            <option value="downloads">Mais Baixados</option>
                        </select>
                        
                        <?php if ($search || $category): ?>
                            <a href="index.php" class="clear-filters-btn">
                                <i class="fas fa-times"></i>
                                Limpar Filtros
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Tags de Filtros Ativos -->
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

            <!-- Grid de Livros -->
            <?php if (empty($livros)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3 class="empty-title">Nenhum livro encontrado</h3>
                    <p class="empty-description">
                        <?php if ($search || $category): ?>
                            Não encontramos livros que correspondam aos seus critérios de busca. 
                            Tente usar palavras-chave diferentes ou explore outras categorias.
                        <?php else: ?>
                            O acervo está sendo atualizado. Em breve teremos novos títulos disponíveis.
                        <?php endif; ?>
                    </p>
                    <div style="margin-top: 1.5rem;">
                        <?php if ($search || $category): ?>
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left"></i>
                                Ver Todos os Livros
                            </a>
                        <?php endif; ?>
                        <a href="forum/index.php" class="btn btn-secondary">
                            <i class="fas fa-comments"></i>
                            Participar da Comunidade
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="books-grid">
                    <?php foreach ($livros as $livro): ?>
                        <article class="book-card">
                            <div class="book-image-container">
                                <img src="<?php echo htmlspecialchars($livro['imagem'] ?: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=300&h=250&fit=crop&auto=format'); ?>" 
                                     alt="Capa do livro <?php echo htmlspecialchars($livro['titulo']); ?>" 
                                     class="book-image"
                                     onerror="this.src='https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=300&h=250&fit=crop&auto=format'">
                                
                                <div class="book-category-badge">
                                    <?php echo htmlspecialchars($livro['categoria']); ?>
                                </div>
                                
                                <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                                    <button class="favorite-btn <?php echo function_exists('isFavorite') && isFavorite($livro['idliv']) ? 'active' : ''; ?>" 
                                            onclick="toggleFavorite(<?php echo $livro['idliv']; ?>)"
                                            title="<?php echo function_exists('isFavorite') && isFavorite($livro['idliv']) ? 'Remover dos favoritos' : 'Adicionar aos favoritos'; ?>"
                                            aria-label="Favoritar livro">
                                        <i class="<?php echo function_exists('isFavorite') && isFavorite($livro['idliv']) ? 'fas fa-heart' : 'far fa-heart'; ?>"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="book-content">
                                <h3 class="book-title"><?php echo htmlspecialchars($livro['titulo']); ?></h3>
                                
                                <p class="book-author">
                                    <i class="fas fa-user-edit"></i>
                                    <?php echo htmlspecialchars($livro['autor']); ?>
                                </p>
                                
                                <?php if (!empty($livro['descricao'])): ?>
                                    <p class="book-description">
                                        <?php echo htmlspecialchars($livro['descricao']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="book-meta">
                                    <?php if (!empty($livro['visualizacoes'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-eye"></i>
                                            <span><?php echo number_format($livro['visualizacoes']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($livro['downloads'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-download"></i>
                                            <span><?php echo number_format($livro['downloads']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($livro['ano'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?php echo $livro['ano']; ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="book-actions">
                                    <a href="view_book.php?id=<?php echo $livro['idliv']; ?>" 
                                       class="btn btn-primary" target="_blank"
                                       aria-label="Ler <?php echo htmlspecialchars($livro['titulo']); ?> online">
                                        <i class="fas fa-book-reader"></i>
                                        Ler Online
                                    </a>
                                    <a href="download_book.php?id=<?php echo $livro['idliv']; ?>" 
                                       class="btn btn-secondary"
                                       aria-label="Baixar <?php echo htmlspecialchars($livro['titulo']); ?>">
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

    <!-- FAB para adicionar livro -->
    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
        <button class="fab" onclick="openAddBookModal()" 
                title="Adicionar novo livro ao acervo"
                aria-label="Adicionar livro">
            <i class="fas fa-plus"></i>
        </button>
    <?php endif; ?>

    <!-- Modal de Cadastro -->
    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
    <div id="addBookModal" class="modal" role="dialog" aria-labelledby="modal-title" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modal-title" class="modal-title">
                    <i class="fas fa-plus-circle"></i>
                    Adicionar Novo Livro
                </h2>
                <button class="close-btn" onclick="closeAddBookModal()" 
                        aria-label="Fechar modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-body">
                <form id="addBookForm" action="process_book.php" method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bookTitle" class="form-label">
                                <i class="fas fa-book"></i> Título do Livro *
                            </label>
                            <input type="text" id="bookTitle" name="titulo" 
                                   class="form-control" placeholder="Digite o título" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="bookAuthor" class="form-label">
                                <i class="fas fa-user-edit"></i> Autor *
                            </label>
                            <input type="text" id="bookAuthor" name="autor" 
                                   class="form-control" placeholder="Nome do autor" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="bookCategory" class="form-label">
                                <i class="fas fa-tags"></i> Categoria *
                            </label>
                            <select id="bookCategory" name="categoria" class="form-control" required>
                                <option value="">Selecione uma categoria</option>
                                <option value="Literatura">Literatura</option>
                                <option value="Ficção">Ficção</option>
                                <option value="Romance">Romance</option>
                                <option value="Mistério">Mistério</option>
                                <option value="Biografia">Biografia</option>
                                <option value="História">História</option>
                                <option value="Ciência">Ciência</option>
                                <option value="Tecnologia">Tecnologia</option>
                                <option value="Filosofia">Filosofia</option>
                                <option value="Autoajuda">Autoajuda</option>
                                <option value="Negócios">Negócios</option>
                                <option value="Educação">Educação</option>
                                <option value="Arte">Arte</option>
                                <option value="Culinária">Culinária</option>
                                <option value="Saúde">Saúde</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="bookYear" class="form-label">
                                <i class="fas fa-calendar-alt"></i> Ano de Publicação
                            </label>
                            <input type="number" id="bookYear" name="ano" 
                                   class="form-control" min="1000" max="2024" placeholder="2024">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="bookDescription" class="form-label">
                            <i class="fas fa-align-left"></i> Descrição
                        </label>
                        <textarea id="bookDescription" name="descricao" 
                                  class="form-control" rows="4" 
                                  placeholder="Descreva brevemente o conteúdo do livro..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="bookEditora" class="form-label">
                            <i class="fas fa-building"></i> Editora
                        </label>
                        <input type="text" id="bookEditora" name="editora" 
                               class="form-control" placeholder="Nome da editora">
                    </div>
                    
                    <div class="form-group">
                        <label for="bookISBN" class="form-label">
                            <i class="fas fa-barcode"></i> ISBN
                        </label>
                        <input type="text" id="bookISBN" name="isbn" 
                               class="form-control" placeholder="978-85-123-4567-8">
                    </div>
                    
                    <div class="form-group">
                        <label for="bookCover" class="form-label">
                            <i class="fas fa-image"></i> Capa do Livro
                        </label>
                        <div class="file-upload">
                            <input type="file" id="bookCover" name="capa" accept="image/*">
                            <div>
                                <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.6;"></i>
                                <p>Clique ou arraste uma imagem aqui</p>
                                <small>JPG, PNG ou GIF até 5MB</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="bookPDF" class="form-label">
                            <i class="fas fa-file-pdf"></i> Arquivo PDF *
                        </label>
                        <div class="file-upload">
                            <input type="file" id="bookPDF" name="pdf" accept=".pdf" required>
                            <div>
                                <i class="fas fa-file-pdf" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.6;"></i>
                                <p>Clique ou arraste o arquivo PDF aqui</p>
                                <small>Apenas PDF até 50MB</small>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1rem;">
                        <i class="fas fa-save"></i>
                        Adicionar ao Acervo
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        'use strict';

        document.addEventListener('DOMContentLoaded', function() {
            initializeHeader();
            initializeModal();
            initializeFileUploads();
            initializeNotifications();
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
                    closeAddBookModal();
                }
            });

            // Update active navigation
            updateActiveNavigation();
        }

        function updateActiveNavigation() {
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.nav-link, .mobile-nav-link');
            
            navLinks.forEach(link => {
                link.classList.remove('active');
                
                const linkPath = new URL(link.href).pathname;
                if (currentPath === linkPath || 
                    (currentPath === '/' && linkPath.includes('index.php')) ||
                    (currentPath.includes('forum') && linkPath.includes('forum')) ||
                    (currentPath.includes('favorites') && linkPath.includes('favorites'))) {
                    link.classList.add('active');
                }
            });
        }

        function initializeModal() {
            const modal = document.getElementById('addBookModal');
            
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeAddBookModal();
                });
            }
        }

        function openAddBookModal() {
            const modal = document.getElementById('addBookModal');
            if (modal) {
                modal.style.display = 'block';
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                
                setTimeout(() => {
                    const firstInput = modal.querySelector('input[type="text"]');
                    firstInput?.focus();
                }, 100);
            }
        }

        function closeAddBookModal() {
            const modal = document.getElementById('addBookModal');
            if (modal) {
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
                
                const form = modal.querySelector('form');
                form?.reset();
                resetFileUploads();
            }
        }

        function initializeFileUploads() {
            const capaInput = document.getElementById('bookCover');
            const pdfInput = document.getElementById('bookPDF');

            if (capaInput) {
                capaInput.addEventListener('change', function() {
                    handleFileUpload(this, 'image', 5);
                });
            }

            if (pdfInput) {
                pdfInput.addEventListener('change', function() {
                    handleFileUpload(this, 'pdf', 50);
                });
            }
        }

        function handleFileUpload(input, type, maxSizeMB) {
            const file = input.files[0];
            const uploadDiv = input.closest('.file-upload');
            const contentDiv = uploadDiv.querySelector('div');
            
            if (!file) return;

            // Validar tamanho
            if (file.size > maxSizeMB * 1024 * 1024) {
                showNotification(`Arquivo muito grande. Máximo ${maxSizeMB}MB.`, 'error');
                input.value = '';
                return;
            }

            // Validar tipo
            const isValidType = type === 'image' ? 
                file.type.startsWith('image/') : 
                file.type === 'application/pdf';
                
            if (!isValidType) {
                showNotification(`Tipo de arquivo inválido. Selecione um ${type === 'image' ? 'arquivo de imagem' : 'PDF'}.`, 'error');
                input.value = '';
                return;
            }

            // Atualizar UI
            contentDiv.innerHTML = `
                <i class="fas fa-check-circle" style="font-size: 2rem; margin-bottom: 1rem; color: var(--success-color);"></i>
                <p style="color: var(--success-color); font-weight: 600;">${file.name}</p>
                <small>${formatFileSize(file.size)} - Upload pronto</small>
            `;
            
            uploadDiv.style.borderColor = 'var(--success-color)';
            uploadDiv.style.backgroundColor = 'rgba(39, 174, 96, 0.05)';
        }

        function resetFileUploads() {
            const uploads = document.querySelectorAll('.file-upload');
            uploads.forEach(upload => {
                const input = upload.querySelector('input');
                const isImage = input.accept.includes('image');
                
                upload.style.borderColor = '';
                upload.style.backgroundColor = '';
                
                const contentDiv = upload.querySelector('div');
                contentDiv.innerHTML = `
                    <i class="fas fa-${isImage ? 'cloud-upload-alt' : 'file-pdf'}" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.6;"></i>
                    <p>Clique ou arraste ${isImage ? 'uma imagem' : 'o arquivo PDF'} aqui</p>
                    <small>${isImage ? 'JPG, PNG ou GIF até 5MB' : 'Apenas PDF até 50MB'}</small>
                `;
            });
        }

        async function toggleFavorite(livroId) {
            if (!livroId) return;

            try {
                const response = await fetch('toggle_favorite.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ livro_id: livroId })
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const data = await response.json();
                
                if (data.success) {
                    const btn = document.querySelector(`[onclick="toggleFavorite(${livroId})"]`);
                    const icon = btn?.querySelector('i');
                    
                    if (btn && icon) {
                        if (data.action === 'added') {
                            btn.classList.add('active');
                            icon.className = 'fas fa-heart';
                            btn.title = 'Remover dos favoritos';
                            showNotification('Livro favoritado!', 'success');
                        } else {
                            btn.classList.remove('active');
                            icon.className = 'far fa-heart';
                            btn.title = 'Adicionar aos favoritos';
                            showNotification('Removido dos favoritos', 'info');
                        }
                    }
                } else {
                    showNotification(data.message || 'Erro ao favoritar', 'error');
                }
            } catch (error) {
                console.error('Erro:', error);
                showNotification('Erro de conexão', 'error');
            }
        }

        function handleSort(value) {
            const url = new URL(window.location);
            url.searchParams.set('sort', value);
            window.location.href = url.toString();
        }

        function showNotification(message, type = 'info', duration = 4000) {
            // Remove existing notification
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

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function initializeNotifications() {
            const notifications = document.querySelectorAll('.notification');
            notifications.forEach(notification => {
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }, 5000);
            });
        }

        console.log('Biblioteca Digital inicializada com sucesso!');
    </script>
</body>
</html>