# Extensão BIBLIAAPI para Chrome/Edge

MVP da extensão de navegador da BIBLIAAPI. A primeira entrega troca a nova aba por uma experiência bíblica leve: versículo do dia, busca por referência, copiar texto e atalhos para o site.

## Objetivo do MVP

- Criar presença diária da BIBLIAAPI no navegador.
- Usar endpoints públicos do app/leitor, sem exigir chave de API no primeiro uso.
- Validar interesse antes de publicar na Chrome Web Store.

## Recursos

- Nova aba com versículo do dia em ACF.
- Busca por referência no formato `jo 3:16`, `sl 23`, `romanos 8:28`.
- Copiar versículo formatado.
- Abrir a referência no leitor web.
- Atalhos para Bíblia, conta, integrar e WordPress.

## Instalação local

1. Abra `chrome://extensions` ou `edge://extensions`.
2. Ative o modo de desenvolvedor.
3. Clique em "Carregar sem compactação".
4. Selecione a pasta `browser-extension`.

## Gerar pacote


Use o script abaixo para gerar o ZIP local da extensao:

```powershell
powershell -ExecutionPolicy Bypass -File tools/package-browser-extension.ps1
```

Saida esperada:

```text
dist/bibliaapi-browser-extension-0.1.0.zip
```

O script valida o Manifest V3, confere arquivos obrigatorios, exige os icones da extensao e gera o ZIP com `manifest.json` na raiz.

## Próximos passos

- Favoritos sincronizados com conta BIBLIAAPI.
- Tooltip em páginas para referências bíblicas detectadas.
- Configuração de versão bíblica.
- Screenshots da nova aba para as lojas.
- Publicação na Chrome Web Store e Microsoft Edge Add-ons.
