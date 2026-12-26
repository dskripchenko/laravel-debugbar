<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Admin;

use Dskripchenko\LaravelAdmin\Field\Switcher;
use Dskripchenko\LaravelAdmin\Settings\SettingsResource;
use Dskripchenko\LaravelAdmin\Settings\Storage\SettingsStorage;
use Dskripchenko\LaravelDebugbar\Support\Modes;

/**
 * The switches of the debug modes. Only the modes the config makes available
 * are listed, so a mode cannot be turned on here if the config forbids it.
 */
final class DebugbarSettings extends SettingsResource
{
    public static function slug(): string
    {
        return Modes::GROUP;
    }

    public static function label(): string
    {
        return 'Панель отладки';
    }

    public function fields(): array
    {
        $modes = app(Modes::class);
        $titles = [
            'panel' => 'Панель отладки (виджет на страницах)',
            'request' => 'Запрос: статус, время, память, заголовки',
            'queries' => 'SQL-запросы',
            'cookies' => 'Куки',
            'session' => 'Сессия',
            'environment' => 'Окружение и версии',
            'logs' => 'Логи запроса',
            'console' => 'Консоль (выполнение кода)',
        ];
        $fields = [];
        foreach ($titles as $mode => $title) {
            if ($modes->available($mode)) {
                $fields[] = Switcher::make($mode)
                    ->default((bool) config("debugbar.modes.{$mode}.default", false))
                    ->title($title);
            }
        }

        return $fields;
    }

    public function read(SettingsStorage $storage): array
    {
        $values = [];
        foreach (app(Modes::class)->all() as $mode => $state) {
            if ($state['available']) {
                $values[$mode] = $state['enabled'];
            }
        }

        return $values;
    }
}
