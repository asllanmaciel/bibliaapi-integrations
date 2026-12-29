=== BIBLIAAPI ===
Contributors: wp24horas
Donate link: https://bibliaapi.com.br
Tags: bible, scripture, shortcode, church, study
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exiba versiculos, capitulos e buscas da BIBLIAAPI em sites WordPress por shortcodes.

== Description ==

BIBLIAAPI conecta sites WordPress a API publica da BIBLIAAPI para publicar versiculos, capitulos e resultados de busca com cache local.

O plugin foi pensado para igrejas, blogs, ministerios, estudos biblicos, paginas devocionais e conteudos que precisam inserir textos biblicos sem copiar manualmente.

Recursos iniciais:

* Shortcode de versiculo.
* Shortcode de capitulo.
* Shortcode de busca.
* Configuracao de Base URL.
* Chave de API opcional.
* Cache por transient.
* Estilo discreto e responsivo.
* Shortcode de apoio com URL configuravel.

== Installation ==

1. Envie a pasta `bibliaapi` para `/wp-content/plugins/`.
2. Ative o plugin no painel do WordPress.
3. Acesse `Configuracoes > BIBLIAAPI`.
4. Configure a Base URL e a chave de API.
5. Use os shortcodes em posts, paginas ou widgets.

== External services ==

Este plugin usa a API da BIBLIAAPI (https://bibliaapi.com.br), ou a Base URL configurada, para buscar os textos exibidos pelos shortcodes. A consulta envia a referencia ou o termo buscado e, se configurada, a sua chave de API.

Uma vez por dia, com o plugin ativo, ele tambem envia a esse mesmo endereco: a URL do site, a versao do plugin, a versao do WordPress e se ha uma chave configurada (nunca a chave).

Termos: https://bibliaapi.com.br/termos
Privacidade: https://bibliaapi.com.br/privacidade

== Frequently Asked Questions ==

= Preciso de chave de API? =

Para endpoints protegidos, sim. Crie uma conta na BIBLIAAPI e gere sua chave no painel.

= Quais shortcodes existem? =

`[bibliaapi_versiculo livro="jo" capitulo="3" versiculo="16"]`

`[bibliaapi_capitulo livro="sl" capitulo="23"]`

`[bibliaapi_busca q="amor" limite="5"]`

`[bibliaapi_apoio texto="Apoiar este projeto"]`

= Posso alterar a versao? =

Sim. Use `versao="ACF"` ou configure a versao padrao em `Configuracoes > BIBLIAAPI`.

== Screenshots ==

1. Tela de configuracoes do plugin.
2. Versiculo renderizado em uma pagina.
3. Capitulo renderizado com numeracao.

== Changelog ==

= 0.1.1 =

* Adiciona shortcode de apoio `[bibliaapi_apoio]`.
* Inclui campo de URL de apoio nas configuracoes.
* Ajustes de documentacao para publicacao oficial.

= 0.1.0 =

* Primeira versao publica do plugin.
* Shortcodes para versiculo, capitulo e busca.
* Configuracoes de Base URL, chave de API, versao padrao e cache.

== Upgrade Notice ==

= 0.1.1 =

Atualizacao recomendada com shortcode de apoio e ajustes para publicacao oficial.

= 0.1.0 =

Primeira versao publica do plugin BIBLIAAPI para WordPress.
