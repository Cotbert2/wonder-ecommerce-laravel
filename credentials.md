# Credentials

Accounts and service access for the local environment started with `docker compose up -d`. Every value below comes from the seeders in `database/seeders` and from `docker-compose.yml`, so it is already public in this repository. None of it is valid outside a local environment.

Do not add real secrets here. The keys in `.env` (application, Reverb and JWT) are generated on each machine at the first start and must never be committed.

## Store accounts

All of them use the password `secreto123`.

| Email | Role |
|---|---|
| `admin@nexo.test` | Administrator |
| `bodega@nexo.test` | Warehouse keeper |
| `ana@nexo.test` | Customer |
| `luis@nexo.test` | Customer |

## Team accounts

Each team member has one account per role on their institutional inbox, through subaddressing (`user+role@espe.edu.ec`). They use the same password, `secreto123`. The role suffix is the value stored in the database, so it stays in Spanish.

| Member | Administrator | Warehouse keeper | Customer |
|---|---|---|---|
| Luis Alejandro Montúfar Calvache | `lamontufar+administrador@espe.edu.ec` | `lamontufar+bodeguero@espe.edu.ec` | `lamontufar+cliente@espe.edu.ec` |
| Mateo Jaren Garcia Galarza | `mjgarcia14+administrador@espe.edu.ec` | `mjgarcia14+bodeguero@espe.edu.ec` | `mjgarcia14+cliente@espe.edu.ec` |
| Diana Carolina Guerra Coronel | `dcguerra2+administrador@espe.edu.ec` | `dcguerra2+bodeguero@espe.edu.ec` | `dcguerra2+cliente@espe.edu.ec` |
| Leonel Alejandro Tipan Quinto | `latipan10+administrador@espe.edu.ec` | `latipan10+bodeguero@espe.edu.ec` | `latipan10+cliente@espe.edu.ec` |

In development every email goes to Mailpit; none reaches a real inbox.

## Services

| Service | Address | Access |
|---|---|---|
| Store | http://localhost:8000/tienda | Any account above |
| API | http://localhost:8000/api | `POST /api/login` with any account above, then send `Authorization: Bearer <token>` |
| Mailpit | http://localhost:8027 | No login |
| PostgreSQL | `db:5432`, only inside the Docker network | User `ecommerce`, password `ecommerce`, database `ecommerce` |

PostgreSQL is not published to the host. To open a console:

```bash
docker compose exec db psql -U ecommerce -d ecommerce
```

## Restoring the accounts

If someone changed a password, run the user seeders again. They find each account by email and set the password back to `secreto123` without touching any other data:

```bash
docker compose exec app php artisan db:seed --class=UserSeeder
docker compose exec app php artisan db:seed --class=EquipoSeeder
```

To start over from scratch, `php artisan tienda:reiniciar` wipes the database and loads the users, the catalog and a demo week. It asks for confirmation; `--force` skips it.
