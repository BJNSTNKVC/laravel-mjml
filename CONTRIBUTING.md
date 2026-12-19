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

Install the PHP dependencies with:

```bash
docker compose exec php composer install
```

Once they are installed, the PHP container serves a Testbench app on http://localhost:8000, or on the `APP_PORT` set
in `.env`. Preview emails there while building them, in a playground of your own kept in `workbench/` and set up in a
`testbench.yaml` that takes the place of the committed `testbench.yaml.dist`. Git ignores both, so the playground stays
local.

To use other ports, or a user ID other than `1000`, copy `.env.example` to `.env` and change the values there.

Stop the containers with:

```bash
docker compose --profile browser --profile coverage --profile node down
```

## Checks

Fix the code style with:

```bash
docker compose exec php composer format
```

Check the code style, refactorings and static analysis with:

```bash
docker compose exec php composer check
```

Apply the refactorings it suggests with:

```bash
docker compose exec php composer refactor
```

Run the tests, the tests with coverage, or the browser tests with:

```bash
docker compose exec php composer test
```

```bash
docker compose --profile coverage run --rm coverage composer test:coverage
```

```bash
docker compose exec php composer test:browser
```

The tests with coverage fail unless every line in `src` is covered. Browse the report in `build/coverage/index.html` to
see what is missing.

Browser tests need the browser container running.

## Components

Everything about a component lives in its own folder in `src/Components`, named after its tag without `mj-`. Child tags
share the folder of their parent, so `<x-mj-social>` and `<x-mj-social-element>` look like this:

```
src/Components/Social
├── docs
│   └── README.md
├── resources/views
│   ├── social.blade.php
│   └── social-element.blade.php
├── Tests
│   ├── Browser
│   ├── Feature
│   ├── Fixtures
│   └── Unit
└── View/Components
    ├── Social.php
    └── SocialElement.php
```

Nothing has to be registered by hand. The package finds the classes and names each tag after its class, so
`SocialElement` becomes `<x-mj-social-element>`. Only `Mjml` goes without the `mj-`. Views are loaded as
`mjml::social-element`, and the test suites pick up the tests.

## Comparing with MJML

Components are tested against the output of MJML itself. Each fixture is an `.mjml` file in a `Fixtures` folder, with
MJML's output next to it in an `.html` file of the same name. A test passes its path to `assertMatchesMjml()`, from the
`ComparesWithMjml` trait, which renders the same markup with the package's components and reports every difference
except formatting.

Node.js is only needed to generate the `.html` files, never to run the tests. Start its container and install MJML with:

```bash
docker compose --profile node up -d
```

```bash
docker compose exec node npm ci
```

Generate the `.html` files after adding or changing a fixture with:

```bash
docker compose exec node npm run fixtures
```

Commit them along with the fixture, and never edit them by hand.

To move to a newer MJML, install it, generate the files again and review what changed with `git diff`:

```bash
docker compose exec node npm install --save-dev --save-exact mjml@latest
```

## Laravel versions

Test against Laravel 12 or 13 by switching the installed version:

```bash
docker compose exec php composer update --with "laravel/framework:^12.0"
```

```bash
docker compose exec php composer update --with "laravel/framework:^13.0"
```
