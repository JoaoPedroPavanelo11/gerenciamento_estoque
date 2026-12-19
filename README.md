# Gerenciamento de Estoque

![Testes](https://github.com/JoaoPedroPavanelo11/gerenciamento_estoque/actions/workflows/testes.yml/badge.svg)

Sistema web para pequenas empresas controlarem o estoque. Dá pra cadastrar produtos por categoria, registrar entradas e saídas com custo médio, ver o lucro de cada venda, acompanhar o histórico de alterações e gerar relatório em PDF.

Comecei como um CRUD simples para aprender Laravel e fui acrescentando o que uma loja de verdade precisaria. Depois reescrevi o núcleo usando arquitetura hexagonal (explico mais abaixo).

<!-- TODO: print ou GIF do dashboard aqui -->

## O que o sistema faz

- **Conta por empresa:** cada usuário vê e mexe só no próprio estoque.
- **E-mail de boas-vindas:** quem cria uma conta recebe um agradecimento no e-mail cadastrado.
- **Aviso de reposição:** todo dia às 8h, quem tem produto abaixo do estoque mínimo recebe um e-mail com a lista.
- **Produtos:** cadastro, edição e exclusão, com categoria obrigatória, busca e filtros por situação, categoria e preço.
- **Lixeira:** produto excluído fica 30 dias na lixeira, de onde dá para restaurar ou apagar de vez. Depois disso ele some sozinho.
- **Foto do produto:** upload opcional (JPG, PNG ou WEBP até 2 MB), que aparece no card. Trocar ou excluir o produto apaga o arquivo antigo.
- **Estoque mínimo por produto:** cada produto tem o seu (parafuso pode avisar com 100 unidades, betoneira com 1). O aviso de estoque baixo, o filtro e o dashboard usam esse número.
- **Fornecedores:** cadastro com CNPJ, telefone e e-mail. Cada produto pode ter o seu fornecedor. Excluir um fornecedor não apaga os produtos, eles só ficam sem fornecedor.
- **Movimentações:** entrada (compra, devolução de cliente), saída (venda, perda, uso interno, devolução ao fornecedor) e ajuste de inventário. O saldo nunca fica negativo.
- **Custo médio e lucro:** o custo médio é recalculado a cada entrada, e cada venda mostra quanto deu de lucro.
- **Histórico:** tudo o que muda no cadastro de um produto fica registrado, com o valor de antes e o de depois.
- **Dashboard:** total em estoque, produtos acabando, entradas e saídas, e um gráfico por categoria.
- **Assistente:** um chat na lateral do estoque que entende comandos como `entrada 20 areia a 6,50`, `saida 5 cimento a 42`, `ajustar areia para 30`, `cadastrar ...` e `excluir ...`. Ele só mostra o que vai fazer; o estoque muda depois que você clica em Confirmar. A conversa fica só na aba do navegador.
- **Exportar CSV:** baixa a lista de produtos do jeito que está filtrada na tela, pronta para abrir no Excel.
- **Relatório em PDF:** você escolhe os produtos e o PDF é gerado em segundo plano, pela fila. Quando fica pronto, aparece o botão de baixar.
- **API REST:** login por token (Sanctum), consulta de produtos e registro de entradas e saídas, para um app ou outro sistema usar o estoque.
- **Chave de acesso:** outra empresa pode consultar o seu estoque com uma chave, que você troca quando quiser.
- Tema claro e escuro, e layout que funciona no celular (o menu e os filtros ficam atrás do botão Menu).

## Tecnologias

| | |
|---|---|
| Back-end | PHP 8.3+, Laravel 13 |
| Front-end | Blade, Tailwind CSS 4, Vite, Chart.js |
| Banco | SQLite por padrão, ou PostgreSQL 15 com Docker |
| PDF | DomPDF |
| Qualidade | PHPUnit, Laravel Pint, GitHub Actions |

## Arquitetura

As regras de estoque ficam isoladas do Laravel, em `app/Estoque`, seguindo a arquitetura hexagonal (ports and adapters). Os módulos `app/Conta` (e-mail de boas-vindas) e `app/Assistente` (o chat) seguem a mesma divisão:

```
app/Estoque/
├── Dominio/          regras de negócio em PHP puro, sem nada do Laravel
│   └── Portas/       interfaces do que o domínio precisa (repositórios, transação)
├── Aplicacao/        casos de uso: CadastrarProduto, RegistrarSaida, InformarCusto...
└── Infraestrutura/   implementações com Eloquent e DB::transaction
```

Um exemplo de como uma venda passa pelas camadas:

1. O `MovimentacaoController` valida o formulário e chama o caso de uso `RegistrarSaida`.
2. O caso de uso abre uma transação e busca o produto pelo repositório, travando a linha para duas vendas simultâneas não lerem o mesmo saldo.
3. O `Produto` do domínio confere se há saldo, baixa a quantidade e devolve a `Movimentacao` com o saldo de antes e o de depois.
4. O repositório Eloquent grava tudo. Se faltar saldo, o domínio lança `SaldoInsuficiente` e o controller devolve a mensagem para o formulário.

O que me fez gostar dessa separação:

- A conta do custo médio, a regra de saldo insuficiente e a do custo pendente são testadas sem banco, em milissegundos.
- Os casos de uso também são testados sem banco, com repositórios em memória.
- O repositório deixa claro no próprio contrato o que entra no histórico (`salvar`) e o que não entra (`atualizarSaldo`, usado pela movimentação, que já tem o extrato).

Nem tudo passa pelo domínio, de propósito. As telas que só leem dados (listagem, dashboard, extrato, relatório) consultam o Eloquent direto, e o login continua com o que o Laravel já oferece. A arquitetura ficou onde existe regra para proteger.

Outros detalhes:

- O caso de uso `DarBoasVindas` só conhece a porta `EnvioDeBoasVindas`. Quem manda o e-mail de verdade é o adapter `EnvioDeBoasVindasPorEmail`, que coloca o envio na fila para o cadastro não esperar o servidor de e-mail.
- O assistente recebe o texto pela porta `InterpretadorDeMensagem`. Hoje quem responde é o `InterpretadorDeComandosFixos`, com expressões regulares e sem custo; um adapter com IA pode entrar no lugar dele sem mexer no resto. O comando espera a confirmação na sessão (`ComandoPendenteNaSessao`), e o `ConfirmarComando` usa os mesmos casos de uso das telas, então a venda feita pelo chat aparece no extrato como qualquer outra, marcada como "Registrado pelo assistente".
- O PDF do relatório é gerado pelo job `GerarRelatorioPdf` (explico abaixo).
- A foto do produto não passa pelo domínio: é arquivo, não regra de estoque. Quem cuida dela é o `FotoDoProduto`, que salva no disco `public` e apaga a foto antiga.
- O cadastro de fornecedores é um CRUD simples, direto no Eloquent, com a validação num `FormRequest`. Como não tem regra de negócio, não vi motivo para passar pelo domínio. O vínculo com o produto, sim, passa pelos casos de uso de `app/Estoque`.
- A lixeira usa `SoftDeletes`: excluir só preenche `deleted_at`, e todas as consultas do Eloquent passam a ignorar o produto sem eu precisar mexer nelas. O `Prunable` com o `model:prune` agendado apaga de vez o que passou de 30 dias, e a foto só sai do disco nessa hora.
- O histórico é gravado por um `ProdutoObserver`, então nenhum controller precisa lembrar de registrar.
- O login e a chave de acesso têm limite de tentativas, e as rotas são protegidas por `auth` e `guest`.
- Cada pull request roda o Pint e os testes no PHP 8.4 e 8.5.

## Relatório em PDF pela fila

**Problema:** o DomPDF leva de meio segundo a alguns segundos para montar um relatório grande. Enquanto isso, a requisição fica presa e o processo do PHP não atende mais ninguém. Com vários usuários gerando PDF ao mesmo tempo, o sistema inteiro fica lento.

**Solução:** o botão "Gerar PDF" só grava um registro na tabela `relatorios` com status `pendente` e coloca o job `GerarRelatorioPdf` na fila. A resposta volta na hora. Um worker (`php artisan queue:work`) pega o job, monta o PDF, salva em `storage/app/private/relatorios` e muda o status para `pronto`. A tela pergunta o status a cada 3 segundos e mostra o botão "Baixar" quando termina.

Alguns cuidados:

- O job não tem sessão nem usuário logado, por isso guarda no banco os ids dos produtos e os dados do formulário.
- Os produtos são buscados de novo na hora de gerar: se um foi vendido ou excluído nesse meio tempo, o PDF sai com o estoque real.
- Se o job falhar 3 vezes, o relatório fica como `falhou` e a tela avisa.
- O download confere se o relatório é do usuário logado.

**Trade-off:** agora o sistema depende de um worker rodando. Sem ele, o PDF fica pendente para sempre. Usei a fila `database` porque não precisa instalar nada; com mais volume, o Redis seria o próximo passo.

## API

A API usa token do Laravel Sanctum. Primeiro pegue um token com o e-mail e a senha da conta:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -d "email=demo@estoque.test" -d "password=senha12345" -d "dispositivo=meu-notebook"
# {"token":"1|abc..."}
```

Depois mande o token no cabeçalho `Authorization` em todas as chamadas:

| Método | Rota | O que faz |
|---|---|---|
| GET | `/api/produtos` | Lista os produtos, 20 por página. Aceita `?busca=` e `?estoque_baixo=1` |
| GET | `/api/produtos/{id}` | Mostra um produto |
| POST | `/api/produtos/{id}/movimentacoes` | Registra entrada ou saída (`tipo`, `quantidade`, `motivo`, `valor_unitario`) |
| POST | `/api/logout` | Apaga o token usado |

```bash
curl -X POST http://localhost:8000/api/produtos/1/movimentacoes \
  -H "Accept: application/json" -H "Authorization: Bearer 1|abc..." \
  -d "tipo=saida" -d "quantidade=2" -d "motivo=venda" -d "valor_unitario=59.90"
# {"produto_id":1,"tipo":"saida","motivo":"venda","quantidade":2,"saldo_anterior":73,"saldo_atual":71}
```

Alguns cuidados que tomei:

- A movimentação usa os mesmos casos de uso da tela (`RegistrarEntrada` e `RegistrarSaida`). Venda maior que o saldo volta 422 com a mensagem do domínio, igual ao formulário.
- O `ProdutoResource` escolhe o que sai no JSON. O custo médio fica de fora.
- Produto de outra empresa responde 404, e não 403, para não confirmar que aquele id existe.
- O login aceita 5 tentativas por minuto e o resto da API 60 requisições por minuto.

## Como rodar

Você vai precisar de PHP 8.3+, Composer e Node 22+.

```bash
git clone https://github.com/JoaoPedroPavanelo11/gerenciamento_estoque.git
cd gerenciamento_estoque
composer setup          # dependências, .env, chave, migrations, storage:link e build do front
php artisan db:seed     # conta de demonstração com alguns produtos
composer dev
```

Abra http://localhost:8000 e entre com a conta de demonstração:

| E-mail | Senha |
|---|---|
| demo@estoque.test | senha12345 |

### Tarefas agendadas

A limpeza da lixeira e o e-mail de reposição (8h, horário de Brasília) rodam pelo agendador do Laravel. Para mandar o aviso na hora, sem esperar: `php artisan estoque:avisar-estoque-baixo`. Em desenvolvimento, deixe rodando num terminal:

```bash
php artisan schedule:work
```

Em produção é uma linha no cron: `* * * * * php /caminho/do/projeto/artisan schedule:run`.

### Fila

O `composer dev` já sobe a fila, que é usada pelo relatório em PDF e pelos e-mails. Rodando sem ele, abra outro terminal com `php artisan queue:work`.

### E-mails

Com `MAIL_MAILER=log` (o padrão do `.env.example`), o e-mail de boas-vindas não sai de verdade: ele aparece em `storage/logs/laravel.log`. Para enviar, troque no `.env` pelos dados de um SMTP (o Gmail funciona com uma senha de app):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=seu-email@gmail.com
MAIL_PASSWORD=senha-de-app
MAIL_FROM_ADDRESS=seu-email@gmail.com
```

### Com PostgreSQL

No `.env`, comente `DB_CONNECTION=sqlite`, descomente o bloco do `pgsql` e rode:

```bash
docker compose up -d
php artisan migrate --seed
```

## Testes

```bash
composer test
```

São cerca de 240 testes em duas frentes:

- `tests/Unit/Estoque`, `tests/Unit/Conta` e `tests/Unit/Assistente`: domínio e casos de uso, sem banco e sem Laravel
- `tests/Feature`: as telas pelas rotas HTTP e os repositórios com o banco de verdade

## Autor

João Pedro Pavanelo · [GitHub](https://github.com/JoaoPedroPavanelo11)
<!-- TODO: link do LinkedIn -->
