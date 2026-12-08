# Conecta Saúde

Plataforma que aproxima pacientes e profissionais de saúde. O paciente encontra o profissional, vê os horários **realmente livres** e agenda em poucos cliques. O profissional monta a própria agenda, confirma as consultas e conversa com os pacientes.

Feito em **PHP puro e MySQL**, sem framework, com uma API em JSON e layout que funciona no celular.

![Escolha de horário no perfil do profissional](docs/agendar.png)

## O que dá para fazer

**Paciente**
- Buscar por especialidade, cidade, atendimento presencial ou online e nome. Os profissionais com horário mais cedo aparecem primeiro.
- Ver o perfil com valor, duração, endereço, dias de atendimento e avaliações.
- Escolher dia e horário numa agenda que só mostra o que está livre, e agendar. Quem não está logado entra (ou cria a conta) e volta com o horário já marcado.
- Acompanhar as consultas, cancelar, mandar mensagem e avaliar depois que a consulta aconteceu.

**Profissional**
- Painel com as consultas da semana, as que aguardam confirmação e o próximo horário livre.
- Definir os dias, as faixas de horário (mais de uma por dia) e a duração da consulta, com uma prévia de como os pacientes veem a agenda.
- Confirmar, cancelar ou marcar a consulta como realizada.
- Editar o perfil e responder mensagens.

<table>
  <tr>
    <td width="66%"><img src="docs/painel.png" alt="Painel do profissional"></td>
    <td width="34%"><img src="docs/celular.png" alt="Agendamento no celular"></td>
  </tr>
  <tr>
    <td>Painel do profissional</td>
    <td>Agendamento no celular</td>
  </tr>
</table>

> Todos os nomes, registros e telefones são fictícios.

## Regras que o sistema garante

- **Sem dois agendamentos no mesmo horário.** Antes de gravar, o sistema confere a agenda e, se duas pessoas clicarem ao mesmo tempo, o próprio banco recusa o segundo: há um índice único sobre (profissional, início) que ignora consultas canceladas.
- **Só horários que existem:** dentro das faixas de atendimento, onde cabe a consulta inteira, com pelo menos 1 hora de antecedência e até 14 dias à frente (ajustável em `app/config.php`).
- O paciente não pode marcar duas consultas que se sobrepõem.
- Cada um só mexe nas próprias consultas. Paciente e profissional só trocam mensagens se tiverem uma consulta juntos.

## Segurança

- Senhas guardadas com `password_hash` (bcrypt). Nunca em texto.
- Todas as consultas ao banco são preparadas (PDO), o que protege contra *SQL injection*.
- Tudo que vem do usuário é escapado na tela (`e()`), o que protege contra *XSS*.
- Todo formulário tem token **CSRF**.
- A sessão é renovada ao entrar, e o cookie é `HttpOnly` e `SameSite`.

## API

Somente leitura, em JSON:

| Rota | O que devolve |
|---|---|
| `GET /api/especialidades` | Especialidades e quantos profissionais cada uma tem |
| `GET /api/profissionais?especialidade=&cidade=&modalidade=&nome=` | Busca de profissionais, com nota e próximo horário |
| `GET /api/profissionais/{id}` | Dados do profissional e dias de atendimento |
| `GET /api/profissionais/{id}/horarios?data=AAAA-MM-DD` | Horários livres de um dia (ou dos próximos dias) |

## Como rodar (Windows, com XAMPP)

1. Instale o [XAMPP](https://www.apachefriends.org/) e, no **XAMPP Control Panel**, clique em **Start** na linha do **MySQL**.
2. Dê dois cliques em **`instalar.bat`**. Ele cria o banco `conecta_saude` com os dados de demonstração.
3. Dê dois cliques em **`iniciar.bat`**. O site abre em http://localhost:8000.

Contas para testar (senha `demo1234`): `paciente@demo.com` e `profissional@demo.com`.

Pelo terminal, o equivalente é `php instalar.php` e `php -S localhost:8000 -t public public/index.php`. Para criar o banco sem dados de demonstração, use `php instalar.php --vazio`.

Se o seu MySQL tem senha, copie `app/config.local.exemplo.php` para `app/config.local.php` e preencha.

**Testes das regras da agenda:** `php tests/test_agenda.php`

## Como o código está organizado

```
public/index.php        porta de entrada: tabela de rotas e tratamento de erros
public/assets/          CSS, JavaScript e a fonte (Figtree, licença OFL)
app/nucleo.php          banco (PDO), sessão, CSRF, escape, telas e respostas JSON
app/agenda.php          regras de horários livres (funções puras, com testes)
app/dados.php           buscas e gravações no banco
app/controllers/        o que cada página faz (público, conta, consultas, painel, mensagens, API)
app/views/              as telas em PHP + HTML
database/schema.sql     tabelas, chaves estrangeiras e o índice que impede horário duplicado
database/demo.php       dados fictícios de demonstração
```

## Tecnologias

PHP 8.1+ · MySQL / MariaDB · PDO · HTML, CSS e JavaScript sem bibliotecas · API REST em JSON
