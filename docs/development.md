---
description: Setting up a local Koel development environment, running the dev server, testing, linting, and contributing.
---

# Local Development

## Koel

:::tip Code Wiki
It's highly recommended to take a look at Koel's
[Code Wiki](https://codewiki.google/github.com/koel/koel) to have a better understanding of the code.
:::

Koel is built with Laravel and Vue.js, and as such, it requires a PHP environment to run.
There are multiple ways to set up a PHP development environment, but if you're on macOS,
the easiest way is probably to use [Laravel Herd](https://herd.laravel.com/).
You will also need [Node.js](https://nodejs.org/) and [pnpm](https://pnpm.io/) to build the client application.
For more requirements, refer to the [Requirements section](./guide/getting-started#requirements).

### Running the Local Webserver

First, clone the repository and install the dependencies:

```bash
git clone https://github.com/koel/koel.git
cd koel
composer install
pnpm install
```

You can now start the development server with `composer dev`:

```bash
composer dev
```

A development version of Koel should now be available at `http://localhost:8000` with full HMR support.
Every change you make to the client application will be reflected in the browser immediately.

`composer dev` runs `php artisan dev`, which starts the web server, a queue worker, and Vite. On macOS and Linux with Node.js 22.13 or later, each one gets its own tab in the terminal; elsewhere their output is shown together.

### Running With Docker

The included `Dockerfile` and `Makefile` run Koel in a container with PHP 8.4 and Node.js 22.
The container serves the production build and rebuilds assets when files change.

```bash
cp .env.example .env
make setup          # Build the image, install dependencies and seed the database
make dev            # Start at http://localhost:8000 (alias: make up)
make logs           # Follow the container logs
make down           # Stop the containers (alias: make stop)
```

Other targets:

```bash
make build          # Build the koel/web image
make install-deps   # Install Composer and Node dependencies into the Docker volumes
make migrate        # Run migrations
make data           # Recreate the DB with admin + demo data, then import the search index
make hot-rm         # Remove public/hot so assets are served from public/build
make shell          # Open a shell in the container
make test           # Front-end and back-end tests (or make test-front / make test-backend)
```

Run `make help` for the full list.

`make data` wipes the database and rebuilds it with the default admin
(`admin@koel.dev` / `KoelIsCool`) plus demo users, songs, albums, radio stations,
and podcasts covering the different roles. It then rebuilds the search index.
It runs in a one-off container and does not need `make dev` to be running.

### Testing, Linting, Static Analysis, etc.

```bash
# PHP-related code quality tasks
composer test        # Run the PHP test suite
composer cs          # Run code style checker
composer cs:fix      # Run code style fixer
composer analyze     # Run PHP static analysis

# Client code quality tasks
pnpm run build       # Build a production version of the client application
pnpm run test        # Unit testing
pnpm run check       # Format + lint + type check
```

## Koel Docs

Of course, you are welcome to contribute to Koel Docs (this documentation) as well!
Koel’s documentation is built with [VitePress](https://vitepress.dev/) and stored under the `docs` directory in the same repository as Koel.
To start the VitePress instance, use the following command:

```bash
pnpm docs:dev
  vitepress v1.0.0

  ➜  Local:   http://localhost:5173/
  ➜  Network: use --host to expose
  ➜  press h to show help
```

The documentation should now be available at `http://localhost:5173`.
For more information on how to work with VitePress, check out its [official website](https://vitepress.dev/).

