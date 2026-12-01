# Cassino

Plataforma com site, painel administrativo e área de afiliados. Sobe com Docker.

As pastas são `home` (site), `backoffice` (admin) e `partners` (afiliados).

## Instalar

Em um servidor novo, com Docker e Docker Compose:

```bash
git clone https://github.com/Jamilabrao/main-cassino.git
cd main-cassino
bash install.sh
```

O script pede o nome do site, os domínios, o e-mail e a senha do administrador. Ele não apaga uma base que já esteja em uso.

Se a instalação parar no meio:

```bash
bash install.sh --continue
```

## Atualizar

Baixa o código novo, instala dependências e aplica migrations. Usuários, saldos e jogadas permanecem.

```bash
git pull
bash update.sh
```

## Versão

O número da release fica no arquivo `VERSION`, na raiz do projeto. Depois de cada instalação ou atualização, a versão aplicada é gravada em `.install/version` no servidor. Esse arquivo local não entra no GitHub.

Para publicar uma atualização, aumente o número em `VERSION` antes de enviar o código.
