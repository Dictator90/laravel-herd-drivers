# Драйвер Herd для 1С-Битрикс

Кастомный [Valet driver](https://laravel.com/docs/valet#custom-valet-drivers) для сайтов на **1С-Битрикс: Управление сайтом** в [Laravel Herd](https://herd.laravel.com/) на Windows. Herd под капотом использует форк Valet; драйвер подключается автоматически, если лежит в нужной папке и имя файла соответствует соглашению.

Официальная документация Herd: [Custom Drivers (Windows)](https://herd.laravel.com/docs/windows/extending-herd/custom-drivers).

---

## Что делает драйвер

| Возможность | Описание |
|-------------|----------|
| **Определение сайта** | Метод `serves()` включает драйвер, если в корне сайта есть `index.php` и ядро Битрикс: `bitrix/modules/main/include.php` или `bitrix/modules/main/start.php`. |
| **Маршрутизация** | Статика — `BasicValetDriver::isStaticFile()`. ЧПУ — свой `frontControllerPath()`: реальные файлы, корень `/` → `index.php`, иначе `bitrix/routing_index.php` (если есть) → `bitrix/urlrewrite.php`. Без этого Valet подставлял бы корневой `index.php` на все несуществующие URL. |
| **Log Viewer** (Herd Pro) | Метод `logFilesPaths()` задаёт относительные пути к типовым логам. |
| **Информация о сайте** | Метод `siteInformation()` показывает в Site Manager версию модуля `main` и путь к проекту. |

---

## Требования

- **Herd** для Windows, сайт добавлен в Herd и указывает на **корень проекта Битрикс** (там же `bitrix/`, `index.php`), а не на вложенный каталог без ядра.
- **PHP**: для стабильной работы Битрикс включите **`short_open_tag`** для той версии PHP, которой обслуживается сайт в Herd. Подробно — в разделе [PHP: директива short_open_tag](#short-open-tag).

---

<a id="short-open-tag"></a>

## PHP: директива short_open_tag

### Зачем это Битрикс

Во многих файлах 1С-Битрикс (ядро, шаблоны, старый код) используется **короткий открывающий тег** `<?` вместо `<?php`. Он обрабатывается только если в PHP включена директива **`short_open_tag`**.

Если она **выключена** (`Off`), фрагменты с `<?` **не выполняются как PHP**.

### Как узнать текущее значение

1. В терминале (если в `PATH` та же сборка PHP, что использует Herd):

   ```text
   php -i | findstr short_open_tag
   ```

   Либо одна строка:

   ```text
   php -r "echo ini_get('short_open_tag') ? 'On' : 'Off';"
   ```

2. Временно создайте в корне сайта файл `info.php` с содержимым `<?php phpinfo();`, откройте его в браузере и найдите строку **short_open_tag**. После проверки **удалите** `info.php` из соображений безопасности.

### Как включить в Herd (Windows)

1. Откройте **Herd** и перейдите к настройкам **PHP** (меню про версии PHP и `php.ini`; см. [PHP Settings в документации Herd](https://herd.laravel.com/docs/windows/technology/php-settings)). Выберите ту версию PHP, которой обслуживается ваш сайт, и откройте файл конфигурации.
2. Либо откройте `php.ini` **вручную**. В Herd у каждой установленной версии PHP свой файл, обычно рядом с бинарником, например:

   ```text
   %USERPROFILE%\.config\herd\bin\php84\php.ini
   %USERPROFILE%\.config\herd\bin\php83\php.ini
   ```

   Номер каталога (`php84`, `php83`, …) соответствует версии. Правьте **`php.ini` той версии, которой обслуживается ваш сайт** (назначение версии PHP — в настройках сайта в Herd). Быстрый доступ из терминала: команда `herd ini` ([документация](https://herd.laravel.com/docs/windows/technology/php-settings)).
3. Найдите строку (часто в блоке «Language Options»):

   ```ini
   short_open_tag = Off
   ```

   Замените на:

   ```ini
   short_open_tag = On
   ```

   Если строка закомментирована (`;short_open_tag = ...`), снимите `;` в начале и выставьте `On`.
4. **Сохраните** файл. Для **веб-запросов через nginx** перезапустите службы Herd: в меню Herd **Stop all** / **Start all** или в терминале `herd restart` ([как в документации](https://herd.laravel.com/docs/windows/technology/php-settings)). Изменения для **CLI** подхватываются быстрее; для HTTP без перезапуска nginx новый `php.ini` может не примениться.
5. Проверьте значение снова (см. выше). Сайт Битрикс должен открываться без указанной ошибки на `SetPageProperty`.

### Замечание

Включение `short_open_tag` распространяется на **все** проекты, которые крутятся на этой версии PHP в Herd. Для чисто XML-ответов с `<?` в теле редко нужны отдельные меры; типичная локальная разработка Битрикс с `On` — нормальная практика. Альтернатива «не трогать php.ini» — массово заменить `<?` на `<?php` в коде (ядро обновлений перезапишет); для продакшена чаще настраивают сервер, а не правят ядро.

---

## URL rewrite и nginx

Bitrix распространяется с `.htaccess`, в котором есть правило:

```apache
# Bitrix URL rewriting
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-l
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME} !/bitrix/urlrewrite.php$
RewriteRule ^(.*)$ /bitrix/urlrewrite.php [L]

RewriteRule .* - [E=REMOTE_USER:%{HTTP:Authorization}]
```

Herd/nginx **не читают `.htaccess`**, поэтому эту логику нужно повторить: либо вставьте в серверный конфиг сайта (в `location /`) строку `try_files $uri $uri/ /bitrix/urlrewrite.php$is_args$args;`, либо положитесь на драйвер.

Важно: **`BasicValetDriver::frontControllerPath()` нельзя вызывать для ЧПУ** — он подставляет корневой `index.php` для любого несуществующего пути, из‑за чего разделы вроде `/catalog/{section}/{element}/` открывают главную. В `BitrixValetDriver` своя логика: существующий файл (или `…/index.php` в каталоге) → для запроса «/» корневой `index.php` → при наличии **`/bitrix/routing_index.php`** он используется для ЧПУ → иначе **`/bitrix/urlrewrite.php`**. Статика по-прежнему обслуживается через `isStaticFile()` базового драйвера.

Если ваш проект использует `Authorization`, добавьте `fastcgi_param REMOTE_USER $http_authorization;` в `location ~ \.php$`.

Ссылка назад: см. [PHP: директива short_open_tag](#short-open-tag), иначе `bitrix/header.php` может не выполниться до переписывания URL.

---

## Быстрый старт

### 1. Папка на Windows

Поместите файл драйвера в каталог (создайте `Drivers`, если его нет):

```text
%USERPROFILE%\.config\herd\config\valet\Drivers
```

Полный путь по умолчанию:

```text
C:\Users\<ИмяПользователя>\.config\herd\config\valet\Drivers
```

### 2. Перезапуск

После добавления или изменения файла перезапустите Herd (или дождитесь перезапуска PHP/nginx по политике Herd) и откройте сайт в браузере.

---

## Проверка работы

1. Откройте локальный URL сайта (например `https://имя-сайта.test/`).
2. Проверьте главную с ЧПУ, раздел каталога, статику из `/upload/` и `/bitrix/`, вход в `/bitrix/admin/`.
3. В Herd Pro при необходимости откройте **Log Viewer** — должны подхватываться пути из `logFilesPaths()` (файлы могут появляться только после записи логов Битрикс).
4. В **Site Manager** вкладка с информацией о приложении — блок из `siteInformation()`.

---

## Настройка путей логов

По умолчанию в драйвере указаны относительные пути (от корня сайта):

- `/bitrix/modules/error.log`
- `/bitrix/php_interface/error.log`
- `/upload/logs`

Если логи пишутся в другие каталоги, отредактируйте метод `logFilesPaths()` в `BitrixValetDriver.php` и перечислите свои пути (формат как в [документации Herd](https://herd.laravel.com/docs/windows/extending-herd/custom-drivers)).

---

## Конфликт с другим драйвером

Если для каталога подходит несколько драйверов (например кастомный Laravel и Битрикс), порядок выбора определяется внутри Valet/Herd. Для **одного конкретного сайта** можно положить в **корень проекта** файл `LocalValetDriver.php` и описать там свой класс — он имеет приоритет (см. исходники Valet `ValetDriver::customSiteDriver`).

---

## Ограничения

- Расчёт на типовую структуру: **корень веб-документа = корень установки Битрикс**. Нестандартный вложенный document root потребует доработки `isStaticFile()` / `frontControllerPath()`.
- Смешанные проекты (Битрикс и другой фреймворк в одном дереве) могут потребовать более строгого `serves()` или `LocalValetDriver.php`.

---

## Полезные ссылки

- [PHP: директива `short_open_tag` в manual](https://www.php.net/manual/en/ini.core.php#ini.short-open-tag)
- [Herd — PHP Settings (Windows)](https://herd.laravel.com/docs/windows/technology/php-settings)
- [Herd — Custom Drivers (Windows)](https://herd.laravel.com/docs/windows/extending-herd/custom-drivers)
- [Herd — Managing Sites](https://herd.laravel.com/docs/windows/advanced-usage/managing-sites)
- [Herd — Log Viewer](https://herd.laravel.com/docs/windows/herd-pro/logs)
- [Драйверы Valet (референс)](https://github.com/laravel/valet/tree/master/cli/Valet/Drivers)
- [Документация 1С-Битрикс](https://dev.1c-bitrix.ru/)
