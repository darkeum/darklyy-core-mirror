<?php

/*
* @name        DARKLYY
* @link        https://darklyy.ru/
* @copyright   Copyright (C) 2012-2022 ООО «ПРИС»
* @license     LICENSE.txt (see attached file)
* @version     VERSION.txt (see attached file)
* @author      Komarov Ivan
*/

namespace Boot\System\Theme\Middleware;

use Illuminate\Support\Facades\Log;
use Boot\Support\Facades\View;
use Boot\System\Http\Request;
use Boot\System\Theme\Theme;
use Closure;

class ThemeMiddleware
{
    /**
     * Обработчик входящего запроса
     *
     * @param  Request  $request
     * @param  Closure  $next
     * @param  string  $theme
     * @param  string|null  $parentTheme
     * @return mixed
     */
    //public function handle(Request $request, Closure $next, string $theme, string $parentTheme = null): mixed
    //{
    //    if ($theme == 'auto') {
    //        $theme = config('theme.active');
    //    }
    //
    //    if (!$parentTheme) {
    //        $parentTheme = config('theme.parent');
    //    }
    //
    //    View::composer('*', function ($view) use ($theme) {
    //
    //        $name = $view->getName();
    //
    //        // Проверяем, содержит ли namespace уже название темы
    //        if (str_contains($name, "::{$theme}")) {
    //            return;
    //        }
    //
    //        $name = str_replace('::', "::{$theme}.", $name);
    //
    //        if (View::exists($name)) {
    //            $view->setPath(
    //                View::make($name)->getPath()
    //            );
    //            //Log::info('View Composer обработал: ' . $name);
    //        }
    //    });
    //
    //    Theme::set($theme, $parentTheme);
    //    return $next($request);
    //}
    public function handle(Request $request, Closure $next, string $theme, string $parentTheme = null): mixed
    {
        if ($theme == 'auto') {
            $theme = config('theme.active');
        }

        if (!$parentTheme) {
            $parentTheme = config('theme.parent');
        }

        Theme::set($theme, $parentTheme);

        // Сначала добавляем тематические подпапки в namespace-пути модулей
        $this->registerThemeNamespaceHints($theme, $parentTheme);

        View::composer('*', function ($view) use ($theme) {
            $name = $view->getName();

            if (str_contains($name, "::{$theme}")) {
                return;
            }

            $name = str_replace('::', "::{$theme}.", $name);

            if (View::exists($name)) {
                $view->setPath(
                    View::make($name)->getPath()
                );
            }
        });

        return $next($request);
    }

    private function registerThemeNamespaceHints(?string $theme, ?string $parentTheme): void
    {
        $finder = View::getFinder();
        $hints = $finder->getHints();

        foreach ($hints as $namespace => $paths) {
            $normalizedPaths = array_map(
                static fn (string $path) => rtrim($path, '/\\'),
                (array) $paths
            );

            $themedPaths = [];

            foreach (array_filter([$theme, $parentTheme]) as $candidateTheme) {
                foreach ($normalizedPaths as $basePath) {
                    $themedPath = $basePath . DIRECTORY_SEPARATOR . $candidateTheme;

                    if (
                        is_dir($themedPath)
                        && !in_array($themedPath, $normalizedPaths, true)
                        && !in_array($themedPath, $themedPaths, true)
                    ) {
                        $themedPaths[] = $themedPath;
                    }
                }
            }

            if ($themedPaths !== []) {
                $finder->prependNamespace($namespace, $themedPaths);
            }
        }
    }
}
