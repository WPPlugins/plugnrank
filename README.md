# PlugnRank para WordPress

- [Introdução](#introdução)
- [Requisitos](#requisitos)
- [Instalação](#instalação)
    - [Gerar o arquivo zip do plugin](#gerar-o-arquivo-zip-do-plugin)
    - [Enviar o plugin para o WordPress](#enviar-o-plugin-para-o-wordpress)
- [Configuração](#configuração)
    - [Gerar a chave no PlugnRank](#gerar-a-chave-no-plugnrank)
    - [Salvar a chave no WordPress](#salvar-a-chave-no-wordpress)
    - [Substituir uma chave perdida](#substituir-uma-chave-perdida)
- [Como ler a página de status](#como-ler-a-página-de-status)
    - [Correções com um clique](#correções-com-um-clique)
    - [Avisos no painel](#avisos-no-painel)
- [Dados enviados ao PlugnRank](#dados-enviados-ao-plugnrank)
- [Desinstalação](#desinstalação)

## Introdução

O PlugnRank publica artigos no blog pela API REST do WordPress. Este plugin adiciona uma página **PlugnRank** ao painel do WordPress. A página mostra se o blog está conectado ao PlugnRank, lista cada problema encontrado e explica como corrigi-lo.

O plugin só consegue ler o status da conexão no PlugnRank. Ele nunca altera nada no PlugnRank. No WordPress, ele pode alterar três configurações, e só depois que um administrador confirma a correção.

## Requisitos

- WordPress 6.4 ou mais recente
- PHP 7.4 ou mais recente
- Um usuário do WordPress com a função Administrador, porque a página do plugin exige a permissão `manage_options`
- O site já criado no PlugnRank, em uma conta que seja dona do site

## Instalação

### Gerar o arquivo zip do plugin

O repositório tem arquivos de desenvolvimento que não devem ir para o blog. O arquivo `.gitattributes` marca esses arquivos como `export-ignore`, e o `git archive` deixa todos de fora. Para gerar o zip, rode na raiz do repositório:

```shell
git archive --format=zip --prefix=plugnrank/ -o plugnrank.zip HEAD
```

O zip tem uma única pasta `plugnrank/`, com o arquivo `plugnrank.php` na raiz dela. O WordPress usa o nome dessa pasta como diretório do plugin.

### Enviar o plugin para o WordPress

1. No painel do WordPress, vá em **Plugins > Adicionar novo plugin**.
2. Clique em **Enviar plugin** e escolha o arquivo `plugnrank.zip`.
3. Clique em **Instalar agora** e depois em **Ativar plugin**.

O item **PlugnRank** aparece no menu do painel.

## Configuração

O plugin precisa de uma chave para ler o status do blog no PlugnRank. Cada chave pertence a um único site do PlugnRank.

### Gerar a chave no PlugnRank

1. No PlugnRank, abra o site e vá na aba **Geral**.
2. No grupo **Integração CMS**, encontre a linha **Plugin do WordPress** e clique em **Gerar chave**.
3. Clique no botão de copiar ao lado da chave. A chave começa com `pnr_`.

A linha **Plugin do WordPress** só aparece depois que o PlugnRank libera o plugin para o site. Se ela não aparecer, peça a liberação ao suporte do PlugnRank.

O PlugnRank mostra a chave uma única vez e guarda apenas um hash dela. Só o dono do site pode gerar a chave. Pessoas convidadas para o site não veem o botão **Gerar chave**.

### Salvar a chave no WordPress

1. No painel do WordPress, abra o menu **PlugnRank**.
2. Cole a chave no campo **Chave do PlugnRank**.
3. Clique em **Salvar chave**.

A página recarrega e roda todas as verificações com a nova chave.

### Substituir uma chave perdida

Se você perder a chave, gere outra. No PlugnRank, clique em **Gerar nova chave** na linha **Plugin do WordPress** e confirme. A chave antiga para de funcionar na hora. Depois, salve a nova chave no WordPress como explicado em [Salvar a chave no WordPress](#salvar-a-chave-no-wordpress).

## Como ler a página de status

O topo da página **PlugnRank** mostra um destes resultados:

| Resultado | Significado |
|---|---|
| **Conectado ao PlugnRank** | Todas as verificações passaram. O PlugnRank consegue publicar neste blog. |
| **Conectado, com avisos** | O PlugnRank consegue publicar, mas alguma configuração prejudica os artigos publicados, como a falta de uma página de posts. |
| **Não conectado** | Pelo menos um erro impede o PlugnRank de publicar. |

Abaixo do resultado, cada problema aparece em um cartão marcado como **Erro** ou **Aviso**. O cartão explica o problema e lista os passos em **Como corrigir**. Quando uma tela de configurações do WordPress resolve o problema, o cartão tem o botão **Abrir configuração**, que leva até ela. As verificações que passaram ficam em uma seção recolhida no fim da página.

Com a chave, o plugin verifica o lado do PlugnRank:

- A chave é válida, o PlugnRank responde e o plugin está liberado para o site.
- O WordPress está conectado ao site no PlugnRank.
- O endereço em que o PlugnRank publica é o mesmo endereço deste blog.
- A última verificação da conexão e a última publicação no PlugnRank não falharam.

O plugin também verifica o próprio blog:

- O blog usa HTTPS.
- As senhas de aplicativo estão disponíveis, e a senha criada pelo PlugnRank ainda existe.
- O usuário que o PlugnRank usa para publicar pode publicar posts e enviar imagens.
- A API REST responde.
- Os links permanentes usam o nome do post. Links simples ou numéricos, como `/id123`, não passam nesta verificação.
- Quando a página inicial é uma página fixa, existe uma página de posts, para o blog ter uma página que lista os artigos.
- Os mecanismos de busca podem indexar o blog.
- O plugin de SEO escolhido no PlugnRank está ativo.

As verificações do WordPress rodam toda vez que a página abre, então uma configuração corrigida aparece na hora. A resposta do PlugnRank fica guardada por 5 minutos. Para consultar o PlugnRank de novo antes disso, clique em **Verificar novamente**.

### Correções com um clique

Três problemas têm o botão **Corrigir automaticamente**. Cada correção pede confirmação antes de alterar qualquer coisa:

| Problema | O que a correção faz |
|---|---|
| Links permanentes | Muda os links permanentes para **Nome do post** (`/%postname%/`). Os endereços dos posts existentes mudam. |
| Falta a página de posts | Reutiliza a página com o slug `blog`, ou cria a página "Blog", e define essa página como página de posts. |
| Blog escondido dos mecanismos de busca | Desmarca a opção **Evitar que mecanismos de busca indexem este site**. |

### Avisos no painel

O plugin também mostra um aviso nas telas **Painel** e **Plugins** em dois casos:

- Nenhuma chave foi salva.
- A última verificação encontrou um erro que impede a publicação.

O aviso tem um link para a página **PlugnRank**.

## Dados enviados ao PlugnRank

O plugin consulta `https://app.plugnrank.com/api/plugin/v1/status` e envia apenas a chave salva. Nenhum outro dado do WordPress é enviado. A consulta acontece quando um administrador abre a página **PlugnRank** e a resposta guardada tem mais de 5 minutos, ou quando ele clica em **Verificar novamente**.

Para usar outro endereço do PlugnRank, como um servidor de homologação, defina `PLUGNRANK_API_URL` no `wp-config.php`:

```php
define('PLUGNRANK_API_URL', 'https://staging.plugnrank.example');
```

## Desinstalação

Desative o plugin e depois exclua o plugin em **Plugins**. A exclusão apaga a chave salva, a resposta guardada do PlugnRank e o resultado da última verificação. Ela não desfaz as correções, então os links permanentes, a página de posts e a opção dos mecanismos de busca continuam como estão. A chave continua válida no PlugnRank até você gerar uma nova.
