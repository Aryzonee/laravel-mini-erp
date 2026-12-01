# Mini ERP – API de Pedidos e Estoque

API REST em **Laravel 13** (PHP 8.3) para gerenciar clientes, produtos e pedidos, com baixa automática de estoque.
Projeto de portfólio criado para praticar os padrões do Laravel; os dados e as regras são fictícios.

## Funcionalidades

- CRUD de **clientes** e **produtos**
- **Pedidos** com vários itens: o preço unitário é gravado no momento da venda
- **Controle de estoque transacional**: o pedido só é criado se todos os itens têm estoque; senão tudo é desfeito (rollback) e a API responde 422
- Autenticação por token com **Laravel Sanctum**: login, logout, cadastro público e recuperação de senha
- Perfis de permissão (admin/vendedor) com Policies e gestão de usuários
- Painel web simples em `/painel.html`
- Validação com **Form Requests**; respostas JSON padronizadas com **API Resources**
- Migrations, factories e seeder com dados de demonstração
- Testes automatizados (PHPUnit)

## Stack

PHP 8.3 · Laravel 13 · Sanctum · SQLite (padrão, trocável por MySQL) · PHPUnit

## Como rodar

Pré-requisitos: PHP 8.3+ (extensões `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`) e Composer.

```bash
git clone <url-do-repositorio>
cd laravel-mini-erp
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

No Windows (PowerShell), troque `cp` por `copy`. O arquivo `database/database.sqlite` é criado pela migration se não existir.

A API fica em `http://127.0.0.1:8000/api`. O seeder cria os usuários `admin@example.com` e `vendedor@example.com` (senha `password`, apenas para uso local), 10 clientes e 20 produtos.

### Usando MySQL

No `.env`, troque `DB_CONNECTION=mysql` e informe `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`; depois rode `php artisan migrate --seed`.

## Testes

```bash
php artisan test
```

Cobrem autenticação, CRUD de clientes e produtos, validações e a regra de estoque (incluindo que o pedido recusado não altera o estoque nem cria registros).

Dois testes de concorrência só rodam em MySQL (no SQLite são ignorados): `StockLockTest` prova que o `lockForUpdate` faz uma segunda conexão esperar a linha do produto, e `ConcurrentOrdersTest` dispara 8 pedidos simultâneos (um processo PHP por pedido) para um produto com estoque 3 e confere que exatamente 3 são aceitos, 5 recebem 422, o estoque termina em 0 e nenhum pedido fica pela metade. Sem o `lockForUpdate`, o segundo teste falha. Use um banco vazio dedicado:

```bash
mysql -uroot -e "CREATE DATABASE mini_erp_test"
DB_CONNECTION=mysql DB_DATABASE=mini_erp_test php artisan test
```

## Endpoints

Todas as rotas, exceto `login`, exigem o header `Authorization: Bearer <token>`. Envie sempre `Accept: application/json`.

| Método | Rota | Descrição |
|---|---|---|
| POST | `/api/login` | Devolve o token (limite de 5 tentativas/minuto) |
| POST | `/api/logout` | Revoga o token atual |
| POST | `/api/register` | Cadastro público (cria sempre um vendedor; limite de 5/minuto) |
| POST | `/api/forgot-password` | Envia o link de redefinição (resposta igual exista o e-mail ou não) |
| POST | `/api/reset-password` | Redefine a senha com o token recebido e revoga os tokens antigos |
| GET/POST | `/api/customers` | Lista (paginada) / cria cliente |
| GET/PUT/PATCH/DELETE | `/api/customers/{id}` | Detalha / atualiza / remove (DELETE retorna 409 se o cliente tem pedidos) |
| GET/POST | `/api/products` | Lista (paginada) / cria produto |
| GET/PUT/PATCH/DELETE | `/api/products/{id}` | Detalha / atualiza / remove |
| GET | `/api/orders`, `/api/orders/{id}` | Lista / detalha pedidos |
| GET/POST/PUT/PATCH/DELETE | `/api/users`, `/api/users/{id}` | Gestão de usuários e perfis (somente `admin`) |
| POST | `/api/orders` | Cria pedido e dá baixa no estoque |

### Exemplo

Capturas reais da API local (login, listagem, pedido criado, pedido recusado por falta de estoque e a suíte de testes):

![Login](docs/img/01-login.png)
![Listar produtos](docs/img/02-listar-produtos.png)
![Criar pedido](docs/img/03-criar-pedido.png)
![Estoque insuficiente](docs/img/04-estoque-insuficiente.png)
![Testes](docs/img/05-testes.png)

Painel web (`/painel.html`), uma página única sem build que consome a própria API: login, criação de pedido e listas de pedidos e produtos.

![Painel](docs/img/06-painel.png)

Os mesmos passos com `curl`:

```bash
# 1. login
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
# {"token":"1|abc..."}

# 2. criar pedido
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"customer_id":1,"items":[{"product_id":1,"quantity":2}]}'
```

Resposta (201):

```json
{
  "data": {
    "id": 1,
    "customer_id": 1,
    "status": "pending",
    "total": "20.00",
    "items": [{ "product_id": 1, "quantity": 2, "unit_price": "10.00" }]
  }
}
```

Estoque insuficiente (422):

```json
{ "message": "Estoque insuficiente para Produto X (disponível: 1).", "errors": { "items": ["..."] } }
```

## Estrutura

```
app/Http/Controllers/Api/   controllers (Auth, Customer, Product, Order)
app/Http/Requests/          validação (Form Requests)
app/Http/Resources/         formato das respostas JSON
app/Models/                 Customer, Product, Order, OrderItem (relacionamentos Eloquent)
database/                   migrations, factories e seeder
tests/Feature/              testes da API
```

## Perfis de permissão

Cada usuário tem um `role`: `admin` ou `seller` (padrão). As regras ficam em *Policies* (`app/Policies`) e são aplicadas nos Form Requests e nos controllers; quem não pode recebe **403**.

| Ação | `seller` (vendedor) | `admin` |
|---|---|---|
| Listar/ver produtos, clientes e pedidos | ✅ | ✅ |
| Criar pedido | ✅ | ✅ |
| Cadastrar cliente | ✅ | ✅ |
| Alterar/excluir cliente | ❌ | ✅ |
| Criar/alterar/excluir produto | ❌ | ✅ |
| Gerir usuários e perfis | ❌ | ✅ |

O `role` não está no `#[Fillable]` do `User`: ele só é definido pelo `UserController`, que exige perfil de admin. A senha é gravada com hash e nunca aparece nas respostas. Trocar a senha ou o perfil de um usuário revoga os tokens dele, e um admin não pode excluir nem rebaixar a si mesmo (409). O seeder cria `admin@example.com` e `vendedor@example.com`, ambos com a senha `password` (uso local).

## Notas

- Os e-mails de redefinição de senha usam o driver `log` por padrão (`MAIL_MAILER=log`): o link aparece em `storage/logs/laravel.log`. Para enviar e-mail de verdade, configure um SMTP no `.env`.
- O painel web é intencionalmente simples (HTML + JavaScript puro). Ele cobre login e pedidos; a gestão de produtos, clientes e usuários é feita pela API.
- O cadastro público está aberto: qualquer pessoa pode criar uma conta de vendedor. Em produção, restrinja ou desligue essa rota.
