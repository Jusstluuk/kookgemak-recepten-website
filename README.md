# Kookgemak (PHP / MySQL)

Kookgemak is een receptenwebsite met:
- een homepagina met uitgelichte recepten
- een receptenpagina met zoeken en filters (client-side)
- een detailpagina met stappen, ingrediënten, nutrition en related recepten
- een admin-paneel voor CRUD (toevoegen/bewerken/verwijderen)
- login met role-check (admin-only)
- dark mode (via `localStorage`)

## Inhoud
- [Benodigdheden](#benodigdheden)
- [Installatie & opstarten (XAMPP)](#installatie--opstarten-xampp)
- [Databaseconfiguratie](#databaseconfiguratie)
- [Pagina’s / routes](#pagina--routes)
- [Gebruikersrollen](#gebruikersrollen)
- [Bestandsstructuur](#bestandsstructuur)
- [Notities / beperkingen](#notities--beperkingen)

## Benodigdheden
- PHP (bijv. XAMPP)
- MySQL/MariaDB
- Browser

## Installatie & opstarten (XAMPP)
1. Plaats deze folder in XAMPP webroot (bijv. `htdocs/Test1`).
2. Start Apache en MySQL.
3. Open de website via:
   - `http://localhost/Test1/index.php`

## Databaseconfiguratie
Er zijn 2 database-connectoren in het project:

### 1) `db_connect.php`
Bestand: `db_connect.php`

Verbindt met de recepten database:
- `database`: `kookgemak`
- host: `localhost`
- user: `root`
- pass: leeg (zoals in je huidige code)

### 2) `db_login.php`
Bestand: `db_login.php`

Verbindt met de login database:
- `database`: `login`
- host: `localhost`
- user: `root`
- pass: leeg

> Zorg dat beide databases bestaan en de tabellen bevatten zoals hieronder.

## Database schema (verwacht)
Op basis van de queries in de PHP bestanden heeft de recepten-database o.a. deze tabellen nodig:

### `kookgemak` (recepten)
- `gerechten`
  - kolommen die gebruikt worden: `id`, `titel`, `beschrijving`, `duur`, `kcal`, `image`, `categorie_id`, `country_id`
- `categorieen`
  - kolommen: `id`, `naam`
- `landen`
  - kolommen: `id`, `naam`

### `login` (accounts)
- `users`
  - kolommen: `id`, `username`, `password` (bcrypt hash), `role`

## Pagina’s / routes
- **`index.php`**: Home + uitgelichte recepten + carousel + navigatie.
- **`recepten.php`**: Receptenoverzicht met filters, sortering en zoeken (in JS).
- **`detail.php?id=...`**: Detailpagina van 1 recept + nutrition + stappen + related.
- **`login.php`**: Login formulier.
- **`logout.php`**: Logout (session destroy).
- **`admin.php`**: Admin panel: lijst van recepten + search + acties.
- **`toevoegen.php`**: Admin-only: recept toevoegen.
- **`bewerk.php?id=...`**: Admin-only: recept bewerken.
- **`verwijder.php?id=...`**: Admin-only: recept verwijderen.

## Gebruikersrollen
- Default check in admin pages:
  - alleen wanneer `$_SESSION['username']` gelijk is aan `admin` (case-insensitive) wordt toegang verleend.
- Login zet:
  - `$_SESSION['user_id']`
  - `$_SESSION['username']`
  - `$_SESSION['role']` (en stuurt door naar `admin.php` als role `admin` is)

## Bestandsstructuur
- `index.php`
- `recepten.php`
- `detail.php`
- `login.php`
- `logout.php`
- `admin.php`
- `toevoegen.php`
- `bewerk.php`
- `verwijder.php`
- `db_connect.php`
- `db_login.php`
- `img/` (receptafbeeldingen)

## Notities / beperkingen
- Op `detail.php` worden ingrediënten en stappen momenteel deels **op basis van categorie** gegenereerd als placeholder (er is geen losse ingrediënten- of stappen-tabel geïmplementeerd).
- Favorites worden opgeslagen in de browser via `localStorage` (`kookgemak-favs`).
- De receptenfilters in `recepten.php` werken client-side op basis van alle recepten die bij page-load worden opgehaald.

---

Als je de database nog niet hebt aangemaakt, maak dan eerst de tabellen en vul een paar recepten/categorieën/landen en een admin-user (met bcrypt hash) zodat login en recepten werken.
