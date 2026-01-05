<?php

namespace App\Helpers;

use flight\Engine;

/**
 * Class ControllerResolver
 * @package App\Helpers
 */
class ControllerResolver
{
    private static ?Engine $app = null;

    /**
     * @param \flight\Engine $app
     */
    public static function setApp(Engine $app): void
    {
        self::$app = $app;
    }

    /**
     * Создает экземпляр контроллера с автоподключением зависимостей
     *
     * @param string $controllerClass
     * @return object
     * @throws \ReflectionException
     */
    public static function resolve(string $controllerClass): object
    {
        if (self::$app === null) {
            throw new \RuntimeException('ControllerResolver: App not set. Call ControllerResolver::setApp() first.');
        }

        $reflection = new \ReflectionClass($controllerClass);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return new $controllerClass();
        }

        $parameters = $constructor->getParameters();
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();
            
            if ($type === null) {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    $dependencies[] = null;
                }
                continue;
            }

            if (!$type instanceof \ReflectionNamedType) {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    $dependencies[] = null;
                }
                continue;
            }

            $typeName = $type->getName();

            // Автоподключение Latte Engine
            if ($typeName === \Latte\Engine::class || $typeName === 'Latte\Engine' || $typeName === 'Latte\\Engine') {
                $dependencies[] = self::$app->latte();
                continue;
            }

            // Автоподключение Flight Engine
            if ($typeName === Engine::class || $typeName === 'flight\Engine') {
                $dependencies[] = self::$app;
                continue;
            }

            // Если есть значение по умолчанию
            if ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
            } else {
                throw new \RuntimeException("Cannot resolve dependency: {$typeName} for {$controllerClass}");
            }
        }

        return $reflection->newInstanceArgs($dependencies);
    }
}

