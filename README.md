# AndonPulse

Sistema web de acompanhamento e gestão visual para linhas de produção, desenvolvido como Projeto Integrador para dar visibilidade em tempo real, rastreabilidade de paragens e apoio rápido à tomada de decisão na operação.

## Sobre o projeto

Sem um controlo centralizado, uma linha de produção tende a trabalhar "no escuro": gargalos ficam difíceis de identificar, falhas repetitivas podem passar despercebidas, nem sempre há clareza sobre o motivo real de uma avaria e o tempo desde que a máquina para até à atuação e resolução da manutenção perde-se ou não é medido com precisão.

O **AndonPulse** reúne informações da linha num painel visual e num histórico organizado, ajudando a transformar ocorrências do dia a dia em dados claros e acionáveis.

## Principais funcionalidades

* **Painel principal (`index.php`):** exibe o estado das máquinas e indicadores consolidados (como peças boas, meta, refugo, retrabalho e paragens), com atualização automática para manter a visão viva e suporte a temas dia/noite.
* **Apontamentos de produção (`producao/apontamentos.php`):** regista a produção no turno, perdas/refugo, retrabalho e contexto operacional.
* **Registo de paragens e manutenção (`producao/paradas.php`):** documenta paragens com motivo, estado da manutenção, duração, ação tomada, responsável e evidências anexadas (como imagens ou PDFs).
* **Gestão de máquinas (`admin/maquinas.php`):** área administrativa restrita ao perfil de **gestor** para gerir os equipamentos da linha com segurança.
* **Autenticação e sessão (`login.php`, `cadastro.php`, `auth/`):** controlo de acesso e sessão de utilizadores, separando permissões e protegendo rotas administrativas.

## Estrutura de pastas

* `config/` — ligação à base de dados (`conexao.php` via PDO/MySQL) e configurações centrais.
* `includes/` — componentes reutilizáveis (`cabecalho.php`, `rodape.php`, funções auxiliares e verificações de sessão/perfil).
* `producao/` — fluxos de operação, apontamentos e registo de paragens.
* `admin/` — gestão administrativa restrita (como cadastro e manutenção de máquinas).
* `auth/` — controlo de sessão e saída do sistema.
* `asset/css/` — identidade visual, layout, responsividade, semáforo de estado e temas dia/noite.
* `uploads/` — armazenamento de evidências anexadas (como registos de paragens).
* Raiz (`index.php`, `login.php`, `cadastro.php`) — entrada principal, painel visual e autenticação.

## Como executar localmente

1. Clone ou baixe este repositório para a sua máquina local.
2. Crie a base de dados no MySQL/MariaDB (por exemplo, `andon_pulse`) e importe as tabelas necessárias.
3. Configure a ligação em `config/conexao.php` (de preferência utilizando variáveis de ambiente ou credenciais locais sem expor senhas reais no repositório).
4. Inicie um servidor local na pasta do projeto (ex.: `php -S localhost:8000`) e abra `http://localhost:8000` no navegador.
