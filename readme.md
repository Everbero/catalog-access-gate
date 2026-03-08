# Catálogo Access Gate

Plugin WordPress para **controlar o acesso a uma página de downloads de catálogos após o envio de um formulário do Elementor**.

O plugin libera o acesso através de **cookie no navegador** e impede que usuários acessem a página de downloads diretamente sem preencher o formulário.

---

# Funcionalidades

* Liberação de acesso após envio de formulário do **Elementor Pro**
* Controle de acesso via **cookie**
* Bloqueio de acesso direto à página de downloads
* Redirecionamento automático para página definida
* Configuração de validade do cookie
* Página de downloads marcada como **noindex**
* Header adicional **X-Robots-Tag** para evitar indexação
* Interface simples de configuração no painel WordPress

---

# Fluxo de funcionamento

1. O usuário preenche o formulário do Elementor.
2. O plugin detecta o envio do formulário.
3. Um cookie é gravado no navegador do usuário.
4. O Elementor redireciona o usuário para a página de downloads.
5. Enquanto o cookie estiver válido, o usuário pode acessar a página.
6. Se tentar acessar sem cookie, o acesso é bloqueado ou redirecionado.

---

# Requisitos

* WordPress 6+
* Elementor
* Elementor Pro (necessário para usar os hooks de formulário)

---

# Instalação

1. Copie a pasta do plugin para:

```
wp-content/plugins/catalog-access-gate
```

2. Ative o plugin no painel do WordPress:

```
Plugins → Catálogo Access Gate
```

3. Acesse as configurações em:

```
Configurações → Catálogo Access Gate
```

---

# Configuração

No painel do plugin configure:

### Nome do formulário

Informe o **nome do formulário exatamente como está no Elementor**.

Exemplo:

```
Download de Catálogo
```

### Página de downloads protegida

Selecione a página onde estão os catálogos.

Essa página ficará protegida pelo plugin.

### Página de redirecionamento

Página para onde o usuário será enviado caso tente acessar sem autorização.

Normalmente é a **página do formulário**.

### Validade do cookie

Número de dias que o acesso permanecerá liberado.

Exemplo:

```
30 dias
```

---

# Configuração no Elementor

No widget **Form** do Elementor:

### 1. Definir nome do formulário

Campo:

```
Form Name
```

Exemplo:

```
Download de Catálogo
```

### 2. Configurar redirecionamento

Em:

```
Actions After Submit
```

Adicione:

```
Redirect
```

E informe a URL da página de downloads.

---

# Segurança

O plugin utiliza duas camadas para evitar acesso indevido:

### Controle de acesso por cookie

A página de downloads só pode ser acessada se o cookie estiver presente.

### Proteção contra indexação

A página protegida recebe:

```
noindex
nofollow
noarchive
```

Além do header:

```
X-Robots-Tag: noindex, nofollow, noarchive
```

Isso impede que buscadores como Google indexem a página.

---

# Limitações

Este plugin **não é um sistema de DRM**.

Ele evita acesso público casual, mas não impede que alguém compartilhe diretamente o arquivo do catálogo se possuir o link.

Para maior segurança recomenda-se também:

* proteger arquivos no servidor
* usar URLs assinadas
* ou servir arquivos via PHP

---

# Estrutura do plugin

```
catalog-access-gate
│
├─ catalog-access-gate.php
│
├─ includes
│  ├─ class-cag-plugin.php
│  ├─ class-cag-admin.php
│  ├─ class-cag-elementor.php
│  ├─ class-cag-access-control.php
│  └─ class-cag-helpers.php
```

---

# Possíveis melhorias futuras

* proteção também dos arquivos PDF
* múltiplos formulários liberando acesso
* whitelist de IP
* tempo de expiração em horas
* log de acessos
* integração com CRM
* tokens de acesso ao invés de cookie

---

# Autor

3X Web Desenvolvimento Digital