<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Console;

use Illuminate\Support\Facades\DB;
use ParseError;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Throwable;

/**
 * Runs a snippet the way tinker does: an expression returns its value, and
 * statements run with their last expression returned. The whole run sits in a
 * transaction that is rolled back unless the caller asked to keep the changes
 * and the config lets it.
 */
final class ConsoleRunner
{
    /**
     * @return array{ok: bool, output: string, result: string|null, error: array<string, mixed>|null, duration_ms: float, rolled_back: bool}
     */
    public function run(string $code, bool $commit = false): array
    {
        $commit = $commit && (bool) config('debugbar.console.allow_commit', false);
        $rollback = ! $commit && (bool) config('debugbar.console.rollback', true);
        $limit = (int) config('debugbar.console.timeout', 15);
        $started = microtime(true);
        $connection = DB::connection();
        $level = $connection->transactionLevel();
        $opened = false;
        $result = null;
        $error = null;
        $ok = true;

        // set_time_limit() outlives the call: in a process that serves more than one request (a test
        // suite, a worker) the console's limit would cut off whatever runs next, so it is put back.
        $previousLimit = (int) ini_get('max_execution_time');
        if ($limit > 0) {
            @set_time_limit($limit);
        }
        ob_start();
        try {
            if ($rollback) {
                $connection->beginTransaction();
                $opened = true;
            }
            $result = $this->evaluate($code);
        } catch (Throwable $e) {
            $ok = false;
            $error = [
                'class' => $e::class,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'trace' => array_map(
                    static fn (array $f): string => ($f['class'] ?? '').($f['type'] ?? '').$f['function'].' '.basename((string) ($f['file'] ?? '')).':'.($f['line'] ?? 0),
                    array_slice($e->getTrace(), 0, 8),
                ),
            ];
        }
        $output = (string) ob_get_clean();
        if ($limit > 0) {
            @set_time_limit($previousLimit);
        }

        $rolledBack = false;
        if ($opened) {
            while ($connection->transactionLevel() > $level) {
                $connection->rollBack();
            }
            $rolledBack = true;
        }

        $max = (int) config('debugbar.console.max_output', 200000);
        $dumped = $ok && $result !== null ? $this->dump($result) : null;

        return [
            'ok' => $ok,
            'output' => mb_strlen($output) > $max ? mb_substr($output, 0, $max).'…' : $output,
            'result' => $dumped !== null && mb_strlen($dumped) > $max ? mb_substr($dumped, 0, $max).'…' : $dumped,
            'error' => $error,
            'duration_ms' => round((microtime(true) - $started) * 1000, 2),
            'rolled_back' => $rolledBack,
        ];
    }

    private function evaluate(string $code): mixed
    {
        $code = trim($code);
        $code = (string) preg_replace('/^<\?php\s*/i', '', $code);
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        [$head, $last] = $this->split($code);
        $run = static function (string $source): mixed {
            $app = app();

            return eval($source);
        };

        if ($last !== '' && ! preg_match('/^(return|echo|print|if|else|foreach|for|while|do|switch|try|throw|function|class|interface|trait|enum|namespace|use|unset|global|static)\b/i', $last)) {
            try {
                return $run($head.' return ('.rtrim($last, "; \t\n\r").');');
            } catch (ParseError) {
                // Not an expression after all: fall through and run it as written.
            }
        }

        return $run(rtrim($code).(str_ends_with(rtrim($code), ';') || str_ends_with(rtrim($code), '}') ? '' : ';'));
    }

    /**
     * Splits the snippet at its last top-level semicolon, so that the final
     * statement can be returned.
     *
     * @return array{0: string, 1: string}
     */
    private function split(string $code): array
    {
        $depth = 0;
        $cut = null;
        $tokens = token_get_all('<?php '.$code);
        $offset = -6;
        $positions = [];
        foreach ($tokens as $token) {
            $text = is_array($token) ? $token[1] : $token;
            $positions[] = [$text, $offset];
            $offset += strlen($text);
        }
        $trimmedLength = strlen(rtrim($code, "; \t\n\r"));
        foreach ($positions as [$text, $at]) {
            if ($text === '(' || $text === '[' || $text === '{' || $text === '${') {
                $depth++;
            } elseif ($text === ')' || $text === ']' || $text === '}') {
                $depth--;
            } elseif ($text === ';' && $depth === 0 && $at < $trimmedLength) {
                $cut = $at + 1;
            }
        }
        if ($cut === null) {
            return ['', trim($code)];
        }

        return [substr($code, 0, $cut), trim(substr($code, $cut))];
    }

    private function dump(mixed $value): string
    {
        $dumper = new CliDumper;
        $dumper->setColors(false);
        $out = (string) $dumper->dump((new VarCloner)->cloneVar($value), true);

        return rtrim($out);
    }
}
