# 📦 Gerenciamento de Estoque

Sistema web para pequenas empresas controlarem o estoque: cadastro de produtos por categoria, entradas e saídas com custo médio, histórico de alterações, dashboard e relatório em PDF.

![Testes](https://github.com/JoaoPedroPavanelo11/gerenciamento_estoque/actions/workflows/testes.yml/badge.svg)

<!-- TODO: print ou GIF do dashboard aqui -->

## ✨ Funcionalidades

- **Contas por empresa**: cadastro e login, e cada usuário vê só o próprio estoque
- **Produtos**: cadastro, edição e exclusão, com categoria obrigatória (16 categorias), filtros e busca
- **Movimentações**: entrada (compra, devolução de cliente), saída (venda, perda, uso interno, devolução ao fornecedor) e ajuste de inventário, que nunca deixa o saldo ficar negativo
- **Custo médio ponderado**: recalculado a cada entrada, e o lucro aparece em cada venda
- **Histórico**: registra quem mudou o quê e quando em cada produto
- **Dashboard**: total de produtos e unidades, situação (em estoque, baixo, esgotado), produtos acabando, entradas e saídas, quantidade por categoria (Chart.js)
- **Relatório em PDF**: você escolhe os produtos e gera o PDF (DomPDF)
- **Acesso compartilhado**: outra empresa consulta seu estoque com uma **chave de acesso**, que você pode trocar quando quiser
- **Tema claro e escuro**

## 🛠️ Tecnologias

| Camada | Ferramentas |
|---|---|
| Back-end | PHP 8.3+, Laravel 13 |
| Front-end | Blade, Tailwind CSS 4, Vite, Chart.js |
| Banco | SQLite (padrão) ou PostgreSQL 15 via Docker |
| Qualidade | PHPUnit (testes de feature), Laravel Pint, GitHub Actions |

## 🧠 Decisões técnicas

- **Concorrência no saldo**: as movimentações rodam em `DB::transaction` com `lockForUpdate()`. Assim, duas vendas ao mesmo tempo não leem o mesmo saldo.
- **Regra de negócio em Service**: `MovimentacaoEstoque` concentra entrada, saída e ajuste, e os controllers ficam enxutos.
- **Histórico automático**: um `ProdutoObserver` registra as alterações sem o controller precisar lembrar disso.
- **Segurança**: rate limit no login (5 tentativas por minuto) e na chave de acesso; rotas protegidas por `auth` e `guest`; IDs validados com `whereNumber`.
- **CI**: cada PR roda o Pint e a suíte de testes no PHP 8.4 e 8.5.

## 🚀 Como rodar

Pré-requisitos: PHP 8.3+, Composer, Node 22+

```bash
git clone https://github.com/JoaoPedroPavanelo11/gerenciamento_estoque.git
cd gerenciamento_estoque
composer setup          # instala dependências, cria o .env, gera a chave, roda as migrations e o build
php artisan db:seed     # cria a conta de demonstração com produtos
composer dev
```

Acesse http://localhost:8000 e entre com:

| E-mail | Senha |
|---|---|
| demo@estoque.test | senha12345 |

### Usando PostgreSQL (opcional)

No `.env`, comente `DB_CONNECTION=sqlite`, descomente o bloco do `pgsql` e rode:

```bash
docker compose up -d
php artisan migrate --seed
```

## 🧪 Testes

```bash
composer test
```

## 👤 Autor

João Pedro Pavanelo · [LinkedIn](TODO) · [GitHub](https://github.com/JoaoPedroPavanelo11)
