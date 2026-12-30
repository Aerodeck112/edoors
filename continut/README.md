# Conținutul public conservat al edoors.ro

Instantaneu al site-ului existent, preluat exclusiv din surse publice (pagini, API-ul public WordPress, fișiere media) la 30.12.2026.
Nu conține baze de date, conturi, cereri de la clienți sau alte date private.

- `crawl/` – paginile HTML publice și `index.jsonl` (URL, cod de stare, titlu) – dovada stării inițiale.
- `wpjson/` – răspunsurile API-ului public (pagini, listă media).
- `media-index.jsonl` – fișierele media cu URL-ul vechi și amprenta SHA-256.
- `media-originale/` – fișierele originale, nemodificate.

Reconstrucție: `php artisan edoors:import-media continut` apoi `php artisan edoors:import-content continut` (vezi docs/GHID-IMPORT.md).
