<?php
require_once '../config.php';

// Verificar se usuário está logado
requireLogin();

$user_id = $_SESSION['usuario_id'];
$success_message = '';
$error_message = '';

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {
            case 'update_profile':
                $nome = sanitize($_POST['nome']);
                $email = sanitize($_POST['email']);
                
                if (empty($nome) || empty($email)) {
                    throw new Exception('Nome e email são obrigatórios.');
                }
                
                if (!isValidEmail($email)) {
                    throw new Exception('Email inválido.');
                }
                
                // Verificar se email já existe (exceto o próprio usuário)
                $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                if ($stmt->fetch()) {
                    throw new Exception('Este email já está em uso por outro usuário.');
                }
                
                // Atualizar dados
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ? WHERE id = ?");
                $stmt->execute([$nome, $email, $user_id]);
                
                $_SESSION['usuario_nome'] = $nome;
                $success_message = 'Perfil atualizado com sucesso!';
                break;
                
            case 'upload_photo':
                if (!isset($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('Erro no upload da foto.');
                }
                
                $file = $_FILES['foto_perfil'];
                
                if (!isValidImageFile($file)) {
                    throw new Exception('Tipo de arquivo não permitido ou muito grande. Use JPG, PNG, GIF ou WebP (máx. 5MB).');
                }
                
                // Criar diretório se não existir
                $upload_dir = '../uploads/profiles/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Gerar nome único
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
                $filepath = $upload_dir . $filename;
                $relative_path = 'uploads/profiles/' . $filename;
                
                if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                    throw new Exception('Erro ao salvar arquivo.');
                }
                
                // Remover foto antiga
                $stmt = $pdo->prepare("SELECT foto_perfil FROM usuarios WHERE id = ?");
                $stmt->execute([$user_id]);
                $old_photo = $stmt->fetchColumn();
                
                if ($old_photo && $old_photo !== 'uploads/profiles/fotopadrao.jpg' && file_exists('../' . $old_photo)) {
                    unlink('../' . $old_photo);
                }
                
                // Atualizar banco
                $stmt = $pdo->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id = ?");
                $stmt->execute([$relative_path, $user_id]);
                $_SESSION['foto_perfil'] = $relative_path;
                
                $success_message = 'Foto de perfil atualizada com sucesso!';
                break;
                
            case 'change_password':
                $senha_atual = $_POST['senha_atual'];
                $nova_senha = $_POST['nova_senha'];
                $confirmar_senha = $_POST['confirmar_senha'];
                
                if (empty($senha_atual) || empty($nova_senha) || empty($confirmar_senha)) {
                    throw new Exception('Todos os campos de senha são obrigatórios.');
                }
                
                if ($nova_senha !== $confirmar_senha) {
                    throw new Exception('As senhas não conferem.');
                }
                
                if (!isStrongPassword($nova_senha)) {
                    throw new Exception('A senha deve ter pelo menos 6 caracteres com letras e números.');
                }
                
                // Verificar senha atual
                $stmt = $pdo->prepare("SELECT senha FROM usuarios WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                if (!password_verify($senha_atual, $user['senha'])) {
                    throw new Exception('Senha atual incorreta.');
                }
                
                // Atualizar senha
                $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                $stmt->execute([$nova_senha_hash, $user_id]);
                
                $success_message = 'Senha alterada com sucesso!';
                break;
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Buscar dados do usuário com estatísticas
$stmt = $pdo->prepare("
    SELECT 
        u.*,
        COUNT(DISTINCT l.idliv) as total_livros,
        COUNT(DISTINCT f.id) as total_favoritos,
        COUNT(DISTINCT CASE WHEN a.tipo_acesso = 'download' THEN a.id END) as total_downloads_feitos,
        COUNT(DISTINCT CASE WHEN a.tipo_acesso = 'visualizacao' THEN a.id END) as total_visualizacoes_feitas
    FROM usuarios u
    LEFT JOIN livros l ON u.id = l.usuario_id AND l.ativo = 1
    LEFT JOIN favoritos f ON u.id = f.usuario_id
    LEFT JOIN acessos a ON u.id = a.usuario_id
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

// Buscar estatísticas detalhadas dos livros do usuário
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT CASE WHEN l.ativo = 1 THEN l.idliv END) as livros_ativos,
        COUNT(DISTINCT CASE WHEN l.ativo = 0 THEN l.idliv END) as livros_inativos,
        SUM(CASE WHEN a.tipo_acesso = 'download' THEN 1 ELSE 0 END) as total_downloads_recebidos,
        SUM(CASE WHEN a.tipo_acesso = 'visualizacao' THEN 1 ELSE 0 END) as total_views_recebidas
    FROM usuarios u
    LEFT JOIN livros l ON u.id = l.usuario_id
    LEFT JOIN acessos a ON l.idliv = a.livro_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Buscar livros do usuário
$stmt = $pdo->prepare("
    SELECT 
        l.*,
        COUNT(DISTINCT CASE WHEN a.tipo_acesso = 'download' THEN a.id END) as downloads_count,
        COUNT(DISTINCT CASE WHEN a.tipo_acesso = 'visualizacao' THEN a.id END) as views_count
    FROM livros l
    LEFT JOIN acessos a ON l.idliv = a.livro_id
    WHERE l.usuario_id = ? 
    GROUP BY l.idliv
    ORDER BY l.data_cadastro DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$meus_livros = $stmt->fetchAll();

// Buscar favoritos
$stmt = $pdo->prepare("
    SELECT l.*, f.data_favorito
    FROM favoritos f
    JOIN livros l ON f.livro_id = l.idliv
    WHERE f.usuario_id = ? AND l.ativo = 1
    ORDER BY f.data_favorito DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$favoritos = $stmt->fetchAll();

// Buscar histórico de atividades
$stmt = $pdo->prepare("
    SELECT 
        a.data_acesso,
        a.tipo_acesso,
        l.titulo,
        l.autor,
        l.idliv
    FROM acessos a
    JOIN livros l ON a.livro_id = l.idliv
    WHERE a.usuario_id = ?
    ORDER BY a.data_acesso DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$atividades = $stmt->fetchAll();

// Função para obter foto do usuário
function getUserPhotoPath($foto_perfil) {
    if (empty($foto_perfil) || $foto_perfil === 'uploads/profiles/fotopadrao.jpg') {
        // Usar foto padrão local ou gerar um avatar simples
        return '../uploads/profiles/fotopadrao.jpg';
    }
    
    // Se já é uma URL completa, retorna como está
    if (strpos($foto_perfil, 'http') === 0) {
        return $foto_perfil;
    }
    
    // Se é um caminho local, ajusta para o contexto correto
    if (strpos($foto_perfil, 'uploads/') === 0) {
        return '../' . $foto_perfil;
    }
    
    return '../uploads/profiles/fotopadrao.jpg';
}

// Função para formatar data
function formatarDataBR($data) {
    if (empty($data)) return 'Nunca';
    $datetime = new DateTime($data);
    return $datetime->format('d/m/Y H:i');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Biblioteca Digital</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        /* CSS Variables */
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            --radius: 0.5rem;
            --radius-md: 0.75rem;
            --radius-lg: 1rem;
            --transition: all 0.2s ease-in-out;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--light-bg);
            color: var(--gray-900);
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        /* Profile Layout */
        .profile-layout {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 2rem;
            min-height: calc(100vh - 100px);
            margin-top: 90px;
        }

        /* Sidebar */
        .profile-sidebar {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .avatar-container {
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--gray-100);
            transition: var(--transition);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
        }

        .profile-avatar::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
        }

        .avatar-upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 32px;
            height: 32px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .avatar-upload-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }

        .profile-email {
            color: var(--gray-500);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .profile-role {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: var(--primary-color);
            color: white;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .profile-role.admin {
            background: var(--success-color);
        }

        /* Stats */
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: var(--gray-50);
            border-radius: var(--radius-md);
            transition: var(--transition);
        }

        .stat-item:hover {
            background: var(--gray-100);
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Navigation Menu */
        .profile-nav {
            list-style: none;
        }

        .profile-nav-item {
            margin-bottom: 0.5rem;
        }

        .profile-nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: var(--gray-600);
            text-decoration: none;
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .profile-nav-link:hover {
            background: var(--gray-50);
            color: var(--gray-900);
        }

        .profile-nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        .profile-nav-icon {
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .profile-content {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
        }

        .section-header {
            padding: 2rem 2rem 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .section-description {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .section-body {
            padding: 2rem;
        }

        /* Overview Cards */
        .overview-grid {
            display: grid;
            gap: 1.5rem;
        }

        .info-card {
            background: var(--gray-50);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            border: 1px solid var(--gray-200);
        }

        .info-card h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-list {
            list-style: none;
        }

        .info-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-200);
        }

        .info-list li:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 500;
            color: var(--gray-700);
        }

        .info-value {
            color: var(--gray-900);
        }

        /* Activity Section */
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .activity-card {
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            background: var(--white);
        }

        .activity-card h4 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--gray-100);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            flex-shrink: 0;
        }

        .activity-download {
            background: rgba(5, 150, 105, 0.1);
            color: var(--success-color);
        }

        .activity-view {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary-color);
        }

        .activity-details {
            flex: 1;
        }

        .activity-title {
            font-weight: 500;
            color: var(--gray-900);
        }

        .activity-meta {
            font-size: 0.8rem;
            color: var(--gray-500);
        }

        /* Book Grid */
        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .book-card {
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            background: var(--white);
            transition: var(--transition);
        }

        .book-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }

        .book-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .book-author {
            color: var(--gray-600);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .book-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.8rem;
            color: var(--gray-500);
            margin-bottom: 1rem;
        }

        .book-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* Forms */
        .form-section {
            margin-bottom: 2rem;
        }

        .form-section:last-child {
            margin-bottom: 0;
        }

        .form-section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius);
            font-size: 0.875rem;
            transition: var(--transition);
            background: var(--white);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius);
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-200);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-active {
            background: rgba(5, 150, 105, 0.1);
            color: var(--success-color);
        }

        .status-inactive {
            background: rgba(220, 38, 38, 0.1);
            color: var(--danger-color);
        }

        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            border-left: 4px solid;
        }

        .alert-success {
            background: rgba(5, 150, 105, 0.1);
            border-left-color: var(--success-color);
            color: #065f46;
        }

        .alert-error {
            background: rgba(220, 38, 38, 0.1);
            border-left-color: var(--danger-color);
            color: #991b1b;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state-icon {
            font-size: 3rem;
            color: var(--gray-300);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
        }

        /* Photo Upload Area */
        .photo-upload-area {
            margin: 1.5rem 0;
        }

        .upload-zone {
            border: 2px dashed var(--gray-300);
            border-radius: var(--radius-lg);
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--gray-50);
            position: relative;
            overflow: hidden;
        }

        .upload-zone:hover {
            border-color: var(--primary-color);
            background: rgba(37, 99, 235, 0.05);
        }

        .upload-zone.dragover {
            border-color: var(--primary-color);
            background: rgba(37, 99, 235, 0.1);
            transform: scale(1.02);
        }

        .upload-icon {
            font-size: 3rem;
            color: var(--gray-400);
            margin-bottom: 1rem;
            transition: var(--transition);
        }

        .upload-zone:hover .upload-icon {
            color: var(--primary-color);
        }

        .upload-text {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .upload-text strong {
            font-size: 1.1rem;
            color: var(--gray-900);
        }

        .upload-text span {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .upload-formats {
            font-size: 0.8rem;
            color: var(--gray-500);
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.7);
            border-radius: var(--radius);
            display: inline-block;
        }

        /* Upload Progress */
        .upload-progress {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.95);
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 1rem;
        }

        .upload-progress.show {
            display: flex;
        }

        .progress-bar {
            width: 200px;
            height: 4px;
            background: var(--gray-200);
            border-radius: 2px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary-color);
            transition: width 0.3s ease;
            width: 0%;
        }

        /* Photo Preview */
        .photo-preview {
            display: none;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--gray-50);
            border-radius: var(--radius);
            margin-top: 1rem;
        }

        .photo-preview.show {
            display: flex;
        }

        .preview-image {
            width: 60px;
            height: 60px;
            border-radius: var(--radius);
            object-fit: cover;
        }

        .preview-info {
            flex: 1;
        }

        .preview-name {
            font-weight: 500;
            color: var(--gray-900);
        }

        .preview-size {
            font-size: 0.8rem;
            color: var(--gray-600);
        }

        .preview-actions {
            display: flex;
            gap: 0.5rem;
        }
        @media (max-width: 768px) {
            .profile-layout {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 1rem;
            }

            .profile-sidebar {
                position: static;
                padding: 1.5rem;
            }

            .profile-stats {
                grid-template-columns: repeat(4, 1fr);
            }

            .section-header, .section-body {
                padding: 1.5rem 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .activity-grid, .book-grid {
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
                        <a href="../forum/index.php" class="nav-link">
                            <i class="fas fa-comments"></i>
                            <span>Comunidade</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="favorites.php" class="nav-link">
                            <i class="fas fa-heart"></i>
                            <span>Favoritos</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Seção do Usuário -->
            <div class="user-section">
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
                                <a href="profile.php" class="dropdown-item active">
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
                    <a href="../forum/index.php" class="mobile-nav-link">
                        <i class="fas fa-comments"></i>
                        <span>Comunidade</span>
                    </a>
                    <a href="favorites.php" class="mobile-nav-link">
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
                        <a href="profile.php" class="mobile-action-btn active">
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

    <!-- Profile Layout -->
    <div class="profile-layout">
        <!-- Sidebar -->
        <aside class="profile-sidebar">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="avatar-container">
                    <img src="<?php echo getUserPhotoPath($usuario['foto_perfil']); ?>" 
                         alt="Profile Avatar" class="profile-avatar" id="profileAvatar">
                    <button class="avatar-upload-btn" onclick="document.getElementById('photoInput').click()" 
                            title="Alterar foto de perfil">
                        <i class="fas fa-camera"></i>
                    </button>
                    <input type="file" id="photoInput" accept="image/*" style="display: none;" onchange="uploadPhoto()">
                </div>
                <h2 class="profile-name"><?php echo htmlspecialchars($usuario['nome']); ?></h2>
                <p class="profile-email"><?php echo htmlspecialchars($usuario['email']); ?></p>
                <span class="profile-role <?php echo $usuario['tipo_usuario']; ?>">
                    <?php echo $usuario['tipo_usuario'] === 'admin' ? 'Administrador' : 'Usuário'; ?>
                </span>
            </div>

            <!-- Profile Stats -->
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($usuario['total_livros']); ?></div>
                    <div class="stat-label">Livros</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($usuario['total_favoritos']); ?></div>
                    <div class="stat-label">Favoritos</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($usuario['total_downloads_feitos']); ?></div>
                    <div class="stat-label">Downloads</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($usuario['total_visualizacoes_feitas']); ?></div>
                    <div class="stat-label">Leituras</div>
                </div>
            </div>

            <!-- Navigation -->
            <nav>
                <ul class="profile-nav">
                    <li class="profile-nav-item">
                        <a href="#overview" class="profile-nav-link active" onclick="showSection('overview')">
                            <i class="fas fa-chart-line profile-nav-icon"></i>
                            <span>Visão Geral</span>
                        </a>
                    </li>
                    <li class="profile-nav-item">
                        <a href="#edit-profile" class="profile-nav-link" onclick="showSection('edit-profile')">
                            <i class="fas fa-user-edit profile-nav-icon"></i>
                            <span>Editar Perfil</span>
                        </a>
                    </li>
                    <li class="profile-nav-item">
                        <a href="#security" class="profile-nav-link" onclick="showSection('security')">
                            <i class="fas fa-shield-alt profile-nav-icon"></i>
                            <span>Segurança</span>
                        </a>
                    </li>
                    <li class="profile-nav-item">
                        <a href="#my-books" class="profile-nav-link" onclick="showSection('my-books')">
                            <i class="fas fa-book profile-nav-icon"></i>
                            <span>Meus Livros</span>
                        </a>
                    </li>
                    <li class="profile-nav-item">
                        <a href="#activity" class="profile-nav-link" onclick="showSection('activity')">
                            <i class="fas fa-history profile-nav-icon"></i>
                            <span>Atividade</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="profile-content">
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Overview Section -->
            <section id="overview-section" class="content-section active">
                <div class="section-header">
                    <h1 class="section-title">Visão Geral</h1>
                    <p class="section-description">Resumo das suas atividades e informações principais</p>
                </div>
                <div class="section-body">
                    <div class="overview-grid">
                        <!-- Account Info -->
                        <div class="info-card">
                            <h3>
                                <i class="fas fa-user-circle"></i>
                                Informações da Conta
                            </h3>
                            <ul class="info-list">
                                <li>
                                    <span class="info-label">Nome Completo</span>
                                    <span class="info-value"><?php echo htmlspecialchars($usuario['nome']); ?></span>
                                </li>
                                <li>
                                    <span class="info-label">Email</span>
                                    <span class="info-value"><?php echo htmlspecialchars($usuario['email']); ?></span>
                                </li>
                                <li>
                                    <span class="info-label">Tipo de Conta</span>
                                    <span class="status-badge <?php echo $usuario['ativo'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $usuario['tipo_usuario'] === 'admin' ? 'Administrador' : 'Usuário'; ?>
                                    </span>
                                </li>
                                <li>
                                    <span class="info-label">Membro desde</span>
                                    <span class="info-value"><?php echo formatarDataBR($usuario['data_cadastro']); ?></span>
                                </li>
                                <li>
                                    <span class="info-label">Último acesso</span>
                                    <span class="info-value"><?php echo formatarDataBR($usuario['ultimo_login']); ?></span>
                                </li>
                                <li>
                                    <span class="info-label">Total Downloads Recebidos</span>
                                    <span class="info-value"><?php echo number_format($stats['total_downloads_recebidos'] ?? 0); ?></span>
                                </li>
                                <li>
                                    <span class="info-label">Total Visualizações Recebidas</span>
                                    <span class="info-value"><?php echo number_format($stats['total_views_recebidas'] ?? 0); ?></span>
                                </li>
                            </ul>
                        </div>

                        <!-- Activity Cards -->
                        <div class="activity-grid">
                            <div class="activity-card">
                                <h4>
                                    <i class="fas fa-clock"></i>
                                    Atividade Recente
                                </h4>
                                <?php if (!empty($atividades)): ?>
                                    <ul class="activity-list">
                                        <?php foreach (array_slice($atividades, 0, 5) as $atividade): ?>
                                            <li class="activity-item">
                                                <div class="activity-icon <?php echo $atividade['tipo_acesso'] == 'download' ? 'activity-download' : 'activity-view'; ?>">
                                                    <i class="fas <?php echo $atividade['tipo_acesso'] == 'download' ? 'fa-download' : 'fa-eye'; ?>"></i>
                                                </div>
                                                <div class="activity-details">
                                                    <div class="activity-title">
                                                        <?php echo $atividade['tipo_acesso'] == 'download' ? 'Download' : 'Leitura'; ?>: 
                                                        "<?php echo htmlspecialchars($atividade['titulo']); ?>"
                                                    </div>
                                                    <div class="activity-meta"><?php echo formatarDataBR($atividade['data_acesso']); ?></div>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <div class="empty-state-icon">
                                            <i class="fas fa-history"></i>
                                        </div>
                                        <p>Nenhuma atividade registrada ainda</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="activity-card">
                                <h4>
                                    <i class="fas fa-heart"></i>
                                    Favoritos Recentes
                                </h4>
                                <?php if (!empty($favoritos)): ?>
                                    <ul class="activity-list">
                                        <?php foreach (array_slice($favoritos, 0, 5) as $favorito): ?>
                                            <li class="activity-item">
                                                <div class="activity-icon" style="background: rgba(220, 38, 38, 0.1); color: #dc2626;">
                                                    <i class="fas fa-heart"></i>
                                                </div>
                                                <div class="activity-details">
                                                    <div class="activity-title">
                                                        "<?php echo htmlspecialchars($favorito['titulo']); ?>"
                                                    </div>
                                                    <div class="activity-meta"><?php echo formatarDataBR($favorito['data_favorito']); ?></div>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <div class="empty-state-icon">
                                            <i class="fas fa-heart"></i>
                                        </div>
                                        <p>Nenhum favorito adicionado ainda</p>
                                        <a href="../index.php" class="btn btn-primary btn-sm">
                                            Explorar Livros
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Edit Profile Section -->
            <section id="edit-profile-section" class="content-section">
                <div class="section-header">
                    <h1 class="section-title">Editar Perfil</h1>
                    <p class="section-description">Atualize suas informações pessoais</p>
                </div>
                <div class="section-body">
                    <form method="POST" class="form-section">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <h3 class="form-section-title">Informações Básicas</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nome" class="form-label">Nome Completo</label>
                                <input type="text" id="nome" name="nome" class="form-input" 
                                       value="<?php echo htmlspecialchars($usuario['nome']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-input" 
                                       value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Salvar Alterações
                        </button>
                    </form>

                    <div class="form-section">
                        <h3 class="form-section-title">Foto de Perfil</h3>
                        
                        <div class="photo-upload-area" id="photoUploadArea">
                            <div class="upload-zone" onclick="document.getElementById('hiddenPhotoInput').click()">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="upload-text">
                                    <strong>Clique para selecionar uma foto</strong>
                                    <span>ou arraste e solte aqui</span>
                                </div>
                                <div class="upload-formats">
                                    JPG, PNG, GIF, WebP • Máx. 5MB
                                </div>
                            </div>
                            
                            <form method="POST" enctype="multipart/form-data" id="photoForm" style="display: none;">
                                <input type="hidden" name="action" value="upload_photo">
                                <input type="file" id="hiddenPhotoInput" name="foto_perfil" 
                                       accept="image/*" onchange="handlePhotoUpload(this)">
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Security Section -->
            <section id="security-section" class="content-section">
                <div class="section-header">
                    <h1 class="section-title">Segurança</h1>
                    <p class="section-description">Altere sua senha e configure opções de segurança</p>
                </div>
                <div class="section-body">
                    <form method="POST" class="form-section">
                        <input type="hidden" name="action" value="change_password">
                        
                        <h3 class="form-section-title">Alterar Senha</h3>
                        
                        <div class="form-group">
                            <label for="senha_atual" class="form-label">Senha Atual</label>
                            <input type="password" id="senha_atual" name="senha_atual" class="form-input" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nova_senha" class="form-label">Nova Senha</label>
                                <input type="password" id="nova_senha" name="nova_senha" class="form-input" 
                                       minlength="6" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirmar_senha" class="form-label">Confirmar Nova Senha</label>
                                <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-input" required>
                            </div>
                        </div>
                        
                        <small style="color: var(--gray-500); font-size: 0.8rem; margin-bottom: 1rem; display: block;">
                            A senha deve ter pelo menos 6 caracteres com letras e números
                        </small>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key"></i>
                            Alterar Senha
                        </button>
                    </form>
                </div>
            </section>

            <!-- My Books Section -->
            <section id="my-books-section" class="content-section">
                <div class="section-header">
                    <h1 class="section-title">Meus Livros</h1>
                    <p class="section-description">Livros que você cadastrou na biblioteca</p>
                </div>
                <div class="section-body">
                    <?php if (!empty($meus_livros)): ?>
                        <div class="book-grid">
                            <?php foreach ($meus_livros as $livro): ?>
                                <div class="book-card">
                                    <h3 class="book-title"><?php echo htmlspecialchars($livro['titulo']); ?></h3>
                                    <p class="book-author">
                                        <i class="fas fa-user-edit"></i>
                                        <?php echo htmlspecialchars($livro['autor']); ?>
                                    </p>
                                    <div class="book-meta">
                                        <span>
                                            <i class="fas fa-tag"></i>
                                            <?php echo htmlspecialchars($livro['categoria']); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-calendar"></i>
                                            <?php echo $livro['ano']; ?>
                                        </span>
                                    </div>
                                    <div class="book-meta">
                                        <span>
                                            <i class="fas fa-download"></i>
                                            <?php echo number_format($livro['downloads_count']); ?> downloads
                                        </span>
                                        <span>
                                            <i class="fas fa-eye"></i>
                                            <?php echo number_format($livro['views_count']); ?> visualizações
                                        </span>
                                    </div>
                                    <div class="book-actions">
                                        <a href="../view_book.php?id=<?php echo $livro['idliv']; ?>" 
                                           class="btn btn-primary btn-sm" target="_blank">
                                            <i class="fas fa-book-reader"></i>
                                            Ver
                                        </a>
                                        <a href="../download_book.php?id=<?php echo $livro['idliv']; ?>" 
                                           class="btn btn-secondary btn-sm">
                                            <i class="fas fa-download"></i>
                                            Download
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($meus_livros) >= 5): ?>
                            <div style="text-align: center; margin-top: 2rem;">
                                <a href="../index.php?user=<?php echo $user_id; ?>" class="btn btn-secondary">
                                    Ver Todos os Meus Livros
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <h3>Você ainda não cadastrou nenhum livro</h3>
                            <p>Compartilhe conhecimento com a comunidade cadastrando seus livros</p>
                            <a href="../index.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                Cadastrar Primeiro Livro
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Activity Section -->
            <section id="activity-section" class="content-section">
                <div class="section-header">
                    <h1 class="section-title">Histórico de Atividades</h1>
                    <p class="section-description">Suas ações recentes na plataforma</p>
                </div>
                <div class="section-body">
                    <?php if (!empty($atividades)): ?>
                        <div class="activity-card">
                            <ul class="activity-list">
                                <?php foreach ($atividades as $atividade): ?>
                                    <li class="activity-item">
                                        <div class="activity-icon <?php echo $atividade['tipo_acesso'] == 'download' ? 'activity-download' : 'activity-view'; ?>">
                                            <i class="fas <?php echo $atividade['tipo_acesso'] == 'download' ? 'fa-download' : 'fa-eye'; ?>"></i>
                                        </div>
                                        <div class="activity-details">
                                            <div class="activity-title">
                                                <?php echo $atividade['tipo_acesso'] == 'download' ? 'Download realizado' : 'Leitura online'; ?>: 
                                                <strong>"<?php echo htmlspecialchars($atividade['titulo']); ?>"</strong>
                                            </div>
                                            <div class="activity-meta">
                                                <?php echo htmlspecialchars($atividade['autor']); ?> • 
                                                <?php echo formatarDataBR($atividade['data_acesso']); ?>
                                            </div>
                                        </div>
                                        <a href="../view_book.php?id=<?php echo $atividade['idliv']; ?>" 
                                           class="btn btn-secondary btn-sm" target="_blank">
                                            Ver Livro
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-history"></i>
                            </div>
                            <h3>Nenhuma atividade registrada</h3>
                            <p>Suas atividades de leitura e download aparecerão aqui</p>
                            <a href="../index.php" class="btn btn-primary">
                                <i class="fas fa-book-open"></i>
                                Explorar Biblioteca
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <script>
        'use strict';

        // Navigation entre seções
        function showSection(sectionName) {
            // Remove active class from all links and sections
            document.querySelectorAll('.profile-nav-link').forEach(l => l.classList.remove('active'));
            document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
            
            // Add active class to clicked link
            document.querySelector(`[onclick="showSection('${sectionName}')"]`).classList.add('active');
            
            // Show corresponding section
            document.getElementById(sectionName + '-section').classList.add('active');
        }

        // Upload de foto melhorado
        function handlePhotoUpload(input) {
            const file = input.files[0];
            if (file) {
                uploadPhotoFile(file);
            }
        }

        function uploadPhotoFile(file) {
            // Verificar tipo de arquivo
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showNotification('Tipo de arquivo não permitido. Use JPG, PNG, GIF ou WebP.', 'error');
                return;
            }
            
            // Verificar tamanho (5MB)
            if (file.size > 5 * 1024 * 1024) {
                showNotification('Arquivo muito grande. Máximo 5MB.', 'error');
                return;
            }
            
            // Mostrar preview
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('profileAvatar').src = e.target.result;
                showPhotoPreview(file, e.target.result);
            };
            reader.readAsDataURL(file);
            
            // Mostrar progress
            showUploadProgress();
            
            // Criar FormData e enviar
            const formData = new FormData();
            formData.append('action', 'upload_photo');
            formData.append('foto_perfil', file);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                hideUploadProgress();
                showNotification('Foto de perfil atualizada com sucesso!', 'success');
                setTimeout(() => location.reload(), 2000);
            })
            .catch(error => {
                console.error('Erro:', error);
                hideUploadProgress();
                showNotification('Erro ao fazer upload da foto. Tente novamente.', 'error');
            });
        }

        function showPhotoPreview(file, imageSrc) {
            const previewDiv = document.querySelector('.photo-preview') || createPreviewElement();
            
            previewDiv.innerHTML = `
                <img src="${imageSrc}" alt="Preview" class="preview-image">
                <div class="preview-info">
                    <div class="preview-name">${file.name}</div>
                    <div class="preview-size">${formatFileSize(file.size)}</div>
                </div>
                <div class="preview-actions">
                    <button type="button" class="btn btn-primary btn-sm" onclick="uploadCurrentPhoto()">
                        <i class="fas fa-upload"></i> Enviar
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="cancelPhotoUpload()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            `;
            
            previewDiv.classList.add('show');
        }

        function createPreviewElement() {
            const preview = document.createElement('div');
            preview.className = 'photo-preview';
            document.querySelector('.photo-upload-area').appendChild(preview);
            return preview;
        }

        function showUploadProgress() {
            const uploadZone = document.querySelector('.upload-zone');
            let progressDiv = uploadZone.querySelector('.upload-progress');
            
            if (!progressDiv) {
                progressDiv = document.createElement('div');
                progressDiv.className = 'upload-progress';
                progressDiv.innerHTML = `
                    <div class="upload-icon">
                        <i class="fas fa-cloud-upload-alt fa-spin"></i>
                    </div>
                    <div>Enviando foto...</div>
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                `;
                uploadZone.appendChild(progressDiv);
            }
            
            progressDiv.classList.add('show');
            
            // Simular progresso
            const progressFill = progressDiv.querySelector('.progress-fill');
            let progress = 0;
            const interval = setInterval(() => {
                progress += Math.random() * 20;
                if (progress >= 100) {
                    progress = 100;
                    clearInterval(interval);
                }
                progressFill.style.width = progress + '%';
            }, 100);
        }

        function hideUploadProgress() {
            const progressDiv = document.querySelector('.upload-progress');
            if (progressDiv) {
                progressDiv.classList.remove('show');
            }
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function cancelPhotoUpload() {
            const preview = document.querySelector('.photo-preview');
            if (preview) {
                preview.classList.remove('show');
            }
            document.getElementById('hiddenPhotoInput').value = '';
        }

        // Drag and Drop functionality
        function initializeDragAndDrop() {
            const uploadZone = document.querySelector('.upload-zone');
            
            if (!uploadZone) return;

            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                uploadZone.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(eventName => {
                uploadZone.addEventListener(eventName, () => {
                    uploadZone.classList.add('dragover');
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                uploadZone.addEventListener(eventName, () => {
                    uploadZone.classList.remove('dragover');
                }, false);
            });

            uploadZone.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;

                if (files.length > 0) {
                    const file = files[0];
                    if (file.type.startsWith('image/')) {
                        uploadPhotoFile(file);
                    } else {
                        showNotification('Por favor, selecione apenas arquivos de imagem.', 'error');
                    }
                }
            }
        }

        // Upload de foto original (para o botão da sidebar)
        function uploadPhoto() {
            const input = document.getElementById('photoInput');
            const file = input.files[0];
            
            if (!file) return;
            
            uploadPhotoFile(file);
        }

        // Validação de senha
        const confirmarSenhaInput = document.getElementById('confirmar_senha');
        if (confirmarSenhaInput) {
            confirmarSenhaInput.addEventListener('input', function() {
                const novaSenha = document.getElementById('nova_senha').value;
                const confirmarSenha = this.value;
                
                if (novaSenha !== confirmarSenha) {
                    this.setCustomValidity('As senhas não conferem');
                    this.style.borderColor = 'var(--danger-color)';
                } else {
                    this.setCustomValidity('');
                    this.style.borderColor = 'var(--success-color)';
                }
            });
        }

        // Sistema de notificações
        function showNotification(message, type = 'info') {
            // Remove existing notifications
            const existing = document.querySelectorAll('.notification');
            existing.forEach(notification => {
                notification.remove();
            });

            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-${getNotificationIcon(type)}"></i>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 4000);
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

        // Auto-hide alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });

        // Initialize header functionality
        document.addEventListener('DOMContentLoaded', function() {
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
            }

            // Keyboard navigation
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                }
            });
        });

        // Smooth scrolling para seções
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        console.log('Profile profissional inicializado com sucesso!');
    </script>
</body>
</html>