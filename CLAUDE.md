# CLAUDE.md – CV Kanalpublicering

Sammanhang för kommande sessioner. Läs också README.md och docs/.

## Vad det är

WordPress-tillägg för **cyklavandra.se** (tema Avada, WPML sv/no, AIOSEO, Wordfence, Mailchimp for WP). Man skriver ett **utskick** en gång och får utkast i flera kanaler: Mailchimp-nyhetsbrev, blogginlägg, Facebook och Instagram. **Inget publiceras automatiskt utan godkännande.** Mailchimp och blogg blir utkast. Facebook och Instagram blir utkast i WordPress och går ut först när en person klickar **Schemalägg**, minst 15 minuter fram.

Användare: Pär (admin) och Sarah (Redaktör). Verktyget kräver `edit_others_posts`, inställningarna kräver `manage_options`.

## Status (december 2026)

- **I drift på cyklavandra.se** sedan 0.4.1 (2026-11-23). Senaste release är **v0.5.9** (2026-11-29, PR #14). Uppdateringar sker via GitHub-releaser under Tillägg.
- **Mailchimp och blogg fungerar på riktigt**: kampanjutkast och testmejl är kontrollerade i Gmail (även på mobilen), och blogginlägget publiceras med knappen i statusrutan (0.5.7). Claude-rutan används med nyckeln från AI-sök.
- **Facebook och Instagram** (fas 2, 0.2.0) är bara testade lokalt med mockad Graph API. **Meta-appen är inte skapad än**, och det är inte kontrollerat att @cyklavandra.se är ett professionellt konto kopplat till FB-sidan (docs/meta-installation.md). Pärs Facebook-konto är admin för sidan; alternativ A (Graph API Explorer) är rekommenderat.
- Instagram har varit inaktivt sedan juli 2026. Bion har cyklavandra.se och linktr.ee/cyklavandra.se. Där ska en fast länk **Aktuellt → https://cyklavandra.se/aktuellt** in (görs för hand).

## Sajten

- Resor är **vanliga sidor** (ingen egen post type) med taggar: `cykla`/`vandra`, `sjalvguidad`, månader, nivå `bike1`–`bike4`/`hike1`–`hike4`. Inga ACF-fält. Dagar och land står bara i sidtexten, därav rutan Resefakta (`_cvkp_days`, `_cvkp_nights`, `_cvkp_country`, `_cvkp_label`).
- Resornas utvalda bilder är oftast **1200×630 JPEG** (1.9:1). Sidtexten har större egna foton, och det är därför man väljer Instagram-bild per resa.
- Publika REST API:t (`/wp-json/wp/v2/...`) går att läsa utan inloggning för att kolla taggar, sidor och bilder.

## Husstil

- **Nyhetsbrev:** logga överst. Länken till resan ligger i **"Läs mer" sist i varje stycke, aldrig på rubriken.** Den vanliga footern ligger kvar. Svenska, **ni-form**.
- **Instagram:** personliga texter, gärna en hälsning från någon i teamet (Anders, Ingrid, Sarah, Pär). **3–5 hashtaggar.** Länkar går inte att klicka, så texten hänvisar till "länken i vår bio → Aktuellt".
- **Facebook:** länkinlägg till blogginlägget.

## Mailchimp

Lista `aacb39e5d3`, server `us1`, avsändare `nyhetsbrev@cyklavandra.se`, betalt konto (ingen referral-badge). Samma kampanj uppdateras så länge den har status `save`. Ett nätverksfel vid kontrollen ska ge ett fel, inte en dubblett.

## Säkerhet: repot är PUBLIKT

- API-nycklar och tokens får **aldrig** in i koden, testerna eller commit-meddelanden. De läses från `wp-config.php` (`CVKP_MAILCHIMP_API_KEY`, `CVKP_META_PAGE_TOKEN`, valfritt `CVKP_META_APP_SECRET`) eller från inställningssidan.
- Logga eller visa aldrig token. Meta-anropen skickar den som `access_token`-parameter, och felmeddelanden får inte innehålla URL:en.

## Kod

- PHP **7.4+** (ingen `match`, `?->`, `str_contains`, namngivna argument eller union types). WordPress 6.0+. CI kör `php -l` på 7.4 och 8.3.
- Allt användargränssnitt och alla kommentarer på svenska. Prefix `cvkp`/`CVKP_`.
- `includes/class-mailing.php`: innehållstypen `cvkp_utskick`, redigeringsvyn och `run()` (skapar utkasten).
- `includes/class-social.php`: FB/IG-förslag, utkast, `schedule()`, `cancel()`, cron `cvkp_instagram_publish`, statusvy. Status i `_cvkp_facebook`/`_cvkp_instagram`: `none`, `scheduled`, `publishing`, `published` eller `failed`, plus `draft` och `scheduled`, som är en ögonblicksbild av det som godkändes.
- `includes/class-meta.php`: Graph API (standard v24.0, går att ändra i inställningarna). `includes/class-instagram-images.php`: beskurna JPEG-kopior i `uploads/cvkp-instagram/`.
- `includes/class-wpml.php` och `wpml-config.xml`: resor och blogginlägg hanteras alltid på standardspråket.
- Menyn: tillägget ligger under den gemensamma menyn **Cykla&Vandra** (`cyklavandra-meny.php`, samma fil kopieras oförändrad till alla våra tillägg – Bokningsformulär, AI-sök m.fl.; ändras den ska alla kopior uppdateras och `VERSION` höjas). Kortet på översikten läggs till via filtret `cyklavandra_verktyg`; ikon `assets/icon.svg` i samma stil som de andra.
- **Admin-gränssnittet (`class-admin-ui.php`, 0.4.0)**: i menyn Cykla&Vandra finns bara raden **Kanalpublicering** (CPT:ns `all_items`), som öppnar listan med utskick. Överst finns flikarna **Utskick | Inställningar**, och fliken Inställningar ser bara administratörer. Inställningssidan (`admin.php?page=cvkp-settings`) är registrerad under menyn men döljs med `remove_submenu_page` i `admin_head`. Görs det tidigare ger sidan "Du har inte behörighet". Längst ner på alla tilläggets sidor står versionsnumret (`admin_footer_text`).
- **Claude-rutan (`class-claude.php`, 0.5.0, fyller hela formuläret)**: under titeln i ett utskick (`edit_form_after_title`) finns fälten ingress och länkar. Knappen **Fyll i utskicket** är gråad med texten "Ge utskicket ett namn först" tills titeln (det interna namnet) är ifylld (Pär, 0.5.5). Varje länk slås upp till en sida (`url_to_postid`, annars `get_page_by_path`; WPML-länkar mappas till den svenska sidan), och texten blir sidans **två första stycken** (`first_paragraphs()`, minst 80 tecken och 8 ord per stycke). Avadas bild-, galleri- och videokortkoder tas bort med sitt innehåll, eftersom det är bildadresser (`MEDIA_SHORTCODES`). Det felet syntes på sajten i 0.5.0. Övriga kortkoder blir styckebrytningar, och SEO-texten används **inte** (Pärs önskemål). Resans automatiska etikett visas inte när den bara är typen ("Vandring"), och blogginlägget visar ingen etikett alls (0.5.1). Claude skriver alla texter i **ett** anrop med strukturerad utdata (`output_config.format` json_schema, fälten i `CVKP_Claude::FIELDS`): ingress (bara om rutans ingress är tom – en egen ingress vinner), ämnesrad, förhandstext, överrubrik, rubrik, rubrik och text före resorna, blogg-utdrag samt Facebook- och Instagram-text (hälsning från den som är vald i Hälsning från, länkraden från inställningarna och 3–5 hashtaggar). Med i underlaget är rubrik och ämnesrad om de redan finns, rabattkoden och vem som hälsar. JS fyller **bara tomma fält** och markerar dem med grönt (`.cvkp-filled`). Rabattkoden skrivs aldrig av Claude, och inga påhittade fakta får förekomma. Anropet är rå HTTP med `wp_remote_post`, som i AI-sök, eftersom SDK:n kräver Composer och PHP 8. Det har `effort: medium`, utelämnat `thinking`, `fallbacks: "default"` med betan `server-side-fallback-2026-07-01` och hanterar `stop_reason: refusal`. Nyckeln läses i ordningen `CVKP_ANTHROPIC_API_KEY`, `CVAI_API_KEY`, `cvai_options['api_key']`. Test: `tests/local/claude.php`.
- **Osparade ändringar i webbläsaren (admin.js, 0.5.3)**: formuläret i ett utskick sparas i `localStorage` medan man skriver. Det gäller alla `cvkp[...]`-fält, titeln, Claude-rutans fält, TinyMCE-editorerna och reselistan som HTML. Nyckeln är `cvkp-utskick-<användare>-<id>`, och för nya utskick `-nytt`, eftersom de får ett nytt id varje gång. Kopian skapas först när något ändras: input/change, en mutation i reselistan, skrivande i editorerna eller händelsen `cvkp:changed` från Claude-rutan. Den återställs automatiskt om den är nyare än utskickets senaste sparning (`modified`) och högst 14 dagar gammal, med en notis och knappen "Släng ändringarna". Vid sparning märks kopian `submitted` och behålls. När sidan laddats om kontrolleras att titel, ämnesrad, förhandstext, rubrik, Facebook- och Instagram-text samt antalet resor kom med. Gjorde de det tas kopian bort, annars återställs allt med en röd notis. Ett nytt utskick har sin kopia under `-nytt` med `postId`, som kontrolleras på det sparade utskickets sida. Förhandsgranskningen (`formtarget=_blank`) räknas inte. Pär önskade detta efter att fälten tömts när han lämnat sidan.
- **Emoji och äldre databaser (0.5.4)**: på cyklavandra.se kan postmeta inte lagra fyrbytestecken (emoji som 🚲 👋), eftersom tabellen har teckenkodningen utf8. Då vägrar WordPress spara HELA värdet utan felmeddelande. Det tömde utskicket när Claude skrev emoji i ämnesraden. **Spara alltid utskickets meta med `CVKP_Mailing::store_meta()`**: den kodar emoji till `&#x…;` (`encode_meta()`) och kontrollerar att värdet sparades. Läs med `decode_meta()`; `get_data()` och `CVKP_Social::get_state()` gör det redan. Misslyckas sparningen visas ett felmeddelande. Test: `tests/local/emoji.php` och `cvkp_mock_utf8` i mocken.
- **Blogginlägget (0.5.6)**: resornas bilder visas i originalstorlek när den är högst 1600 px, annars i storleken "large" (`CVKP_Trip_Data::image_size()`). Storleken "large" är bara 1024 px på sajten, och utvalda bilder är 1200 px. Inlägget får den första resans bild som utvald bild, för bloggflödet och förhandsvisningen vid delning, men den visas inte överst i inlägget, eftersom den redan är första bilden i texten. Det styrs av Avadas sidinställning `_fusion['show_first_featured_image'] = 'no'` (`CVKP_Mailing::hide_featured_image()`), och övriga `_fusion`-värden lämnas orörda. Det fungerar bara om sajten inte använder en Avada-layout som ersätter inläggsmallen. Test: `tests/local/blog.php`.
- **Publicera blogginlägget (0.5.7)**: i statusrutan finns knappen **Publicera blogginlägget** så länge inlägget inte är publicerat. Den kräver `publish_posts`, frågar först och skickar formuläret med `cvkp_publish_blog` (`CVKP_Mailing::publish_blog()`). Inlägget publiceras som det ser ut i WordPress, så ändringar som gjorts där behålls, och det sker med `wp_update_post` så att adressen skapas. Ett inlägg som var schemalagt i WordPress får dagens datum. Efteråt visar statusrutan länken till det publicerade inlägget, och Facebook kan schemaläggas, eftersom länken då är publik. Facebook publiceras aldrig automatiskt när bloggen publiceras.
- **Adressen i mejlets footer (0.5.8)**: Gmail gör adressen till blå kartlänkar på egen hand. Mallen har ingen länk där. Osynliga tecken (`unlinkable()`) räckte inte, eftersom Gmail då länkade orden ett och ett. Adressen ligger i `<span class="cvkp-address">`, och `<style>` har regler som ger sådana länkar footerns färg utan understrykning: `.cvkp-address a`, `u + #body .cvkp-address a` för Gmail, `#MessageViewBody` för Outlook.com och `a[x-apple-data-detectors]` för Apple. `<body id="body">` krävs för Gmail-regeln. Mailchimp behåller `<style>`-blocket, vilket är kontrollerat i ett riktigt testmejl. Adressen kan fortfarande gå att klicka på i vissa appar, men ser ut som vanlig text. Adressen är en inställning (Adress i footern); sajten använder det sparade värdet, så ändringar görs där. Standardvärdet är `Kvarnvägen 3A / 90320 Umeå / Sweden` – postnumret före orten.
- **Rundade hörn (0.5.9)**: resornas bilder i nyhetsbrevet har `border-radius:10px`, samma som bilderna på sajten (uppmätt i Chromium). Outlook för Windows visar dem fortfarande med raka hörn, eftersom den ignorerar `border-radius`.
- **Uppdateringar (`updater.php`)**: en kopia av Bokningsformulärs uppdaterare (bevisat fungerande på sajten), där bara namnen är ändrade: klassen `CVKP_Updater`, transienten `cvkp_github_release`, åtgärden `cvkp_check_update` och bilagan `cv-kanalpublicering.zip`. Huvudet har `Update URI: https://github.com/cyklavandra-se/cv-kanalpublicering`. `.github/workflows/release.yml` skapar tagg och release när `Version:` ändras på `main`. **Ny version: höj `Version:` (och `CVKP_VERSION`) och pusha till main. Inga taggar för hand** – molnsessioner får inte pusha taggar. Repot måste vara publikt. Ikoner: `assets/icon.svg` och PNG i 128 och 256 px. Filer som inte ska med i zip-filen markeras med `export-ignore` i `.gitattributes`.
- `bin/build-zip.sh` bygger zip-filen för uppladdning. Mappen i zip-filen måste heta `cv-kanalpublicering/`.

## Testa

Ingen riktig Mailchimp eller Meta här. Från molnmiljön är `*.api.mailchimp.com`, `graph.facebook.com` och wordpress.org blockerade, men GitHub-kloner av WordPress fungerar. Se `tests/local/README.md`: WordPress 6.8 med SQLite, `cvkp-mock.php` (simulerar API:erna och loggar anropen), `setup.php` och `flow.php` (hela flödet inklusive felfall). Gränssnittet går att klicka igenom med Playwright mot `php -S`.

## Arbetssätt

- Fråga innan något skickas eller publiceras på riktigt. Skapa inte PR utan att bli ombedd.
- **GitHub** (sedan december 2026): de inbyggda `mcp__github__`-verktygen finns inte längre. Använd `gh api` med REST, t.ex. `gh api -X POST repos/Cyklavandra-se/cv-kanalpublicering/pulls -f title=… -f head=claude/… -f base=main -f body=…`, CI med `gh api repos/…/commits/<sha>/check-runs` och releasen med `gh api repos/…/releases/latest`. `gh pr`, `gh release list` m.fl. fungerar inte (GraphQL är spärrat).
- **Slå bara ihop när Pär ber om det** (`gh api -X PUT repos/Cyklavandra-se/cv-kanalpublicering/pulls/<n>/merge -f merge_method=merge -f sha=<head-sha>`). Kontrollera först att CI är grönt och att det inte finns några konflikter. Kontrollera efteråt att releasen fick zip-filen (ladda ner den och kolla versionen och att `.claude`/`tests` saknas). `.claude/settings.json` (Pärs, 2026-11-23) tillåter fortfarande det gamla `mcp__github__merge_pull_request`; ändra inte behörighetsfilen själv. Stoppar Auto-läget sammanslagningen, fråga Pär.
- Efter en sammanslagen PR: `git merge --ff-only origin/main` på arbetsgrenen och pusha den, ingen force-push.
- Ändra aldrig ett publicerat blogginlägg från tillägget.
