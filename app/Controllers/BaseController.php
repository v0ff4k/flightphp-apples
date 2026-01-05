<?php

namespace App\Controllers;

use Latte\Engine;

/**
 * Class BaseController
 * @package App\Controllers
 */
abstract class BaseController
{
    protected Engine $latte;
    protected string $controllerName;

    /**
     * BaseController constructor.
     * @param \Latte\Engine $latte
     */
    public function __construct(Engine $latte)
    {
        $this->latte = $latte;

        // Получаем имя класса без пространства имён(todo: send to helper)
        $class = (new \ReflectionClass($this))->getShortName();
        // Убираем суффикс "Controller", если есть
        $controllerName = preg_replace('/Controller$/', '', $class);
        // Преобразуем CamelCase → kebab-case (Apple → apple, BigApple → big-apple)
        $this->controllerName = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $controllerName));
    }

    /**
     * Генерирует URL вида: /{controller}/{action}
     * Пример: route('index')  →  /apple/index
     * AppleController::route('fall', ['id' => 5])  →  /apple/fall?id=5
     *
     * @param string $action
     * @param array $params
     * @return string
     */
    protected function route(string $action, array $params = []): string
    {
        $url = '/' . $this->controllerName . '/' . ($action === 'index' ? '' : ''.$action);

        return $params ? $url . '?' . http_build_query($params) : $url;
    }

    /**
     * Перенаправление на действие текущего контроллера
     * Пример: redirect('index') → /apple/index
     *
     * @param string $action
     * @param array $params
     * @return void
     */
    protected function redirect(string $action, array $params = []): void
    {
        $url = $this->route($action, $params);
        header('Location: ' . $url);
        exit;
    }

    /**
     * Рендерит шаблон, н-р:
     * - Контроллер: \App\Controllers\AppleController + index.latte
     * - Шаблон будет: apple/index.latte
     *
     * @param string $template
     * @param array|object $params
     * @throws \ReflectionException
     */
    protected function render(string $template, array|object  $params = []): void
    {
        $path = $this->controllerName . '/' . $template;
        $this->latte->render($path, $params);
    }
}