# Pro studenty – e-learning a Výuka v učebně

PHP 8 + MySQL systém Kamila Kopeckého (hosting pipni).

- `studenti/` – celý systém: e-learning (www.kopeckykamil.cz/studenti) i Výuka v učebně
- `vyuka/` – vstupní bod pro www.kopeckykamil.cz/vyuka (načítá kód ze `studenti/`)

Aktuální verze je v `studenti/VERSION`, přehled změn v `studenti/CHANGELOG.md`.

## Nasazení

Nahrajte obsah složek `studenti/` a `vyuka/` na hosting. **Nepřepisujte** `studenti/app/config.php` ani složku `studenti/storage/` – obsahují přístupy k databázi a nahrané soubory. Databáze se po nahrání nové verze aktualizuje sama (migrace v `studenti/app/migrations.php`).

Nová instalace: `studenti/install/` (vytvoří `app/config.php` podle `app/config.sample.php`).
