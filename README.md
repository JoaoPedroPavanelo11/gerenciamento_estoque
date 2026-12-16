# Gerenciamento de Estoque

![Testes](https://github.com/JoaoPedroPavanelo11/gerenciamento_estoque/actions/workflows/testes.yml/badge.svg)

Sistema web para pequenas empresas controlarem o estoque. Dá pra cadastrar produtos por categoria, registrar entradas e saídas com custo médio, ver o lucro de cada venda, acompanhar o histórico de alterações e gerar relatório em PDF.

Comecei como um CRUD simples para aprender Laravel e fui acrescentando o que uma loja de verdade precisaria. Depois reescrevi o núcleo usando arquitetura hexagonal (explico mais abaixo).

<!-- TODO: print ou GIF do dashboard aqui -->

## O que o sistema faz

- **Conta por empresa:** cada usuário vê e mexe só no próprio estoque.
- **E-mail de boas-vindas:** quem cria uma conta recebe um agradecimento no e-mail cadastrado.
- **Produtos:** cadastro, edição e exclusão, com categoria obrigatória, busca e filtros por situação, categoria e preço.
- **Movimentações:** entrada (compra, devolução de cliente), saída (venda, perda, uso interno, devolução ao fornecedor) e ajuste de inventário. O saldo nunca fica negativo.
- **Custo médio e lucro:** o custo médio é recalculado a cada entrada, e cada venda mostra quanto deu de lucro.
- **Histórico:** tudo o que muda no cadastro de um produto fica registrado, com o valor de antes e o de depois.
- **Dashboard:** total em estoque, produtos acabando, entradas e saídas, e um gráfico por categoria.
- **Assistente:** um chat na lateral do estoque que entende comandos como `entrada 20 areia a 6,50`, `saida 5 cimento a 42`, `ajustar areia para 30`, `cadastrar ...` e `excluir ...`. Ele só mostra o que vai fazer; o estoque muda depois que você clica em Confirmar. A conversa fica só na aba do navegador.
- **Relatório em PDF:** você escolhe os produtos e baixa o relatório.
- **Chave de acesso:** outra empresa pode consultar o seu estoque com uma chave, que você troca quando quiser.
- Tema claro e escuro.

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
- O histórico é gravado por um `ProdutoObserver`, então nenhum controller precisa lembrar de registrar.
- O login e a chave de acesso têm limite de tentativas, e as rotas são protegidas por `auth` e `guest`.
- Cada pull request roda o Pint e os testes no PHP 8.4 e 8.5.

## Como rodar

Você vai precisar de PHP 8.3+, Composer e Node 22+.

```bash
git clone https://github.com/JoaoPedroPavanelo11/gerenciamento_estoque.git
cd gerenciamento_estoque
composer setup          # dependências, .env, chave, migrations e build do front
php artisan db:seed     # conta de demonstração com alguns produtos
composer dev
```

Abra http://localhost:8000 e entre com a conta de demonstração:

| E-mail | Senha |
|---|---|
| demo@estoque.test | senha12345 |

### E-mails

O `composer dev` já sobe a fila. Com `MAIL_MAILER=log` (o padrão do `.env.example`), o e-mail de boas-vindas não sai de verdade: ele aparece em `storage/logs/laravel.log`. Para enviar, troque no `.env` pelos dados de um SMTP (o Gmail funciona com uma senha de app):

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
