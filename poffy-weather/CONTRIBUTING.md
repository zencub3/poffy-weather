# Working together

Each collaborator clones the repository and follows the [setup guide](README.md).
The repository owner must grant GitHub collaborator access for direct pushes;
contributors without access can work from a fork and open a pull request.

Start work from an updated `main`, with your current changes committed or stashed:

```sh
git switch main
git pull --ff-only
git switch -c feature/your-task
```

Keep frontend work in `resources/`, HTTP routes in `routes/`, and backend logic in
`app/`. Agree on API request/response shapes before connecting a page to a new
endpoint. Add database changes as new migrations, and add shared environment
settings to `.env.example` with safe defaults.

Before sharing a change, run these commands from the application folder:

```sh
composer check
git status
```

Review and stage the files for your task, then commit and push your branch:

```sh
git add path/to/changed-file
git commit -m "Describe the change"
git push -u origin feature/your-task
```

Open a pull request on GitHub and ask the other collaborator to review it. Mention
what changed and how you checked it. Commit dependency lockfiles when dependencies
change. Keep `.env`, `vendor/`, `node_modules/`, generated assets, logs, and your
local SQLite database out of commits; the project ignore rules cover these files.

After pulling someone else's changes, run `composer setup` when dependencies or
setup data changed. Run `php artisan migrate` for new database migrations and copy
any new `.env.example` settings into your own `.env`.
