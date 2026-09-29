<?php

declare(strict_types=1);

// Подмена нативных функций cURL и DNS в пространствах имён пакета.
//
// PHP при неполном имени функции внутри namespace сначала ищет её в текущем
// пространстве имён и лишь затем в глобальном. Определяя curl_* и curl_multi_*
// в CloudCastle\Curl и CloudCastle\Curl\Handler, curl_share_* в CloudCastle\Curl,
// а gethostbynamel в CloudCastle\Curl\Security, тесты управляют обменом через
// CurlSimulator, не выходя в сеть.
//
// Пока симуляция не активирована (CurlSimulator::activate()), подмены прозрачно
// вызывают настоящие функции — это позволяет интеграционным тестам работать с
// реальным cURL через те же имена.

namespace CloudCastle\Curl\Handler {
    use CloudCastle\Curl\Tests\Support\CurlSimulator;

    function curl_init(?string $url = null): \CurlHandle|false
    {
        if (CurlSimulator::isActive()) {
            if (CurlSimulator::initFails()) {
                return false;
            }

            CurlSimulator::recordInit();

            return \curl_init($url);
        }

        return \curl_init($url);
    }

    function curl_multi_setopt(\CurlMultiHandle $multiHandle, int $option, mixed $value): bool
    {
        if (CurlSimulator::isActive()) {
            if (is_int($value) || is_callable($value)) {
                CurlSimulator::multiOption($option, $value);
            }

            return true;
        }

        return \curl_multi_setopt($multiHandle, $option, $value);
    }

    function curl_reset(\CurlHandle $handle): void
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::resetHandle($handle);

            return;
        }

        \curl_reset($handle);
    }

    /**
     * @param array<int, mixed> $options
     */
    function curl_setopt_array(\CurlHandle $handle, array $options): bool
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::captureOptions($handle, $options);

            return true;
        }

        return \curl_setopt_array($handle, $options);
    }

    function curl_exec(\CurlHandle $handle): string|bool
    {
        return CurlSimulator::isActive() ? CurlSimulator::exec($handle) : \curl_exec($handle);
    }

    function curl_errno(\CurlHandle $handle): int
    {
        return CurlSimulator::isActive() ? CurlSimulator::errno($handle) : \curl_errno($handle);
    }

    function curl_error(\CurlHandle $handle): string
    {
        return CurlSimulator::isActive() ? CurlSimulator::error($handle) : \curl_error($handle);
    }

    /**
     * @return array<string, mixed>|mixed
     */
    function curl_getinfo(\CurlHandle $handle, ?int $option = null): mixed
    {
        if (CurlSimulator::isActive()) {
            return CurlSimulator::info($handle);
        }

        return $option === null ? \curl_getinfo($handle) : \curl_getinfo($handle, $option);
    }

    /**
     * @return resource|false
     */
    function fopen(string $filename, string $mode, bool $useIncludePath = false): mixed
    {
        $stream = \fopen($filename, $mode, $useIncludePath);

        if ($stream !== false && CurlSimulator::isActive()) {
            CurlSimulator::recordOpen();
        }

        return $stream;
    }

    /**
     * @param resource $stream
     */
    function fclose($stream): bool
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::recordClose();
        }

        return \fclose($stream);
    }

    function usleep(int $microseconds): void
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::recordSleep($microseconds);

            return;
        }

        \usleep($microseconds);
    }
}

namespace CloudCastle\Curl {
    use CloudCastle\Curl\Tests\Support\CurlSimulator;

    function curl_init(?string $url = null): \CurlHandle|false
    {
        if (CurlSimulator::isActive()) {
            return CurlSimulator::initFails() ? false : \curl_init($url);
        }

        return \curl_init($url);
    }

    /**
     * @param array<int, mixed> $options
     */
    function curl_setopt_array(\CurlHandle $handle, array $options): bool
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::captureOptions($handle, $options);

            return true;
        }

        return \curl_setopt_array($handle, $options);
    }

    function curl_errno(\CurlHandle $handle): int
    {
        return CurlSimulator::isActive() ? CurlSimulator::errno($handle) : \curl_errno($handle);
    }

    function curl_error(\CurlHandle $handle): string
    {
        return CurlSimulator::isActive() ? CurlSimulator::error($handle) : \curl_error($handle);
    }

    /**
     * @return array<string, mixed>|mixed
     */
    function curl_getinfo(\CurlHandle $handle, ?int $option = null): mixed
    {
        if (CurlSimulator::isActive()) {
            return CurlSimulator::info($handle);
        }

        return $option === null ? \curl_getinfo($handle) : \curl_getinfo($handle, $option);
    }

    function curl_multi_init(): \CurlMultiHandle
    {
        return \curl_multi_init();
    }

    function curl_multi_add_handle(\CurlMultiHandle $multiHandle, \CurlHandle $handle): int
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::multiAdd($handle);

            return 0;
        }

        return \curl_multi_add_handle($multiHandle, $handle);
    }

    /**
     * @param-out int $stillRunning
     */
    function curl_multi_exec(\CurlMultiHandle $multiHandle, ?int &$stillRunning = null): int
    {
        if (CurlSimulator::isActive()) {
            $stillRunning = CurlSimulator::multiExec();

            return 0;
        }

        $native = 0;
        $result = \curl_multi_exec($multiHandle, $native);
        $stillRunning = CurlSimulator::toInt($native);

        return $result;
    }

    function curl_multi_select(\CurlMultiHandle $multiHandle, float $timeout = 1.0): int
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::multiSelect($timeout);

            return 0;
        }

        return \curl_multi_select($multiHandle, $timeout);
    }

    /**
     * @return array<array-key, mixed>|false
     */
    function curl_multi_info_read(\CurlMultiHandle $multiHandle, int &$messagesInQueue = 0): array|false
    {
        if (CurlSimulator::isActive()) {
            return CurlSimulator::multiInfoRead();
        }

        $native = 0;
        $result = \curl_multi_info_read($multiHandle, $native);
        $messagesInQueue = CurlSimulator::toInt($native);

        return $result;
    }

    function curl_multi_remove_handle(\CurlMultiHandle $multiHandle, \CurlHandle $handle): int
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::recordMultiRemove();

            return 0;
        }

        return \curl_multi_remove_handle($multiHandle, $handle);
    }

    function curl_multi_close(\CurlMultiHandle $multiHandle): void
    {
        if (!CurlSimulator::isActive()) {
            \curl_multi_close($multiHandle);

            return;
        }

        CurlSimulator::recordMultiClose();
    }

    function curl_share_init(): \CurlShareHandle
    {
        return \curl_share_init();
    }

    function curl_share_setopt(\CurlShareHandle $shareHandle, int $option, mixed $value): bool
    {
        if (CurlSimulator::isActive()) {
            if (is_int($value)) {
                CurlSimulator::recordShareData($value);
            }

            return !CurlSimulator::shareSetoptFails();
        }

        return \curl_share_setopt($shareHandle, $option, $value);
    }

    /**
     * @return resource|false
     */
    function fopen(string $filename, string $mode, bool $useIncludePath = false): mixed
    {
        $stream = \fopen($filename, $mode, $useIncludePath);

        if ($stream !== false && CurlSimulator::isActive()) {
            CurlSimulator::recordOpen();
        }

        return $stream;
    }

    /**
     * @param resource $stream
     */
    function fclose($stream): bool
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::recordClose();
        }

        return \fclose($stream);
    }
}

namespace CloudCastle\Curl\Stream {
    use CloudCastle\Curl\Tests\Support\CurlSimulator;

    /**
     * @param resource|null $context
     *
     * @return resource|false
     */
    function fopen(string $filename, string $mode, bool $useIncludePath = false, $context = null): mixed
    {
        $stream = \fopen($filename, $mode, $useIncludePath, $context);

        if ($stream !== false && CurlSimulator::isActive()) {
            CurlSimulator::recordOpen();
        }

        return $stream;
    }

    /**
     * @param resource $stream
     */
    function fclose($stream): bool
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::recordClose();
        }

        return \fclose($stream);
    }
}

namespace CloudCastle\Curl\Security {
    use CloudCastle\Curl\Tests\Support\CurlSimulator;

    /**
     * @return list<string>|false
     */
    function gethostbynamel(string $hostname): array|false
    {
        $dns = CurlSimulator::dns();

        return $dns ?? \gethostbynamel($hostname);
    }
}

namespace CloudCastle\Curl\Middleware {
    use CloudCastle\Curl\Tests\Support\CurlSimulator;

    function usleep(int $microseconds): void
    {
        if (CurlSimulator::isActive()) {
            CurlSimulator::recordSleep($microseconds);

            return;
        }

        \usleep($microseconds);
    }
}
