# Assets WordPress.org (plugin `bibliaapi`)

Coloque aqui os arquivos finais exigidos pelo diretório oficial:

- `icon-128x128.png`
- `icon-256x256.png`
- `banner-772x250.png`
- `banner-1544x500.png`
- `screenshot-1.png`
- `screenshot-2.png`
- `screenshot-3.png`

Esses arquivos são validados por `tools/wordpress-org-release.sh` antes da publicação.

Fluxo:

1. gerar/atualizar assets nesta pasta;
2. validar localmente:
   - `bash tools/wordpress-org-release.sh`
3. publicar após aprovação:
   - `EXECUTE_RELEASE=true WP_ORG_USERNAME=... WP_ORG_PASSWORD=... bash tools/wordpress-org-release.sh`

Checklist rápido antes de publicar:

- conferir se `Version` em `bibliaapi.php` = `Stable tag` em `readme.txt`;
- atualizar changelog no `readme.txt`;
- validar screenshots e assets finais (sem placeholder);
- confirmar credenciais SVN e slug `bibliaapi`;
- executar validação em dry-run (sem `EXECUTE_RELEASE=true`).

