## Миниальный пример FlightPHP(да еще один фреймворк)
.. + Latte шаблонизатором и роутами. Обычно готовится под API "комбайн" в 
1 index.php но это не ООП DRY-KISS стайл, поэтому я решил запилить на простом проекте для понимания микро фреймворка + AuthService.
Minimal to start/understood: FlightPHP + Latte + routes + Auth + CSRF
   
### Требования(requirement):

1.    Модель Apple с логикой: цвет, падение, гниение (5 часов), поедание, удаление при 100%
2.    MySQL (PDO)
3.    Авторизация по паролю (HTTP Basic Auth — для всего backend-подобного интерфейса)
4.    Роуты: главная, генерация, упасть, съесть
5.    Шаблонизация через Latte(ущербный брат twig-а) как родное и в единой папке
6.    Bootstrap 5.3.8 + jQuery 3.7.1 в шаблонах(для красоты)
7.    Разделение на Model / View / Controller / Config / Middleware / Helper
8.    ООП-подход(инкапсуляция, исключения, статические фабрики)
9.    Готово к запуску + минимальные сисурити.
    
### 📁 Структура проекта(structure)
```
flight-apple/
├── app/
│   ├── config/
│   │   └── database.php
│   ├── Controllers/
│   │   ├── AppleController.php
│   │   └── BaseController.php
│   ├── Helpers/
│   │   └── ControllerResolver.php
│   ├── Middlewares/
│   │   ├── CsrfMiddleware.php
│   │   └── SecurityHeadersMiddleware.php
│   ├── Models/
│   │   └── Apple.php
│   └── Services/
│       └── AuthService.php
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/ (bootstrap)
│   │   └── js/  (jquery)
│   └── .htaccess
├── templates/
│   └── apple.latte
├── tests/
├── tmp/
│   ├── error.log
│   └── cache/  (*.php, *.php.lock - template cached files)
├── vendor/
├── composer.json
├── .gitignore.json
├── phpunit.json
└── README.md
```

### Установка(install)
1. Создаём  DB + 1 table. 
```
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+06:00";
CREATE DATABASE IF NOT EXISTS `f_apples` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `f_apples`;

CREATE TABLE `apple` (
  `id` int NOT NULL,
  `color` varchar(255) NOT NULL,
  `created_at` int NOT NULL,
  `fell_at` int DEFAULT NULL,
  `eaten_percent` decimal(5,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;


ALTER TABLE `apple`
  ADD PRIMARY KEY (`id`);


ALTER TABLE `apple`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;
```
2. config: `cp app/config/database.example.php app/config/database.php` + `nano app/config/database.php`
3. run: `php -S 127.0.0.1:8080 -t public`
4. test: copy DB `f_apples` to `f_apples_test` + `./vendor/bin/phpunit tests/AppleTest.php`


### TODO: 
1. dockerize (compose.yml dockerfile and etc) + 1file-migration
2. gen UI-UX (for Bootstrap + jQuery)
3. add API, as natural mini(skinny) frmework. 
4. translation ;)
5. add more tests(unit,functional,behavoral,ui).
6. add Bootstrap.php to store all set() + load config(s).