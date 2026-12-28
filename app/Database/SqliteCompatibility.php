<?php

namespace App\\Database;

use DateTimeImmutable;
use PDO;
use Throwable;
use WeakMap;

class SqliteCompatibility
{
    private static ?WeakMap $registeredConnections = null;

    public static function register(PDO $pdo): void
    {
        if (! method_exists($pdo, 'sqliteCreateFunction')) {
            throw new \\RuntimeException('The SQLite PDO extension is required for Simplex Offline.');
        }

        self::$registeredConnections ??= new WeakMap();

        if (isset(self::$registeredConnections[$pdo])) {
            return;
        }

        $pdo->sqliteCreateFunction('IF', static function ($condition, $whenTrue, $whenFalse = null) {
            return $condition ? $whenTrue : $whenFalse;
        }, 3);

        $pdo->sqliteCreateFunction('CONCAT', static function (...$values) {
            if (in_array(null, $values, true)) {
                return null;
            }

            return implode('', array_map(static fn ($value) => (string) $value, $values));
        }, -1);

        $pdo->sqliteCreateFunction('DATE_FORMAT', static function ($value, $format) {
            if ($value === null || $format === null) {
                return null;
            }

            try {
                $date = new DateTimeImmutable((string) $value);
            } catch (Throwable $exception) {
                return null;
            }

            $formats = [
                '%a' => 'D', '%b' => 'M', '%c' => 'n', '%d' => 'd',
                '%e' => 'j', '%H' => 'H', '%h' => 'h', '%I' => 'h',
                '%i' => 'i', '%j' => 'z', '%k' => 'G', '%l' => 'g',
                '%M' => 'F', '%m' => 'm', '%p' => 'A', '%r' => 'h:i:s A',
                '%S' => 's', '%s' => 's', '%T' => 'H:i:s', '%W' => 'l',
                '%w' => 'w', '%Y' => 'Y', '%y' => 'y', '%%' => '%',
            ];

            return $date->format(strtr((string) $format, $formats));
        }, 2);

        $pdo->sqliteCreateFunction('DAYNAME', static function ($value) {
            try {
                return (new DateTimeImmutable((string) $value))->format('l');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('DAYOFWEEK', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('w') + 1;
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('CURDATE', static fn () => date('Y-m-d'), 0);
        $pdo->sqliteCreateFunction('NOW', static fn () => date('Y-m-d H:i:s'), 0);

        $pdo->sqliteCreateFunction('YEAR', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('Y');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('MONTH', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('n');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('DAY', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('j');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('HOUR', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('G');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('MINUTE', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('i');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('SECOND', static function ($value) {
            try {
                return (int) (new DateTimeImmutable((string) $value))->format('s');
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        $pdo->sqliteCreateFunction('REGEXP', static function ($pattern, $value) {
            if ($pattern === null || $value === null) {
                return 0;
            }

            $delimiter = '~';
            $expression = $delimiter.str_replace($delimiter, '\\'.$delimiter, (string) $pattern).$delimiter.'u';

            return @preg_match($expression, (string) $value) === 1 ? 1 : 0;
        }, 2);

        $pdo->sqliteCreateFunction('FIELD', static function (...$values) {
            $needle = array_shift($values);

            foreach ($values as $index => $value) {
                if ($needle === $value || (string) $needle === (string) $value) {
                    return $index + 1;
                }
            }

            return 0;
        }, -1);

        $pdo->sqliteCreateFunction('FIND_IN_SET', static function ($needle, $haystack) {
            if ($needle === null || $haystack === null) {
                return null;
            }

            $position = array_search((string) $needle, explode(',', (string) $haystack), true);

            return $position === false ? 0 : $position + 1;
        }, 2);

        $pdo->sqliteCreateFunction('UNIX_TIMESTAMP', static fn () => time(), 0);
        $pdo->sqliteCreateFunction('UNIX_TIMESTAMP', static function ($value) {
            try {
                return (new DateTimeImmutable((string) $value))->getTimestamp();
            } catch (Throwable $exception) {
                return null;
            }
        }, 1);

        self::$registeredConnections[$pdo] = true;
    }
}
