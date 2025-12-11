<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fórum - Sistema Completo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #1abc9c;
            --success-color: #27ae60;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --light-bg: #ecf0f1;
            --card-shadow: 0 4px 20px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            --border-radius: 12px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 0;
            box-shadow: var(--card-shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-color);
            text-decoration: none;
        }

        .nav-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .user-menu {
            position: relative;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            border: 3px solid var(--accent-color);
            object-fit: cover;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            min-width: 200px;
            z-index: 1000;
            display: none;
            margin-top: 5px;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-item {
            padding: 12px 16px;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            transition: var(--transition);
            text-decoration: none;
            color: var(--primary-color);
            display: block;
        }

        .dropdown-item:hover {
            background: rgba(26, 188, 156, 0.1);
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(45deg, var(--accent-color), var(--success-color));
            color: white;
        }

        .btn-secondary {
            background: rgba(108, 117, 125, 0.1);
            color: #6c757d;
            border: 2px solid #6c757d;
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page {
            display: none;
        }

        .page.active {
            display: block;
        }

        .forum-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            position: relative;
        }

        .forum-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .topic {
            border-left: 4px solid var(--accent-color);
        }

        .comment {
            border-left: 4px solid var(--secondary-color);
            margin-left: 2rem;
        }

        .pinned {
            border-left-color: var(--warning-color);
            background: rgba(255, 215, 0, 0.05);
        }

        .pinned::before {
            content: "📌 FIXADO";
            position: absolute;
            top: -10px;
            right: 10px;
            background: var(--warning-color);
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .post-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .post-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }

        .avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--accent-color), var(--success-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.1rem;
            object-fit: cover;
        }

        .post-meta {
            display: flex;
            flex-direction: column;
        }

        .username {
            font-weight: bold;
            color: var(--primary-color);
        }

        .timestamp {
            color: #666;
            font-size: 0.85rem;
        }

        .admin-menu {
            position: relative;
        }

        .menu-dots {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            padding: 8px;
            border-radius: 50%;
            transition: var(--transition);
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .menu-dots:hover {
            background: rgba(0, 0, 0, 0.1);
            color: var(--primary-color);
        }

        .admin-dropdown {
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            min-width: 150px;
            z-index: 1000;
            display: none;
            margin-top: 5px;
        }

        .admin-dropdown.show {
            display: block;
        }

        .admin-dropdown-item {
            padding: 10px 15px;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            transition: var(--transition);
            font-size: 0.9rem;
            color: var(--primary-color);
        }

        .admin-dropdown-item:hover {
            background: rgba(26, 188, 156, 0.1);
        }

        .admin-dropdown-item.danger:hover {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }

        .post-content {
            margin-bottom: 1rem;
            line-height: 1.6;
            color: #333;
        }

        .post-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .action-btn {
            background: none;
            border: 1px solid #ddd;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.85rem;
        }

        .action-btn:hover {
            background: rgba(26, 188, 156, 0.1);
            border-color: var(--accent-color);
            color: var(--accent-color);
            transform: translateY(-1px);
        }

        .profile-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--accent-color);
        }

        .profile-info h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .profile-stats {
            display: flex;
            gap: 2rem;
            margin-top: 1rem;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--accent-color);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        .image-upload {
            position: relative;
            display: inline-block;
        }

        .upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .favorite-item {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .favorite-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .favorite-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            background: linear-gradient(45deg, var(--accent-color), var(--success-color));
        }

        .favorite-content {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--primary-color);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 2000;
        }

        .modal-content {
            background: white;
            max-width: 500px;
            margin: 50px auto;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .modal-header {
            background: var(--primary-color);
            color: white;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
        }

        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: var(--transition);
            width: 35px;
            height: 35px;
        }

        .close-modal:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .modal-body {
            padding: 2rem;
        }

        .search-bar {
            background: white;
            padding: 1rem 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .search-input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 1rem;
            padding: 0.5rem;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #666;
        }

        .empty-state h3 {
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .profile-stats {
                justify-content: center;
            }

            .post-header {
                flex-direction: column;
                gap: 1rem;
            }

            .admin-menu {
                align-self: flex-start;
            }

            .favorites-grid {
                grid-template-columns: 1fr;
            }

            .search-bar {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="#" class="logo">📚 Biblioteca Online</a>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="showPage('forum')">Fórum</button>
                <div class="user-menu">
                    <img src="https://api.dicebear.com/7.x/avatars/svg?seed=admin" alt="Avatar" class="user-avatar" onclick="toggleUserMenu()">
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="#" class="dropdown-item" onclick="showPage('profile')">Meu Perfil</a>
                        <a href="#" class="dropdown-item" onclick="showPage('favorites')">Favoritos</a>
                        <a href="#" class="dropdown-item">Configurações</a>
                        <a href="#" class="dropdown-item">Sair</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Página do Fórum -->
        <div id="forum" class="page active">
            <div class="search-bar">
                <input type="text" class="search-input" placeholder="Buscar tópicos e comentários..." id="forumSearch">
                <button class="btn btn-primary">🔍</button>
                <button class="btn btn-primary" onclick="openNewTopicModal()">+ Novo Tópico</button>
            </div>

            <!-- Tópicos -->
            <div class="forum-card topic pinned">
                <div class="post-header">
                    <div class="post-info">
                        <img src="https://api.dicebear.com/7.x/avatars/svg?seed=user1" alt="Avatar" class="avatar">
                        <div class="post-meta">
                            <div class="username">João Silva</div>
                            <div class="timestamp">2 horas atrás</div>
                        </div>
                    </div>
                    <div class="admin-menu" data-admin="true">
                        <button class="menu-dots" onclick="toggleAdminMenu(this)">⋯</button>
                        <div class="admin-dropdown">
                            <button class="admin-dropdown-item" onclick="pinPost(this)">📌 Fixar</button>
                            <button class="admin-dropdown-item danger" onclick="deletePost(this)">🗑️ Excluir</button>
                            <button class="admin-dropdown-item danger" onclick="banUser(this)">🚫 Banir Usuário</button>
                        </div>
                    </div>
                </div>
                <div class="post-content">
                    <h3>Discussão sobre "Dom Casmurro" de Machado de Assis</h3>
                    <p>Quem mais ficou intrigado com o final ambíguo? Capitu traiu ou não traiu Bentinho? Vamos debater!</p>
                </div>
                <div class="post-actions">
                    <button class="action-btn" onclick="toggleComments(this)">💬 15 respostas</button>
                    <button class="action-btn">👍 12 curtidas</button>
                    <button class="action-btn">📤 Compartilhar</button>
                </div>
            </div>

            <!-- Comentários -->
            <div class="forum-card comment" style="display: none;">
                <div class="post-header">
                    <div class="post-info">
                        <img src="https://api.dicebear.com/7.x/avatars/svg?seed=user2" alt="Avatar" class="avatar">
                        <div class="post-meta">
                            <div class="username">Maria Santos</div>
                            <div class="timestamp">1 hora atrás</div>
                        </div>
                    </div>
                    <div class="admin-menu" data-admin="true">
                        <button class="menu-dots" onclick="toggleAdminMenu(this)">⋯</button>
                        <div class="admin-dropdown">
                            <button class="admin-dropdown-item danger" onclick="deletePost(this)">🗑️ Excluir</button>
                            <button class="admin-dropdown-item danger" onclick="banUser(this)">🚫 Banir Usuário</button>
                        </div>
                    </div>
                </div>
                <div class="post-content">
                    <p>Na minha opinião, Machado de Assis deixou propositalmente ambíguo para que cada leitor tire suas próprias conclusões. A genialidade está justamente nessa incerteza!</p>
                </div>
                <div class="post-actions">
                    <button class="action-btn">👍 8 curtidas</button>
                    <button class="action-btn">↩️ Responder</button>
                </div>
            </div>

            <!-- Mais tópicos -->
            <div class="forum-card topic">
                <div class="post-header">
                    <div class="post-info">
                        <img src="https://api.dicebear.com/7.x/avatars/svg?seed=user3" alt="Avatar" class="avatar">
                        <div class="post-meta">
                            <div class="username">Carlos Oliveira</div>
                            <div class="timestamp">3 horas atrás</div>
                        </div>
                    </div>
                    <div class="admin-menu" data-admin="true">
                        <button class="menu-dots" onclick="toggleAdminMenu(this)">⋯</button>
                        <div class="admin-dropdown">
                            <button class="admin-dropdown-item" onclick="pinPost(this)">📌 Fixar</button>
                            <button class="admin-dropdown-item danger" onclick="deletePost(this)">🗑️ Excluir</button>
                            <button class="admin-dropdown-item danger" onclick="banUser(this)">🚫 Banir Usuário</button>
                        </div>
                    </div>
                </div>
                <div class="post-content">
                    <h3>Recomendações de Ficção Científica</h3>
                    <p>Pessoal, preciso de indicações de bons livros de ficção científica para ler neste mês. O que vocês recomendam?</p>
                </div>
                <div class="post-actions">
                    <button class="action-btn" onclick="toggleComments(this)">💬 8 respostas</button>
                    <button class="action-btn">👍 5 curtidas</button>
                    <button class="action-btn">📤 Compartilhar</button>
                </div>
            </div>
        </div>

        <!-- Página de Perfil -->
        <div id="profile" class="page">
            <div class="profile-section">
                <div class="profile-header">
                    <div class="image-upload">
                        <img src="https://api.dicebear.com/7.x/avatars/svg?seed=admin" alt="Foto de Perfil" class="profile-avatar" id="profileImage">
                        <button class="upload-btn" onclick="changeProfileImage()">📷</button>
                        <input type="file" id="imageUpload" accept="image/*" style="display: none;" onchange="handleImageUpload(this)">
                    </div>
                    <div class="profile-info">
                        <h2>Nicolas Clayton</h2>
                        <p style="color: #666;">nicolasclaytonparpinelli@gmail.com</p>
                        <p style="color: var(--accent-color); font-weight: bold;">👑 Administrador</p>
                        <div class="profile-stats">
                            <div class="stat-item">
                                <div class="stat-number">15</div>
                                <div class="stat-label">Tópicos</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">47</div>
                                <div class="stat-label">Comentários</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">23</div>
                                <div class="stat-label">Favoritos</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div class="form-group">
                        <label for="profileName">Nome Completo</label>
                        <input type="text" class="form-control" id="profileName" value="Nicolas Clayton">
                    </div>
                    <div class="form-group">
                        <label for="profileEmail">Email</label>
                        <input type="email" class="form-control" id="profileEmail" value="nicolasclaytonparpinelli@gmail.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="profileBio">Biografia</label>
                    <textarea class="form-control" id="profileBio" rows="4" placeholder="Conte um pouco sobre você...">Apaixonado por literatura clássica e ficção científica. Administrador da biblioteca online e entusiasta de discussões literárias.</textarea>
                </div>

                <button class="btn btn-primary">💾 Salvar Alterações</button>
            </div>

            <!-- Atividade Recente -->
            <div class="profile-section">
                <h3 style="margin-bottom: 1.5rem; color: var(--primary-color);">📊 Atividade Recente</h3>
                
                <div class="forum-card topic" style="margin-bottom: 1rem;">
                    <div class="post-header">
                        <div class="post-info">
                            <div class="avatar">N</div>
                            <div class="post-meta">
                                <div class="username">Você</div>
                                <div class="timestamp">Há 2 horas</div>
                            </div>
                        </div>
                    </div>
                    <div class="post-content">
                        <h4>Discussão sobre "Dom Casmurro" de Machado de Assis</h4>
                        <p>Criou um novo tópico para discussão</p>
                    </div>
                </div>

                <div class="forum-card comment" style="margin-bottom: 1rem;">
                    <div class="post-header">
                        <div class="post-info">
                            <div class="avatar">N</div>
                            <div class="post-meta">
                                <div class="username">Você</div>
                                <div class="timestamp">Há 5 horas</div>
                            </div>
                        </div>
                    </div>
                    <div class="post-content">
                        <p>Comentou em "Recomendações de Ficção Científica"</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Página de Favoritos -->
        <div id="favorites" class="page">
            <div class="profile-section">
                <h2 style="margin-bottom: 2rem; color: var(--primary-color);">⭐ Meus Favoritos</h2>
                
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Buscar nos favoritos..." id="favoritesSearch">
                    <button class="btn btn-primary">🔍</button>
                    <select class="form-control" style="max-width: 200px;">
                        <option>Todas as categorias</option>
                        <option>Romance</option>
                        <option>Ficção Científica</option>
                        <option>Clássicos</option>
                    </select>
                </div>

                <div class="favorites-grid">
                    <div class="favorite-item">
                        <img src="https://picsum.photos/300/200?random=1" alt="Livro" class="favorite-image">
                        <div class="favorite-content">
                            <h4 style="margin-bottom: 0.5rem;">Dom Casmurro</h4>
                            <p style="color: #666; margin-bottom: 1rem;">Machado de Assis</p>
                            <div style="display: flex; gap: 0.5rem;">
                                <button class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.8rem;">📖 Ler</button>
                                <button class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.8rem;" onclick="removeFavorite(this)">❤️</button>
                            </div>
                        </div>
                    </div>

                    <div class="favorite-item">
                        <img src="https://picsum.photos/300/200?random=2" alt="Livro" class="favorite-image">
                        <div class="favorite-content">
                            <h4 style="margin-bottom: 0.5rem;">1984</h4>
                            <p style="color: #666; margin-bottom: 1rem;">George Orwell</p>
                            <div style="display: flex; gap: 0.5rem;">
                                <button class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.8rem;">📖 Ler</button>
                                <button class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.8rem;" onclick="removeFavorite(this)">❤️</button>
                            </div>
                        </div>
                    </div>

                    <div class="favorite-item">
                        <img src="https://picsum.photos/300/200?random=3" alt="Livro" class="favorite-image">
                        <div class="favorite-content">
                            <h4 style="margin-bottom: 0.5rem;">O Cortiço</h4>
                            <p style="color: #666; margin-bottom: 1rem;">Aluísio Azevedo</p>
                            <div style="display: flex; gap: 0.5rem;">
                                <button class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.8rem;">📖 Ler</button>
                                <button class="btn btn-danger" style="padding: 0.5rem 1