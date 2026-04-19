# Laravel Herd Custom Drivers

Репозиторий с кастомными драйверами для [Laravel Herd](https://herd.laravel.com/) (Windows), в первую очередь для проектов, которые не покрываются стандартными valet-драйверами.

## Доступные драйверы

### Laravel Herd Driver Bitrix

- Назначение: корректная работа сайтов на 1C-Битрикс в Herd.
- Файл драйвера: [1c-bitrix/BitrixValetDriver.php](./1c-bitrix/BitrixValetDriver.php)
- Документация: [1c-bitrix/README.md](./1c-bitrix/README.md)

## Как использовать драйверы из этого репозитория

1. Выберите нужный драйвер в каталоге репозитория.
2. Скопируйте `*.php` файл драйвера в папку пользовательских драйверов Herd:

   ```text
   %USERPROFILE%\.config\herd\config\valet\Drivers
   ```

3. Убедитесь, что имя файла соответствует имени класса (например, `BitrixValetDriver.php`).
4. Перезапустите Herd (`Stop all` / `Start all` или `herd restart`).
5. Откройте локальный сайт в браузере и проверьте маршрутизацию.

## Полезные ссылки

- Herd: [Custom Drivers (Windows)](https://herd.laravel.com/docs/windows/extending-herd/custom-drivers)
- Herd: [Managing Sites](https://herd.laravel.com/docs/windows/advanced-usage/managing-sites)
- Valet drivers reference: [laravel/valet/cli/Valet/Drivers](https://github.com/laravel/valet/tree/master/cli/Valet/Drivers)

## Разработка и вклад

Если добавляете новый драйвер:

1. Создайте отдельную папку в корне репозитория (по аналогии с `1c-bitrix`).
2. Добавьте файл драйвера `*ValetDriver.php`.
3. Добавьте локальный `README.md` с особенностями и требованиями.
4. Обновите этот корневой `README.md` (список драйверов и ссылки).
