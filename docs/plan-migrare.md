# edocumentare.md: plan de migrare WordPress → Laravel

Status: draft pentru decizie. Ultima actualizare: 2026-12-15.

## 1. Ce am verificat (și ce nu)

- **Site-ul live (edocumentare.md)**: nu am putut să-l citesc din sesiune. Proxy-ul de rețea respinge conexiunea (403). Structura de mai jos se bazează pe ce ai spus tu (site pe WordPress). Trebuie confirmate: tema, pluginurile, URL-urile existente, volumul de conținut.
- **Repo `vadikonline1/edocumentare`**: era gol (fără niciun commit). Am pornit scheletul Laravel aici.
- **Repo `vadikonline1/verificare-stadiu-dosar`**: este un **plugin WordPress** (`vsd-plugin.php`, versiunea 1.0.9), nu o aplicație Laravel. Concluzii:
  - Folosește `$wpdb`, `wp_remote_post`, transient-uri, `wp_ajax_*`, cron WP și pagini de admin WP.
  - **amoCRM**: doar outbound. Creează lead-uri (`POST /api/v4/leads`) și notițe (`POST /api/v4/leads/notes`), plus câmpuri custom. **Nu există webhook-uri amoCRM primite.** Sincronizarea bidirecțională trebuie construită de la zero.
  - **Paynet**: nu există nicio referință în cod.
  - **Parsarea dosarelor** (`includes/class-vsd-pdf-parser.php`, `includes/class-vsd-matcher.php`): regex pe textul extras din PDF-urile ordinelor ANC. Clasa de parsare e izolată de WP (comentariul spune „fără dependențe de $wpdb”), deci se poate porta direct. Am făcut asta în `app/Services/Dosar/`.
  - **Telegram**: bot cu webhook (`telegram_webhook.php`).

## 2. Recomandare: Laravel, cu migrare pe faze

**Recomand Laravel**, dar nu o rescriere bruscă a site-ului. Motivele:

1. **Cerințele tale nu sunt un site de conținut**. Sunt un sistem: conturi de clienți, ancheta, servicii, plăți, sincronizare CRM, provisionare de email, automatizare. În WordPress fiecare din ele ar fi un plugin care se bate cu celelalte. În Laravel sunt module pe același model de date.
2. **Logica de dosare există deja în PHP curat** (parsare, matching), fără WP. Se portează aproape copy-paste.
3. **Plățile Paynet și sincronizarea amoCRM cer job-uri, retry-uri și webhook-uri** (cozi, idempotență). Laravel le are nativ. În WP ai WP-Cron, care nu e fiabil pentru asta.
4. **Crearea de adrese de email automată** cere API către providerul de mail. Asta e mai ușor de controlat dintr-un serviciu dedicat decât dintr-un plugin WP.

**Ce pierzi / riscuri** (de luat în calcul):
- Conținutul existent, URL-urile și SEO-ul actual trebuie păstrate. Fără redirect-uri 301 și sitemap nou, pierzi trafic organic. Asta e riscul principal, nu tehnologia.
- Editarea de conținut pentru tine/echipă trebuie să rămână confortabilă. De aceea propun un admin panel (Filament) pentru tot, inclusiv pagini și articole.
- Costul de întreținere crește: deploy, backup, monitorizare. Dacă nu ai pe cineva care să se ocupe, WP rămâne mai simplu pe termen scurt.

**Varianta de rezervă** (dacă vrei să rămâi pe WP acum): păstrezi WP pentru site-ul public și construiești serviciul de dosare/plăți/CRM ca aplicație Laravel separată, legată prin API. E mai puțin integrat, dar reduce riscul migrării SEO.

## 3. Arhitectură propusă

```
edocumentare.md (Laravel 13, PHP 8.3)
├── Site public: pagini, servicii, articole (Blade + Tailwind), sitemap, schema JSON-LD
├── Panou admin: Filament (pagini, servicii, clienți, anchete, plăți, sincronizare, setări)
├── Modul Dosare (app/Services/Dosar): parser PDF ordine, normalizare cod dosar, matching
├── Modul Anchete: creare anchetă → provisionare alias email → sync CRM
├── Modul Email (app/Services/Mail): alias „fantomă” cu redirecționare către contact@
├── Modul CRM (app/Services/Crm): client amoCRM, webhook-uri primite, sync bidirecțional
├── Modul Plăți (app/Services/Payments): Paynet, webhook-uri, status comenzi
└── Cozi: Redis + Horizon (sau database queue la început). Toate apelurile externe sunt job-uri.
```

Principii:
- **Fiecare apel extern** (amoCRM, Paynet, provider mail) e un job cu retry, backoff și idempotency key.
- **Webhook-urile primite** se salvează întâi în tabel (raw payload), apoi se procesează asincron. Așa nu pierzi evenimente.
- **Sincronizarea bidirecțională** are o sursă de adevăr per câmp și un marcaj `updated_at` + `external_version`, ca să evităm bucle infinite.

## 4. Alias-uri email „fantomă” (nume.prenume@edocumentare.md)

Cerința: la crearea anchetei pentru „Vadim Purici” se creează `vadim.purici@edocumentare.md`. Toate mesajele merg la `contact@edocumentare.md`. Nimeni nu se poate loga pe el și nu poate trimite de pe el.

**Cum funcționează tehnic** (depinde de providerul tău de mail, de confirmat):

- **Opțiunea A: forwarder per alias.** Providerul are API pentru reguli de redirecționare (ex. Cloudflare Email Routing, Google Workspace, cPanel). Creăm o regulă `vadim.purici@ → contact@`. E cea mai curată variantă.
- **Opțiunea B: catch-all + reguli în aplicație.** Un catch-all trimite tot la un webhook (ex. Cloudflare Email Worker sau Mailgun/Postmark inbound). Aplicația decide: alias cunoscut → redirect la contact@, altfel → respinge. Mai flexibilă, dar necesită un receptor de email.
- **Răspunsurile**: `contact@` răspunde din contul real. Când răspunzi unui mesaj primit pe alias, răspunsul pleacă din `contact@`, nu din alias. Aliasul rămâne doar pentru primire.
- **Coliziuni de nume**: dacă există deja `vadim.purici`, adăugăm sufix (`vadim.purici2`). Regula e în `App\Services\Mail\AliasNamer`.
- **Dezactivare**: la închiderea anchetei, aliasul se dezactivează (nu se șterge, ca să nu se reatribuie).

Ce trebuie să-mi spui: **ce provider de mail folosești acum pentru edocumentare.md** (cPanel, Google Workspace, Cloudflare, altul). Fără asta nu pot alege opțiunea A sau B.

## 5. Parsarea dosarelor

Ce am portat din pluginul WP în `app/Services/Dosar/PdfOrderParser.php`:
- extragerea numărului ordinului (`1234/P`), a datei (`dd.mm.yyyy`), a datei din numele fișierului;
- extragerea codurilor de dosar din linii, în cele două formate din PDF-uri (`(123/2022)` cu „Copii minori”, și `cod RD: 123/2022`);
- normalizarea codului (`52316 / RD / 2024` → `52316/RD/2024`), cu deduplicare.

`App\Services\Dosar\DosarCode` compară codurile după număr + an, ignorând segmentul `RD`. Așa `5231/2024` nu se potrivește cu `52316/2024`, ca în plugin.

**Ce mai trebuie făcut**: teste pe PDF-uri reale (eșantion anonimizat), ca să verificăm că regex-urile nu pierd dosare. Logica e portată, nu re-validată pe date reale.

## 6. amoCRM bidirecțional

Stare actuală: doar outbound (creare lead + notițe). Plan:
1. Autentificare OAuth2 cu refresh token salvat criptat.
2. **Webhook-uri amoCRM** pentru lead/contact modificat → endpoint Laravel → coadă.
3. **Outbound**: din aplicație către amoCRM la creare/actualizare anchetă.
4. **Conflicte**: o singură sursă per câmp (ex. statusul dosarului vine din aplicație; datele de contact din amoCRM). Documentăm mapping-ul în `config/crm.php`.

Trebuie verificat în contul tău amoCRM: ce evenimente sunt disponibile pentru webhook pe planul tău și cum sunt configurate integrările existente.

## 7. Plăți Paynet

Nu există nimic în cod. Plan:
- Client Paynet (sandbox întâi), creare de plată pentru o anchetă/serviciu.
- Webhook/callback Paynet → actualizare status plată → declanșare job (ex. activare anchetă, trimitere factură).
- **Nu am verificat încă documentația API Paynet din această sesiune.** Endpoint-urile, semnătura callback-urilor și modul de sandbox trebuie confirmate din documentația oficială înainte de implementare.

## 8. SEO și indexare

- Sitemap automat (XML) și robots.txt generate din aplicație.
- Title, meta description, canonical și JSON-LD (Organization, Service, FAQ, Article) generate din modelul de date.
- Redirect-uri 301 din toate URL-urile vechi WP (lista se face din sitemap-ul actual).
- **Ping imediat la indexare**: trimitem sitemap-ul la Google Search Console și folosim IndexNow pentru Bing/Yandex. **Atenție**: Google nu oferă un API de indexare generală. Indexing API e permis doar pentru JobPosting și BroadcastEvent. Pentru restul paginilor, viteza de indexare depinde de crawl, de linkuri interne și de sitemap. Nu pot garanta indexare „instant” în Google, și nu vreau să promit asta.

## 9. Faze

| Fază | Conținut | Rezultat |
|---|---|---|
| 0 | Confirmare: provider mail, acces Paynet sandbox, acces amoCRM, lista URL-urilor WP, decizia WP vs Laravel | Decizie luată |
| 1 | Schelet Laravel, Filament, modul Dosare portat + teste, modele (Anchetă, Client, Serviciu, Plată) | Parser testat pe PDF-uri reale |
| 2 | Alias email automat la crearea anchetei (provider ales) | Alias creat/dezactivat din admin |
| 3 | amoCRM bidirecțional (outbound + webhook-uri) | Sync verificat în staging |
| 4 | Paynet (sandbox → producție) | Plată → status → activare |
| 5 | Site public: pagini, servicii, articole, SEO automat, redirect-uri 301 | Site nou în staging, comparație cu WP |
| 6 | Cutover: DNS, redirect-uri, monitorizare, rollback plan | WP scos din trafic |

Fazele 1–4 se pot face fără să atingem site-ul WP. Faza 5–6 e riscul de SEO, deci o faci doar după ce staging-ul e verificat.

## 10. Ce am nevoie de la tine (decizii)

1. **Migrăm pe Laravel** (recomandare) sau rămânem pe WP cu serviciul separat?
2. **Providerul de mail** pentru edocumentare.md.
3. **Acces Paynet** (cont merchant + sandbox) și documentația API primită de la ei.
4. **Acces amoCRM** (integrare cu client_id/secret) și lista câmpurilor folosite.
5. **Lista URL-urilor WP** (sitemap.xml exportat) și ce pluginuri ai pe site.

## 11. Deploy: Docker și shared hosting

Cerința: aplicația trebuie să ruleze atât în Docker, cât și pe shared hosting. Consecințele de arhitectură:

**Ce cer Laravel 13 și aplicația** (din `vendor/laravel/framework/composer.json` și `composer.json`):
- PHP ^8.3 și extensiile ctype, filter, hash, mbstring, openssl, session, tokenizer. Toate sunt standard pe shared hosting cu PHP 8.3 (cPanel).
- Driver-ele implicite sunt `database` pentru sesiune, cache și coadă. **Nu e nevoie de Redis.** Horizon cere Redis, deci nu îl folosim pe shared hosting. Dacă volumul crește, îl adăugăm doar pe Docker.
- Baza de date: MySQL 8 în Docker și pe shared hosting. SQLite rămâne pentru dezvoltare locală.

**Docker** (fișiere în repo):
- `Dockerfile`: multi-stage. Dependențele PHP fără dev, build Vite într-un stage separat, imaginea finală `php:8.3-apache` cu document root în `public/`.
- `docker-compose.yml`: servicii `app`, `worker` (`queue:work`), `scheduler` (`schedule:run` la minut), `mysql` 8.4.
- `.dockerignore` exclude `.env`, `vendor`, `node_modules` și `.git`, ca secretele să nu ajungă în imagine.
- **Stare**: `docker compose config` validează. Nu am putut construi imaginea în sesiune, pentru că daemon-ul Docker nu rulează aici. Build-ul real trebuie verificat pe mașina ta sau în CI.

**Shared hosting (cPanel)**:
- Document root: setezi în cPanel domeniul să arate spre `~/edocumentare/public`. Codul rămâne în afara `public_html`.
- Dependențele PHP se instalează local (`composer install --no-dev --optimize-autoloader`) și se urcă împreună cu `vendor/`. Serverul nu are nevoie de Composer. Dacă ai SSH și Composer, poți instala direct pe server.
- Assets-urile Vite se construiesc local (`npm run build`) și se urcă `public/build/`. Nu e nevoie de Node pe server.
- Cron la fiecare minut: `php ~/edocumentare/artisan schedule:run` și `php ~/edocumentare/artisan queue:work --stop-when-empty --max-time=55` (coada procesată prin cron, fiindcă shared hosting-ul nu rulează procese în fundal).
- Permisiuni de scriere pentru `storage/` și `bootstrap/cache/`.
- `.env` se creează pe server, nu se urcă din repo.

**Implicație pentru alias-uri email și amoCRM**: providerul de mail trebuie să aibă API accesibil din ambele medii (ieșire HTTPS). Shared hosting-ul permite de obicei apeluri HTTPS outbound, dar trebuie verificat.

**Ce nu știu încă**: versiunea PHP a shared hosting-ului tău (trebuie să fie 8.3 sau mai nou), tipul de cPanel și dacă ai SSH. Întreabă-ți providerul sau spune-mi tu, și verific.
