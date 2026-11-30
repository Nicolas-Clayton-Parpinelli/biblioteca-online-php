# Biblioteca Online (PHP)

Biblioteca digital em que os usuários se cadastram, leem livros em PDF direto no navegador, favoritam e avaliam títulos e conversam em um fórum moderado.

Projeto apresentado na Votitech, evento de apresentação de projetos na UNIP de Araçatuba.

## Funcionalidades

- Cadastro, login e perfil com foto.
- Catálogo de livros com leitura online e download do PDF; cada acesso fica registrado.
- Favoritos e avaliações dos livros.
- Fórum com tópicos e respostas, denúncia de mensagens e banimento de usuários.
- Painel administrativo para ativar e desativar livros e usuários, excluir livros e ver estatísticas.

## Stack

PHP com PDO, MySQL, HTML, CSS e JavaScript.

## Como rodar

1. Instale o XAMPP (Apache e MySQL) e copie a pasta `biblioteca3` para `htdocs`.
2. No phpMyAdmin, importe `biblioteca3/BD.sql`. O script cria o banco `projeto`.
3. Em `biblioteca3/config.php`, ajuste o `SITE_URL` para o nome da sua pasta.
4. Acesse `http://localhost/biblioteca3/`.

Logins de demonstração: `admin@biblioteca.com`, senha `admin123` (administrador), e `usuario@teste.com`, senha `123456` (usuário comum).

## Livros de demonstração

Os PDFs usados nos testes foram retirados do repositório por causa dos direitos autorais. Para testar, cadastre livros em domínio público, como *Dom Casmurro*, *Memórias Póstumas de Brás Cubas* e *O Cortiço*, disponíveis no portal [Domínio Público](http://www.dominiopublico.gov.br).

## Meu papel

Desenvolvido com apoio de IA; defini os requisitos e as regras, testei e estudei o código a fundo para apresentar.

## Status

Projeto acadêmico de 2025. Não está em produção.

---

Nicolas Parpinelli · [LinkedIn](https://www.linkedin.com/in/nicolas-clayton-parpinelli)
