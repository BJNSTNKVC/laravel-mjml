# Contributing

## Local development

Everything needed to work on the package runs in Docker. Start the containers with:

```bash
docker compose up -d
```

Include the browser used by browser tests with:

```bash
docker compose --profile browser up -d
```

Watch the browser live through noVNC on http://localhost:7900, or on the `SELENIUM_VNC_PORT` set in `.env`.

Open a shell in the PHP container with:

```bash
docker compose exec php sh
```

Once the PHP dependencies are installed, the PHP container serves a Testbench app on http://localhost:8000, or on the
`APP_PORT` set in `.env`. Preview emails there while building them, in a playground of your own kept in `workbench/`
and set up in `testbench.yaml`. Git ignores both, so the playground stays local.

To use other ports, or a user ID other than `1000`, copy `.env.example` to `.env` and change the values there.

Stop the containers with:

```bash
docker compose --profile browser --profile coverage down
```
