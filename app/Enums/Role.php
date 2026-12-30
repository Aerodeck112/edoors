<?php

namespace App\Enums;

enum Role: string
{
    case AdminTehnic = 'admin_tehnic';
    case Manager = 'manager';
    case Consultant = 'consultant';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::AdminTehnic => 'Administrator tehnic',
            self::Manager => 'Manager',
            self::Consultant => 'Consultant',
            self::Editor => 'Editor',
        };
    }

    /** Permisiunile sunt verificate pe server la fiecare operație (Gate::before în AppServiceProvider). */
    public function permissions(): array
    {
        $commercial = ['panou.view', 'leads.view', 'leads.update', 'leads.note', 'estimates.view', 'estimates.create', 'estimates.send'];
        $content = ['panou.view', 'catalog.view', 'catalog.edit', 'content.view', 'content.edit', 'media.view', 'media.edit',
            'translations.edit', 'showroom.edit', 'seo.view', 'seo.edit', 'kb.view', 'kb.edit'];

        return match ($this) {
            self::AdminTehnic => ['*'],
            self::Manager => array_merge($commercial, $content, ['leads.assign', 'leads.export', 'leads.delete', 'reports.view',
                'tariffs.view', 'tariffs.edit', 'campaigns.edit', 'kb.approve', 'assistant.view', 'notifications.view',
                'notifications.retry', 'audit.view', 'settings.edit']),
            self::Consultant => array_merge($commercial, ['catalog.view', 'tariffs.view']),
            self::Editor => $content,
        };
    }

    public function allows(string $permission): bool
    {
        $p = $this->permissions();

        return in_array('*', $p, true) || in_array($permission, $p, true);
    }
}
