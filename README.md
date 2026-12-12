## AtomX CMS

[English](#english) | [Русский](#русский)

### English

AtomX is a fast, modern and sterling Content Management System.

This fork keeps the classic AtomX code base, ported to PHP 8.5 and moved
to a current front-end stack (jQuery 3, HTML5 markup, responsive layout)
instead of the bundles the original shipped with.

#### System Requirements

Newsletter delivery and search indexing run in small batches during ordinary
CMS requests. CLI, cron and operating-system tasks are not required. Without
visits, queued work waits for the next request. The CMS must be able to write
to `sys/tmp` and `sys/cache`. Queue files are protected PHP files; `ATM_JOB_DIR`
can override the queue location. Search indexing uses existing tables and does
not require runtime CREATE, RENAME or DROP permissions. The index updates
gradually; current access rights are checked before displaying results.
Failed tasks remain in `sys/tmp/jobs/failed`; details are recorded in the PHP
error log. No installer or visitor needs a separate `bin` or `docs` directory.

Reverse proxies: set the server environment variable `ATM_TRUSTED_PROXIES`
to a comma-separated list of exact proxy IP addresses (IPv4 or IPv6).
Forwarded scheme and client-IP headers are ignored by default. Configure the
proxy to overwrite `X-Forwarded-Proto` and append the real peer to
`X-Forwarded-For`; keep the application origin inaccessible to public traffic.

* Operating system: Unix, Linux, Windows, Mac OS
* Middleware: PHP 8.5 and MySQL 5.7+ / MariaDB 10.4+ (PDO MySQL driver).
  Developed and tested with PHP 8.5 and MariaDB 11.4.
* PHP extensions: pdo_mysql, mbstring, gd, exif, fileinfo, zip
* Webserver: Apache with Mod Rewrite or Nginx with Rewrite Module.

#### Front-end Stack

* HTML5 markup and UTF-8 encoding on every page - front-end, admin panel
  and installation wizard.
* jQuery 3.7.1, jQuery UI 1.14.1
* jQuery Validate 1.21, jQuery datetimepicker 2.5, jQuery.cookie shim
* Fancybox 3.5.7 galleries
* jsTree 3.3.16 (page tree, menu editor)
* Chart.js 4 on the statistics page (replaces jqplot)
* CodeMirror 5.65 in the template and menu editors
* WysiBB editor (patched for jQuery 3)

#### Steps to Install

* Download the version you need from the [GitHub Releases](https://github.com/Kotyara12345/AtomXCMS-2/releases).
* Unzip the archive to a target www(public_html) folder on your server.
* You may also need to recursively CHMOD the folder(files) /sitemap.xml/, /sys/tmp/, /sys/logs/, /sys/cache/, /sys/avatars/, /sys/files/, /sys/settings/, /sys/plugins/ and /template/ to 755(or 777) if your host doesn't set it implicitly.
* Type http://yourdomain.org/install/ in the browser.
* After the installation rename or delete install directory.

#### Updates and Database Migrations

Super administrators can open **CMS updates** in the admin panel to check the
current GitHub release, release notes and recent commits. When a newer CMS
version is available, the update action downloads the official master archive,
replaces CMS code files and saves copies of replaced files in
sys/tmp/cms_updates/backups.

The update action requires explicit confirmation that a backup of both the
site files and database has been created. It does not replace settings,
uploads, cache, logs, .htaccess, the installation directory or plugin
credentials.

Schema changes are shipped as ordered SQL files in sys/migrations/, named
YYYYMMDD_name.sql. Each migration is applied once and recorded with a SHA-256
checksum in the cms_migrations table. Only one additive or data-preserving
statement is allowed in each file (CREATE, ALTER, INSERT or UPDATE); commands
that delete data or tables are rejected. Always test migrations on a copy of
production data before publishing a release.

#### Nginx

The bundled `.htaccess` carries the pretty-URL rewrite rules and works
on Apache only. On Nginx, add the rule below to the site's `server`
block - inside an existing `location /`, or as a new block if the
configuration has none:

```nginx
location / {
    if (!-e $request_filename) {
        rewrite ^/(.*)$ /index.php?url=$1 last;
    }
}
```

Without it Nginx answers sections like `/news/` or `/foto/` with its own
404 page, never reaching PHP. On OSPanel/OpenServer, put the same lines
into the engine template (`userdata/config/Nginx_*_vhost.conf`) so the
panel keeps them after regenerating the configuration.

#### What Changed in This Fork

* The database layer is rewritten on top of PDO; the legacy mysql_* API
  is gone.
* PHP 8.5 compatibility fixes across the core, admin panel, plugins and
  the installation wizard.
* Sessions use HttpOnly and SameSite cookies, the admin sign-in form is
  protected by a CSRF token and the session id is regenerated on login.
* Passwords are stored with `password_hash()` (bcrypt). Hashes created
  by older versions (md5) keep working and are transparently re-hashed
  on the next successful sign-in.
* Legacy front-end libraries (jqplot, jsTree 1.x, jQuery UI 1.8,
  Fancybox 1.x, old CodeMirror builds) were removed and replaced with the
  stack listed above.
* The default front-end theme is responsive: a mobile viewport meta tag,
  fluid width instead of the fixed 1000-px layout and phone breakpoints
  that stack the menu, search, sidebar, forms and forum tables.
* The admin panel controls HTTP/2 and HTTP/3 for the site (System
  settings → "Server protocols"). HTTP/2 adds an `H2Upgrade` rule to the
  site root `.htaccess`; HTTP/3 advertises `Alt-Svc` via PHP and
  `.htaccess`. Both switches are safe on hostings without support - the
  site simply keeps working over the lower protocol version. Note that
  the protocols themselves are served by the web server: for HTTP/2 it
  must negotiate `h2` over TLS (the `http2` parameter of the `listen`
  directive in Nginx, `Protocols h2 http/1.1` in Apache), and HTTP/3
  requires a server or CDN with QUIC support - configure this in the
  hosting control panel.
* "Force HTTPS" in the same section redirects HTTP requests handled by
  the CMS to HTTPS before the session starts. This keeps one Secure
  session for the public site and the admin panel; enable it only when
  the certificate is valid for the site domain.
* Uploaded images can be converted to WebP (System settings → "Convert
  uploaded images to WebP"). The original JPEG/PNG/GIF file is kept and
  served automatically to browsers without WebP support; animated GIFs
  are left untouched.
* Canonical URLs are configured in SEO settings separately for regular
  pages, pagination pages and search pages. Pagination can point to the
  first page or to the current page; search results can use a query-free
  canonical URL or no canonical tag at all.
* The robots meta tag for search result and pagination pages can be set
  to `index, follow`, `noindex, follow`, `index, nofollow` or
  `noindex, nofollow` in SEO settings.
* Guests and registered users can subscribe to the general newsletter
  about new news and articles from the site sidebar. Registered users
  can also choose individual news and article categories in their
  profile; notifications are sent when a material is published.
* Open Graph markup can be enabled or disabled separately for every
  module and configured with title, description, image and object type.
  Empty title and description values fall back to the page title and
  meta description; `og:url` and `og:site_name` are generated
  automatically.
* The bundled Yandex Metrica plugin inserts a counter tag and shows visits,
  users, page views, bounce rate, average visit duration and traffic channels
  in the admin panel. It supports a custom date range or a period of up to
  3650 days. The OAuth token is stored outside plugin configuration and is not
  committed to Git.

* The admin panel is responsive on phones and tablets: up to 1200 px wide,
  the sidebar becomes an off-canvas menu with a hamburger button, the top menu
  moves into the drawer, forms and lists adapt to the screen width, and
  wide tables switch to stacked cards on phone screens. The desktop layout
  is unchanged.

#### Contributing

* Help on the [Forum](http://atomx.net/forum/).
* Donate to keep [AtomX](http://atomx.net) free.
	* WebMoney:
		* Z320956365350
		* U237030902343
		* R405239497933
* Develop a new plugin.
* Create a new theme.
* Find and report issues.
* Link back to AtomX CMS.

#### Links

* [Site](http://atomx.net)
* [Forum](http://atomx.net/forum/)
* [Documentation](http://atomx.net/stat/category/27/)
* [Github Repository](https://github.com/Kotyara12345/AtomXCMS-2/)
* [GitHub Releases](https://github.com/Kotyara12345/AtomXCMS-2/releases)

Copyright (C) 2026 Alexander Skobyalko / Kotyara12345

---

### Русский

AtomX - быстрая, современная и надежная система управления сайтом.

Этот форк сохраняет классическую кодовую базу AtomX, портированную на
PHP 8.5 и переведенную на актуальный фронтенд-стек (jQuery 3,
HTML5-разметка, адаптивная вёрстка) вместо библиотек, которые
поставлялись в оригинале.

#### Системные требования

* Операционная система: Unix, Linux, Windows, Mac OS
* Серверное ПО: PHP 8.5 и MySQL 5.7+ / MariaDB 10.4+ (драйвер PDO MySQL).
  Разработка и тестирование выполнены на PHP 8.5 и MariaDB 11.4.
* Расширения PHP: pdo_mysql, mbstring, gd, exif, fileinfo, zip

Рассылка и индексация поиска выполняются небольшими порциями при обычных
обращениях к CMS. CLI, cron и планировщик операционной системы не требуются.
Без посещений очередь ждёт следующего запроса. Каталоги `sys/tmp` и
`sys/cache` должны быть доступны PHP для записи. Файлы очереди защищены от
чтения через браузер; путь можно изменить через `ATM_JOB_DIR`.
Индекс обновляется постепенно в существующей таблице, без дополнительных
прав CREATE, RENAME и DROP. Права доступа проверяются перед выдачей результатов.
Неудачные задачи остаются в `sys/tmp/jobs/failed`, ошибки записываются в журнал
PHP. Отдельные каталоги `bin` и `docs` для установки и работы CMS не нужны.
* Веб-сервер: Apache с Mod Rewrite или Nginx с модулем перезаписи.

#### Фронтенд-стек

* HTML5-разметка и кодировка UTF-8 на каждой странице - фронтенд,
  админ-панель и мастер установки.
* jQuery 3.7.1, jQuery UI 1.14.1
* jQuery Validate 1.21, jQuery datetimepicker 2.5, шим jQuery.cookie
* Галереи Fancybox 3.5.7
* jsTree 3.3.16 (дерево страниц, редактор меню)
* Chart.js 4 на странице статистики (вместо jqplot)
* CodeMirror 5.65 в редакторах шаблонов и меню
* Редактор WysiBB (пропатчен под jQuery 3)

#### Шаги установки

* Скачайте нужную версию из [релизов GitHub](https://github.com/Kotyara12345/AtomXCMS-2/releases).
* Распакуйте архив в целевую папку www(public_html) на сервере.
* Возможно, потребуется рекурсивно выставить права (CHMOD) 755 (или 777) на /sitemap.xml/, /sys/tmp/, /sys/logs/, /sys/cache/, /sys/avatars/, /sys/files/, /sys/settings/, /sys/plugins/ и /template/, если хостинг не выставляет их автоматически.
* Откройте в браузере http://yourdomain.org/install/.
* После установки переименуйте или удалите каталог install.

#### Обновления и миграции базы данных

Суперадминистратор может открыть в админ-панели раздел **Обновления CMS**,
проверить текущий релиз GitHub, описание релиза и последние коммиты. При
обнаружении новой версии кнопка обновления загружает официальный архив ветки
master, заменяет файлы CMS и сохраняет прежние версии файлов в
sys/tmp/cms_updates/backups.

Перед обновлением требуется явно подтвердить создание резервной копии файлов
сайта и базы данных. Механизм не заменяет настройки, загруженные файлы, кэш,
журналы, .htaccess, каталог установки и учётные данные плагинов.

Изменения схемы поставляются в виде упорядоченных SQL-файлов
sys/migrations/YYYYMMDD_name.sql. Каждая миграция применяется один раз и
записывается в таблицу cms_migrations с контрольной суммой SHA-256. В одном
файле разрешена только одна безопасная команда, сохраняющая данные (CREATE,
ALTER, INSERT или UPDATE); операции удаления таблиц или данных блокируются.
Перед выпуском релиза обязательно проверяйте миграции на копии боевой базы
данных.

#### Работа под Nginx

Файл `.htaccess` с правилами «красивых» URL работает только на Apache.
На Nginx добавьте правило ниже в `server`-блок сайта - внутрь
существующего `location /` либо отдельным блоком, если его нет:

```nginx
location / {
    if (!-e $request_filename) {
        rewrite ^/(.*)$ /index.php?url=$1 last;
    }
}
```

Без этого Nginx на разделы вида `/news/` или `/foto/` отвечает своей
страницей 404, не доходя до PHP. В OSPanel/OpenServer пропишите те же
строки в шаблоне движка (`userdata/config/Nginx_*_vhost.conf`), чтобы
панель сохранила их после перегенерации конфигурации.

#### Что изменилось в этом форке

* Слой работы с базой данных переписан на PDO; устаревший API mysql_*
  больше не используется.
* Исправления совместимости с PHP 8.5 по ядру, админ-панели, плагинам и
  мастеру установки.
* Сессии используют cookie с флагами HttpOnly и SameSite, форма входа в
  админ-панель защищена CSRF-токеном, идентификатор сессии
  перегенерируется при входе.
* Пароли хранятся в виде хешей `password_hash()` (bcrypt). Хеши прежних
  версий (md5) продолжают работать и прозрачно обновляются на bcrypt
  при следующем успешном входе.
* Устаревшие фронтенд-библиотеки (jqplot, jsTree 1.x, jQuery UI 1.8,
  Fancybox 1.x, старые сборки CodeMirror) удалены и заменены стеком,
  указанным выше.
* Тема оформления по умолчанию стала адаптивной: мета-тег viewport,
  «резиновая» ширина вместо фиксированных 1000 px и мобильные
  брейкпоинты — меню, поиск, боковая панель, формы и таблицы форума
  складываются в одну колонку на телефонах.
* В админ-панели появилось управление протоколами HTTP/2 и HTTP/3
  (Системные настройки → «Серверные протоколы») с предупреждением о
  поддержке хостинга и подсказкой о назначении. HTTP/2 добавляет в
  корневой `.htaccess` правило `H2Upgrade`; HTTP/3 анонсируется
  заголовком `Alt-Svc` (из PHP и через правила `.htaccess`). Оба
  переключателя безопасны на хостингах без поддержки — сайт просто
  продолжит работать по старшей доступной версии протокола. Сам
  протокол включает веб-сервер: для HTTP/2 он должен согласовывать
  `h2` по TLS (параметр `http2` у директивы `listen` в Nginx,
  `Protocols h2 http/1.1` в Apache), а для HTTP/3 нужен сервер или CDN
  с поддержкой QUIC — это настраивается в панели хостинга.
* Переключатель «Принудительный HTTPS» в том же разделе перенаправляет
  HTTP-запросы, обрабатываемые CMS, на HTTPS до старта сессии. Так
  публичная часть и админка используют одну Secure-сессию; включайте
  только при наличии действующего сертификата для домена сайта.
* Загружаемые изображения можно конвертировать в WebP (Системные
  настройки → «Конвертировать загружаемые изображения в WebP»).
  Исходный файл JPEG/PNG/GIF сохраняется и автоматически отдаётся
  браузерам без поддержки WebP; анимированные GIF не трогаются.
* Canonical настраивается в разделе SEO отдельно для обычных страниц,
  страниц пагинации и страниц поиска. Для пагинации можно указать
  первую страницу или текущую; для поиска — URL без запроса или
  отключить вывод canonical.
* Мета-тег robots для страниц результатов поиска и пагинации можно
  выбрать в разделе SEO: `index, follow`, `noindex, follow`,
  `index, nofollow` или `noindex, nofollow`.
* Гости и авторизованные пользователи могут подписаться на общую
  рассылку о новых новостях и статьях из боковой панели сайта.
  Авторизованные пользователи также могут выбрать отдельные категории
  новостей и статей в личном кабинете; уведомления отправляются при
  публикации материала.
* Микроразметку Open Graph можно включать и отключать отдельно для
  каждого модуля, а также настраивать заголовок, описание, изображение и
  тип объекта. Пустые заголовок и описание берутся из заголовка страницы
  и мета-описания; `og:url` и `og:site_name` формируются автоматически.
* Встроенный плагин Яндекс Метрики добавляет код счётчика и показывает в
  админ-панели визиты, посетителей, просмотры, отказы, среднее время визита и
  каналы привлечения. Поддерживается точный диапазон дат или период до 3650
  дней. OAuth-токен хранится отдельно от конфигурации плагина и не попадает в
  Git.

* Админ-панель адаптирована для телефонов и планшетов: при ширине до
  1200 px боковое меню превращается в выдвижную панель с кнопкой-гамбургером,
  верхнее меню переносится в эту панель, формы и списки подстраиваются под
  ширину экрана, а широкие таблицы на телефонах отображаются в виде карточек.
  Внешний вид десктопной версии не меняется.

#### Участие в проекте

* Помощь на [форуме](http://atomx.net/forum/).
* Пожертвования для поддержки [AtomX](http://atomx.net):
	* WebMoney:
		* Z320956365350
		* U237030902343
		* R405239497933
* Разработайте новый плагин.
* Создайте новую тему оформления.
* Находите и сообщайте об ошибках.
* Разместите обратную ссылку на AtomX CMS.

#### Ссылки

* [Сайт](http://atomx.net)
* [Форум](http://atomx.net/forum/)
* [Документация](http://atomx.net/stat/category/27/)
* [Репозиторий на GitHub](https://github.com/Kotyara12345/AtomXCMS-2/)
* [Релизы GitHub](https://github.com/Kotyara12345/AtomXCMS-2/releases)

Copyright (C) 2026 Александр Скобялко / Kotyara12345
