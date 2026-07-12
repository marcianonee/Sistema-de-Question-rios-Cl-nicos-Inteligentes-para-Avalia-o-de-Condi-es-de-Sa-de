*# Sistema de Questionários Clínicos Inteligentes para Avaliação de Condições de Saúde*



*## Descrição do Projeto*



*Este projeto consiste no desenvolvimento de um sistema digital para aplicação, análise e interpretação de questionários clínicos inteligentes.*



*O sistema permite organizar perguntas em grupos ou etapas, atribuir pesos às respostas e calcular automaticamente uma pontuação final. A partir das respostas fornecidas pelo paciente, o sistema pode adaptar o fluxo do questionário, direcionando o usuário para novas etapas ou encerrando a avaliação conforme os critérios definidos.*



*Ao final da avaliação, o sistema gera um resultado interpretativo, indicando possíveis condições clínicas ou fatores de risco. A proposta busca oferecer uma plataforma flexível, configurável e de fácil utilização para profissionais da saúde, auxiliando no processo de triagem e acompanhamento clínico.*



*Além da aplicação dos questionários, o sistema também possui funcionalidades de gestão de usuários, pacientes, agendamentos, prontuários, relatórios e auditoria, respeitando diferentes níveis de acesso e segurança das informações.*



*---*



*## Objetivo Geral*



*Desenvolver um sistema digital inteligente para aplicação, análise e interpretação de questionários clínicos, auxiliando na triagem de condições de saúde e na organização das informações clínicas dos pacientes.*



*---*



*## Objetivos Específicos*



*\* Permitir o cadastro de diferentes questionários clínicos;*

*\* Organizar perguntas em grupos, categorias ou etapas;*

*\* Atribuir pesos ou pontuações às respostas;*

*\* Aplicar fluxo condicional baseado nas respostas;*

*\* Calcular automaticamente a pontuação total do questionário;*

*\* Indicar possíveis condições clínicas ou fatores de risco;*

*\* Gerar relatórios interpretativos dos resultados;*

*\* Permitir o gerenciamento de pacientes;*

*\* Disponibilizar prontuário eletrônico para acompanhamento clínico;*

*\* Controlar o acesso às informações por perfil de usuário;*

*\* Garantir isolamento dos dados por estrutura administrativa.*



*---*



*## Requisitos Funcionais*



*\* \*\*RF01 – Cadastro de questionários:\*\* cadastrar diferentes questionários clínicos;*

*\* \*\*RF02 – Organização por grupos:\*\* agrupar perguntas em etapas ou categorias;*

*\* \*\*RF03 – Respostas com pesos:\*\* atribuir pontuação às respostas;*

*\* \*\*RF04 – Fluxo condicional:\*\* avançar ou encerrar etapas conforme respostas;*

*\* \*\*RF05 – Cálculo automático:\*\* calcular a pontuação total do questionário;*

*\* \*\*RF06 – Indicação de condições clínicas:\*\* apresentar possíveis condições ou fatores de risco;*

*\* \*\*RF07 – Geração de relatório:\*\* criar relatório completo da avaliação;*

*\* \*\*RF08 – Cadastro de pacientes:\*\* permitir o registro e gerenciamento de pacientes;*

*\* \*\*RF09 – Prontuário eletrônico:\*\* permitir o acompanhamento das informações clínicas do paciente;*

*\* \*\*RF10 – Agendamento:\*\* permitir criação e visualização de agendamentos;*

*\* \*\*RF11 – Auditoria:\*\* registrar ações realizadas no sistema;*

*\* \*\*RF12 – Controle de acesso:\*\* permitir permissões diferentes conforme o perfil do usuário.*



*---*



*## Requisitos Não Funcionais*



*\* \*\*RNF01 – Plataforma web:\*\* o sistema deve ser acessível via navegador;*

*\* \*\*RNF02 – Interface amigável:\*\* o preenchimento dos questionários deve ser simples e intuitivo;*

*\* \*\*RNF03 – Configurabilidade:\*\* permitir adicionar ou modificar questionários, perguntas e pesos;*

*\* \*\*RNF04 – Responsividade:\*\* o sistema deve funcionar em computadores, tablets e smartphones;*

*\* \*\*RNF05 – Segurança:\*\* o sistema deve proteger dados clínicos e controlar permissões de acesso;*

*\* \*\*RNF06 – Integridade dos dados:\*\* o banco de dados deve manter informações consistentes;*

*\* \*\*RNF07 – Usabilidade:\*\* as telas devem facilitar o uso por pacientes e profissionais da saúde.*



*---*



*## Perfis de Usuário*



*O sistema possui diferentes níveis de acesso:*



*\* \*\*Administrador Global:\*\* possui controle geral do sistema;*

*\* \*\*Super Usuário:\*\* gerencia usuários e dados da sua estrutura administrativa;*

*\* \*\*Coordenador:\*\* gerencia monitores e pacientes vinculados à sua área;*

*\* \*\*Monitor:\*\* acompanha pacientes sob sua responsabilidade;*

*\* \*\*Paciente:\*\* responde questionários, visualiza sua agenda, seus resultados e seu prontuário em modo somente leitura.*



*---*



*## Funcionalidades Implementadas*



*\* Login por perfil de usuário;*

*\* Controle hierárquico de acesso;*

*\* Cadastro e gerenciamento de pacientes;*

*\* Cadastro e gerenciamento de usuários;*

*\* Aplicação de questionários clínicos;*

*\* Cálculo automático de pontuação;*

*\* Exibição de resultados interpretativos;*

*\* Histórico de questionários respondidos;*

*\* Prontuário eletrônico;*

*\* Visualização do prontuário pelo paciente em modo somente leitura;*

*\* Agendamento de pacientes;*

*\* Visualização da agenda pelo paciente;*

*\* Relatórios em PDF e CSV;*

*\* Auditoria do sistema;*

*\* Caixa de entrada institucional;*

*\* Interface responsiva;*

*\* Isolamento de dados por área administrativa.*



*---*



*## Tecnologias Utilizadas*



*\* PHP;*

*\* MySQL;*

*\* HTML5;*

*\* CSS3;*

*\* JavaScript;*

*\* Tailwind CSS;*

*\* Font Awesome;*

*\* Apache;*

*\* XAMPP;*

*\* GitHub.*



*---*



*## Banco de Dados*



*O banco de dados foi desenvolvido em MySQL e armazena informações relacionadas a usuários, pacientes, questionários, respostas, pontuações, prontuários, agendamentos, relatórios e auditoria.*



*A estrutura utiliza:*



*\* Tabelas relacionais;*

*\* Chaves primárias;*

*\* Chaves estrangeiras;*

*\* Relacionamentos entre entidades;*

*\* Controle de integridade;*

*\* Isolamento lógico de dados por hierarquia administrativa.*



*Arquivo principal do banco de dados:*



*```text*

*db\_clinica.sql*

*```*



*---*



*## Segurança do Sistema*



*O sistema possui recursos de segurança como:*



*\* Autenticação por login e senha;*

*\* Criptografia de senhas;*

*\* Controle de sessão;*

*\* Controle de permissões por perfil;*

*\* Isolamento dos dados por hierarquia;*

*\* Auditoria de operações realizadas;*

*\* Restrição de acesso a informações sensíveis.*



*---*



*## Como Executar o Projeto*



*1. Instalar o XAMPP.*

*2. Copiar a pasta do projeto para o diretório:*



*```text*

*C:\\xampp\\htdocs\\sistema\_clinico*

*```*



*3. Iniciar o Apache e o MySQL pelo painel do XAMPP.*

*4. Acessar o phpMyAdmin.*

*5. Criar ou importar o banco de dados `db\_clinica`.*

*6. Importar o arquivo:*



*```text*

*db\_clinica.sql*

*```*



*7. Acessar o sistema pelo navegador:*



*```text*

*http://localhost/sistema\_clinico*

*```*



*---*



*## Estrutura Hierárquica do Sistema*



*```text*

*Administrador Global*

&#x20;     *↓*

*Super Usuário*

&#x20;     *↓*

*Coordenador*

&#x20;   *↓*

*Monitor*

&#x20;  *↓*

*Paciente*

*```*



*Essa estrutura garante que cada perfil tenha acesso somente às informações permitidas dentro da sua área administrativa.*



*---*



*## Integrantes*



*\*\* Lara Cyntia Nanque*

*\* Marciano Có*

*\* Tuian Lemos Indami*



*---*



*## Status do Projeto*



*Projeto Final da disciplina de Projeto Integrador, desenvolvido e apresentado.*



*As principais funcionalidades foram implementadas, testadas e integradas ao sistema, incluindo questionários clínicos, gestão de pacientes, prontuários, agendamentos, relatórios, auditoria, segurança e responsividade.*



