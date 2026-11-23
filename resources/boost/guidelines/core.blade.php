## Laravel SEO MCP

- `isapp/laravel-seo-mcp` is the site connector of the SEO MCP Hub. The hub has the MCP server and all SEO tools. The hub reads the site data of the project through the read-only contract API of the package at `/seo-mcp`. The package has no MCP server, no tools and no commands.
- The hub sends the token of `SEO_MCP_TOKEN` in the `X-SeoMcp-Token` header. Without a token, the package registers no contract routes.
- The package has five data contracts. The project supplies its own data through `SitemapProvider`, `ContentProvider` and `HtmlRenderer`. The project binds them in a service provider.
- `LocaleProvider` gives the site locales. `PromptProvider` gives the project prompts. Both are always bound. The defaults read `seo-mcp.locales` and the `*.md` files of `seo-mcp.prompts.path`.
- The package gives the contracts. The project adapts to them. Do not ask the package for config that fits one project. Write the project logic in the project implementation of the contract.
- On a Statamic 6 site, a driver in the package binds `ContentProvider`, `HtmlRenderer`, `LocaleProvider` and, with a supported sitemap addon, `SitemapProvider`. A project binding wins. The same rule is true for the driver: bind your own `EntryLocaleResolver`, `EntryContentExtractor` or `SeoResolver` for the structure of the site.
- `seo-mcp.markets` gives the keyword markets of the site to the hub. `SitemapProvider::url()` gives the public URL of the sitemap file.
- Always activate the `seo-mcp-development` skill when you implement or bind one of the data contracts, set the keyword markets, connect the site to the hub, upgrade from 0.x or from 1.0 to 1.1, or test the contracts with `AssertsSeoMcpContracts`.
- If the skill is unavailable, read `vendor/isapp/laravel-seo-mcp/resources/boost/skills/seo-mcp-development/SKILL.md` before you make changes.
