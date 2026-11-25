<?php
namespace App\Support;

use App\Models\User;

/**
 * Menú lateral del panel. El orden guardado (`users.nav_order`) es preferencia
 * personal y solo mueve items dentro de su sección: qué se ve lo manda el rol.
 */
class Navigation
{
    /** Orden por defecto. La clave de cada sección es también la de traducción. */
    public const SECTIONS = [
        'general'    => ['dashboard'],
        'management' => ['users', 'entries', 'map', 'absences', 'incidents', 'reports'],
        'settings'   => ['settings', 'access_logs'],
    ];

    /** @var array<string, array<string, mixed>> */
    public const ITEMS = [
        'dashboard'   => [
            'route' => 'panel.dashboard',
            'match' => 'panel.dashboard',
            'icon'  => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        ],
        'users'       => [
            'route' => 'panel.users.index',
            'match' => 'panel.users.*',
            'icon'  => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        ],
        'entries'     => [
            'route' => 'panel.entries.index',
            'match' => 'panel.entries.*',
            'icon'  => 'M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z',
        ],
        'map'         => [
            'route' => 'panel.map.index',
            'match' => 'panel.map.*',
            'icon'  => 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z',
        ],
        'absences'    => [
            'route' => 'panel.absences.index',
            'match' => 'panel.absences.*',
            'icon'  => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
        ],
        'incidents'   => [
            'route' => 'panel.incidents.index',
            'match' => 'panel.incidents.*',
            'badge' => 'incidents',
            'icon'  => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
        ],
        'reports'     => [
            'route' => 'panel.reports.index',
            'match' => 'panel.reports.*',
            'icon'  => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
        ],
        'settings'    => [
            'route' => 'panel.settings.edit',
            'match' => 'panel.settings.*',
            'icon'  => 'M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527a1.125 1.125 0 0 1-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        ],
        'access_logs' => [
            'route'      => 'panel.access-logs.index',
            'match'      => 'panel.access-logs.*',
            'superadmin' => true,
            'icon'       => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        ],
    ];

    /**
     * Secciones a pintar para este usuario, ya filtradas por rol y en su orden.
     *
     * @return list<array<string, mixed>>
     */
    public static function forUser(User $user): array
    {
        $saved    = $user->nav_order ?? [];
        $sections = [];

        foreach (self::SECTIONS as $section => $default) {
            $keys = self::order($section, is_array($saved[$section] ?? null) ? $saved[$section] : [], $user);

            if ($keys === []) {
                continue;
            }

            $sections[] = [
                'key'   => $section,
                'label' => __('app.nav.section_' . $section),
                'items' => array_map(fn(string $key) => self::ITEMS[$key] + [
                    'key'   => $key,
                    'label' => __('app.nav.' . $key),
                ], $keys),
            ];
        }

        return $sections;
    }

    /**
     * Claves visibles de una sección en el orden pedido. Lo que no exista o no le
     * toque al rol se descarta; lo que falte se añade al final, para que un item
     * nuevo aparezca sin romper el orden ya guardado.
     *
     * @param  list<mixed>  $wanted
     * @return list<string>
     */
    public static function order(string $section, array $wanted, User $user): array
    {
        $allowed = self::allowed($section, $user);

        $chosen = [];
        foreach ($wanted as $key) {
            if (is_string($key) && in_array($key, $allowed, true) && ! in_array($key, $chosen, true)) {
                $chosen[] = $key;
            }
        }

        return array_merge($chosen, array_values(array_diff($allowed, $chosen)));
    }

    /**
     * Claves que este usuario puede ver en una sección.
     *
     * @return list<string>
     */
    public static function allowed(string $section, User $user): array
    {
        return array_values(array_filter(
            self::SECTIONS[$section] ?? [],
            fn(string $key) => ! (self::ITEMS[$key]['superadmin'] ?? false) || $user->isSuperadmin(),
        ));
    }
}
