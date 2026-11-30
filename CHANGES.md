## Převedení na PHP 8.5

Tady jsem jen rozchodil celý projekt na novém php 8.5.
Především šlo o nahrazení částí kódu, který v 8.5 už neexistuje a o vyčištění deprecated kusů kódu, který bude postupně z php odstraněn.

Momentálně je aplikace spustitelná na 8.5 a linter nehlásí žádné chyby.

Dál by to chtělo převést ostatní kódy na typovou kontrolu, upravit příslušně třídy na novější syntax a pod.

## Urychlení query

Doplněno o dva nové indexy, urychlí se tím hledání a sortování.
Dále jsem opravil n+1 problém převedením na batch query.

## Co dál

### Struktura kódu
- Převést na MVC pattern - vidím promíchaně html, php a sql.
- Doplnit repository pattern pro volání databází.

### Infrastruktura
- Nevidím žádně testy ani přípravu 
- Zavést phpstan a dostat se na co nejvzšší level, zvlášť po zavedení 8.5,typovou kontrolu.
- Nevím, jestli jsou příslušné dockery produkční, ale asi bych to převedl na php-fpm s nginx loadbalancerem a využil opcache.
- Zavést sniffer a nějaký code style - vzhledem k phpstan napřiklad slevomat.

### Kvalita kódu
- V kódu jsem spravoval přímé volání OS. kritická bezpečnostní chyba, lze nahradit funkcemi php. Navís se obávám, že to v kontaineru nebude fungovat správně.
- Odstranit globální a superglobální proměnné a použít dependency injection.
- Projít sql dotazy, našel jsem možnost sql injection
