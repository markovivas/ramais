# Ramais - Gestão Simplificada

Plugin WordPress para gerenciar e exibir a lista de ramais telefônicos da intranet com busca rápida, layout moderno integrado ao tema e armazenamento em banco de dados MySQL.

**Versão atual:** `2.2.1`

---

## Funcionalidades

### Frontend (`[lista_ramais]`)
- **Busca inteligente:** pesquisa em tempo real sem diferenciação de acentos ou maiúsculas/minúsculas (inclusive por números formatados com ou sem hífen) e botão para limpar a busca.
- **Filtros em cascata:** selecionar uma **Secretaria** atualiza automaticamente o seletor de **Setor** com apenas os setores vinculados a ela; clicar no badge de uma Secretaria na tabela também aplica o filtro.
- **Ordenação e paginação:** ordenação crescente/decrescente pelas colunas **Ramal**, **Responsável**, **Secretaria** e **Setor**, com sincronização dos filtros e página na URL.
- **Cópia rápida:** clicar diretamente sobre o número do ramal copia para a área de transferência e exibe o aviso `Copiado: XXXX-XXXX`.
- **E-mail em popover:** a coluna **E-mail** exibe um ícone discreto de envelope que revela o endereço clicável (`mailto:`) ao passar o mouse, focar ou clicar.
- **Visual limpo e acessível:** linhas zebradas suaves, transformação automática em cartões no mobile (`<= 768px`), suporte ao modo **Alto Contraste** (`body.alto-contraste`) do tema `intranet-3c` e carregamento condicional de assets apenas onde o shortcode é utilizado.

### Painel Administrativo (`Ramais`)
- **CRUD completo:** adicionar, pesquisar, editar inline e excluir ramais diretamente em **Ramais** (`admin.php?page=ramais-gestao`), restrito a usuários com permissão `manage_options`.
- **Exportar CSV:** gera o download de `ramais-YYYY-MM-DD.csv` com BOM UTF-8 para abertura correta de acentos no Excel, além de opção para baixar um arquivo modelo (`modelo-ramais.csv`).
- **Importar CSV:** importa planilhas `.csv` nos modos **Adicionar aos existentes** (ignorando duplicados) ou **Substituir toda a lista atual** (via transação SQL), com detecção automática de separador (`,` ou `;`), remoção de BOM e conversão de codificação (`Windows-1252` → `UTF-8`).

---

## Armazenamento

Os registros são armazenados nativamente no banco de dados do WordPress na tabela `{$wpdb->prefix}ramais_gestao` (criada automaticamente via `dbDelta`), com os campos:

- `id` (chave primária autoincremento)
- `ramal` *(obrigatório)*
- `responsavel` *(obrigatório)*
- `secretaria` *(obrigatório)*
- `setor` *(obrigatório)*
- `email` *(opcional; validado quando preenchido)*

---

## Uso

### Shortcode
Adicione o shortcode abaixo em qualquer página ou post:

```text
[lista_ramais]
```

Para definir a quantidade de itens por página (padrão `100`, máximo `500`):

```text
[lista_ramais per_page="50"]
```

### Estrutura esperada na importação CSV
Arquivo `.csv` com as colunas (separadas por `,` ou `;`):

```csv
Ramal,Responsavel,Secretaria,Setor,Email
32397100,Nome do Responsável,SARH,Portaria,contato@exemplo.gov.br
```

---

## Estrutura do Plugin

```text
ramais/
├── assets/
│   ├── css/
│   │   ├── admin-ramais.css
│   │   └── ramais.css
│   └── js/
│       ├── admin-ramais.js
│       └── ramais.js
├── includes/
│   ├── class-ramais-admin.php
│   ├── class-ramais-database.php
│   └── class-ramais-frontend.php
├── templates/
│   ├── admin-tabela.php
│   └── lista-ramais.php
├── ramais-gestao.php
└── README.md
```

---

## Requisitos
- WordPress 5.0 ou superior
- PHP 7.4 ou superior

## Créditos
Desenvolvido por Marco Antonio Vivas.
