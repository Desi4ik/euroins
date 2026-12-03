<?php

use App\Infrastructure\Http\CalculationRequestGate;
use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Второй вход: autoload_runtime.php уже поднял автозагрузку и снова подключает этот файл.
// Ядро ещё не собрано — здесь можно отказать, не загружая контейнер.
if (defined('INSURANCE_FRONT_CONTROLLER')) {
    if (\PHP_SAPI !== 'cli') {
        // php://input читается один раз. Принятое тело возвращаем в Request.
        $body = file_get_contents('php://input');
        $body = is_string($body) ? $body : '';
        $rejection = CalculationRequestGate::reject(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), \PHP_URL_PATH) ?: '/'),
            (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''),
            $body,
        );
        if ($rejection !== null) {
            http_response_code($rejection['status']);
            header('Content-Type: application/json; charset=utf-8');
            echo $rejection['body'];
            exit;
        }

        $captured = $body;
        Request::setFactory(static function (array $query, array $request, array $attributes, array $cookies, array $files, array $server, mixed $content = null) use ($captured): Request {
            return new Request($query, $request, $attributes, $cookies, $files, $server, $captured);
        });
    }

    return static function (array $context) {
        return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
    };
}

define('INSURANCE_FRONT_CONTROLLER', true);

require dirname(__DIR__).'/vendor/autoload_runtime.php';
