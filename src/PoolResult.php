<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Итог одного запроса в пуле: ответ либо ошибка.
 *
 * Пул не прерывается из-за сбоя одного запроса — каждый результат независим,
 * поэтому у ответа и ошибки предусмотрены раздельные проверки. Внутри хранится
 * ровно одно значение — {@see Response} или {@see \Throwable}, что исключает
 * недостижимые состояния.
 *
 * @api
 */
final class PoolResult
{
    /**
     * @param Response|\Throwable $value ответ при успехе или ошибка при сбое
     */
    private function __construct(private readonly Response|\Throwable $value)
    {
    }

    /**
     * Успешный результат.
     *
     * @param Response $response полученный ответ
     *
     * @return self результат с ответом
     */
    public static function fulfilled(Response $response): self
    {
        return new self($response);
    }

    /**
     * Результат с ошибкой.
     *
     * @param \Throwable $error возникшая ошибка
     *
     * @return self результат с ошибкой
     */
    public static function rejected(\Throwable $error): self
    {
        return new self($error);
    }

    /**
     * Успешен ли запрос.
     *
     * @return bool `true`, если есть ответ
     */
    public function isFulfilled(): bool
    {
        return $this->value instanceof Response;
    }

    /**
     * Ответ или `null` при ошибке.
     *
     * @return Response|null ответ
     */
    public function response(): ?Response
    {
        return $this->value instanceof Response ? $this->value : null;
    }

    /**
     * Ошибка или `null` при успехе.
     *
     * @return \Throwable|null ошибка
     */
    public function error(): ?\Throwable
    {
        return $this->value instanceof \Throwable ? $this->value : null;
    }

    /**
     * Вернуть ответ или выбросить сохранённую ошибку.
     *
     * @return Response ответ
     *
     * @throws \Throwable сохранённая ошибка, если запрос не удался
     */
    public function responseOrThrow(): Response
    {
        if ($this->value instanceof Response) {
            return $this->value;
        }

        throw $this->value;
    }
}
