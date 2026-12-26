<?php

namespace App\Providers;

use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\Window;
use Throwable;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        $this->prepareStorageDirectories();
        $this->prepareApplicationData();

        Window::open('main')
            ->title('TSMS')
            ->width(1280)
            ->height(800)
            ->minWidth(1024)
            ->minHeight(700)
            ->rememberState()
            ->backgroundColor('#eef3f4');

        $this->registerApplicationMenu();
    }

    /**
     * A cross-platform menu bar with the editing roles desktop users expect
     * (copy, paste, undo, ...) and a quit action.
     */
    private function registerApplicationMenu(): void
    {
        try {
            $viewItems = [Menu::reload()];

            if (config('app.debug')) {
                $viewItems[] = Menu::devTools();
            }

            $viewItems[] = Menu::separator();
            $viewItems[] = Menu::fullscreen();

            Menu::create(
                Menu::label('File')->submenu(
                    Menu::quit(),
                ),
                Menu::label('Edit')->submenu(
                    Menu::undo(),
                    Menu::redo(),
                    Menu::separator(),
                    Menu::cut(),
                    Menu::copy(),
                    Menu::paste(),
                    Menu::pasteAndMatchStyle(),
                ),
                Menu::label('View')->submenu(...$viewItems),
                Menu::label('Window')->submenu(
                    Menu::minimize(),
                    Menu::close(),
                ),
            );
        } catch (Throwable $exception) {
            Log::warning('Unable to register the application menu: '.$exception->getMessage());
        }
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
            'upload_max_filesize' => '20M',
            'post_max_size' => '25M',
            'max_execution_time' => '0',
            'display_errors' => '0',
            'display_startup_errors' => '0',
            'log_errors' => '1',
            'error_reporting' => E_ALL,
        ];
    }

    /**
     * Ensure every storage directory the app writes to exists before the first request.
     */
    private function prepareStorageDirectories(): void
    {
        $directories = [
            'app/public/avatars',
            'app/public/student-avatars',
            'fonts',
            'framework/cache/data',
            'framework/sessions',
            'framework/views',
            'logs',
        ];

        foreach ($directories as $directory) {
            $path = storage_path($directory);

            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
        }
    }

    /**
     * Give a brand new installation an administrator account and Cambodia location
     * data, so the app is usable without running console commands on the device.
     */
    private function prepareApplicationData(): void
    {
        try {
            if (! Schema::hasTable('users')) {
                return;
            }

            if (User::count() === 0) {
                User::create([
                    'name' => 'Administrator',
                    'email' => 'admin@tsms.test',
                    'password' => 'password',
                    'role' => 'admin',
                    'is_active' => true,
                ]);
            }

            if (Schema::hasTable('provinces') && Province::count() === 0) {
                Artisan::call('locations:import');
            }
        } catch (Throwable $exception) {
            Log::error('Desktop bootstrap failed: '.$exception->getMessage());
        }
    }
}
