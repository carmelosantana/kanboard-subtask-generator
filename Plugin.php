<?php

namespace Kanboard\Plugin\SubtaskGenerator;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Plugin\SubtaskGenerator\Model\AiGate;
use Kanboard\Plugin\SubtaskGenerator\Model\SubtaskGeneratorModel;

class Plugin extends Base
{
    /**
     * Whether AI features are available (PHP >= 8.4 gate).
     */
    private bool $aiEnabled = false;

    public function initialize(): void
    {
        // Full AI-ready gate: PHP >= 8.4 AND AiConnector present AND a provider
        // profile configured. Uses AiGate::isReady() — the single source of truth
        // shared by both this initializer (sidebar link) and
        // GeneratorController::isAiEnabled() (controller show/generate). The two
        // must agree; never compute the gate here independently.
        $this->aiEnabled = AiGate::isReady($this->container);

        if (! $this->isPhpCompatible()) {
            error_log(
                '[SubtaskGenerator] PHP ' . PHP_VERSION . ' detected — php-agents requires PHP >=8.4. ' .
                'AI features are disabled. Upgrade the host PHP to enable them.'
            );
            // Settings page still loads (shows a disabled notice) — fall through to route wiring.
        }

        // ── Model routing: the feature AiConnector lets admins route ─────────
        $this->hook->on('aiconnector:features', fn () => [
            ['id' => SubtaskGeneratorModel::FEATURE, 'label' => t('Generate subtasks'), 'plugin' => 'SubtaskGenerator'],
        ]);

        $this->hook->on('kit:modules', static fn (string $controller, ?string $plugin): array =>
            $controller === 'SubtaskGeneratorSettingsController' && $plugin === 'SubtaskGenerator' ? ['settings'] : []
        );

        // Register after routing, wherever core renders the task sidebar or the generator runs.
        $this->on('app.bootstrap', function (): void {
            $controller = $this->router->getController();
            $plugin = $this->router->getPlugin();
            $action = strtolower($this->router->getAction());
            $usesTaskSidebar = $plugin === '' && match ($controller) {
                'TaskViewController' => in_array($action, ['show', 'analytics', 'timetracking', 'transitions'], true),
                'ActivityController' => $action === 'task',
                'CommentController', 'CommentMailController' => in_array($action, ['create', 'save'], true),
                'TaskMailController' => in_array($action, ['create', 'send'], true),
                default => false,
            };
            if ($usesTaskSidebar || ($plugin === 'SubtaskGenerator' && $controller === 'GeneratorController')) {
                $this->hook->on('template:layout:js', [
                    'template' => 'plugins/SubtaskGenerator/Assets/js/subtask-generator.js',
                ]);
                $this->hook->on('template:layout:css', [
                    'template' => 'plugins/SubtaskGenerator/Assets/css/subtask-generator.css',
                ]);
            }
        });

        // ── Sidebar link in Settings nav ─────────────────────────────────────
        $this->hook->on('template:config:sidebar', [
            'template' => 'SubtaskGenerator:config/sidebar',
        ]);

        // ── Task sidebar: "Generate subtasks" link ────────────────────────────
        // Hooked into template:task:sidebar:after-basic-actions
        // (app/Template/task/sidebar.php:45) — renders just after
        // "Add a sub-task", which is the natural home for AI-assisted subtask
        // generation. A callable is used so ai_enabled is evaluated lazily
        // (avoids the check on every page load that doesn't render the sidebar).
        $aiEnabled = $this->aiEnabled;
        $this->helper->hook->attachCallable(
            'template:task:sidebar:after-basic-actions',
            'SubtaskGenerator:generator/sidebar_link',
            function (array $task) use ($aiEnabled): array {
                return ['ai_enabled' => $aiEnabled];
            }
        );

        // ── Generator routes ──────────────────────────────────────────────────
        // addRoute() takes the plugin name as a separate 4th argument; the
        // controller argument must be the bare controller name. The colon
        // 'Plugin:Controller' form is only valid for template/hook strings —
        // core Router::sanitize() rejects a colon in the controller (it fails
        // /^[a-zA-Z_0-9]+$/), which would silently route to DashboardController.
        $this->route->addRoute(
            'subtask-generator/show',
            'GeneratorController',
            'show',
            'SubtaskGenerator'
        );
        $this->route->addRoute(
            'subtask-generator/generate',
            'GeneratorController',
            'generate',
            'SubtaskGenerator'
        );
        $this->route->addRoute(
            'subtask-generator/create',
            'GeneratorController',
            'create',
            'SubtaskGenerator'
        );

        // ── Admin settings routes ─────────────────────────────────────────────
        $this->route->addRoute(
            'subtask-generator/settings',
            'SubtaskGeneratorSettingsController',
            'show',
            'SubtaskGenerator'
        );
        $this->route->addRoute(
            'subtask-generator/save',
            'SubtaskGeneratorSettingsController',
            'save',
            'SubtaskGenerator'
        );
        // Its own rule: the old shared name SettingsController took core's admin rule; this one would fall to the app-user default (#7337).
        $this->applicationAccessMap->add('SubtaskGeneratorSettingsController', '*', Role::APP_ADMIN);
    }

    /**
     * Returns true when the current PHP runtime satisfies the hard gate (>= 8.4.0).
     * Isolated into a method so tests can probe it without spawning a child process.
     *
     * @param int|null $versionId PHP_VERSION_ID override for testing (null = use the real constant)
     */
    public function isPhpCompatible(?int $versionId = null): bool
    {
        return ($versionId ?? PHP_VERSION_ID) >= 80400;
    }

    /**
     * Whether AI features are active (gate passed and vendor loaded).
     */
    public function isAiEnabled(): bool
    {
        return $this->aiEnabled;
    }

    // ---------------------------------------------------------------------------
    // Plugin metadata
    // ---------------------------------------------------------------------------

    public function getPluginName(): string
    {
        return 'SubtaskGenerator';
    }

    public function getPluginDescription(): string
    {
        return t('Generate subtasks from a task description using AI (provider backend supplied by the AiConnector plugin).');
    }

    public function getPluginAuthor(): string
    {
        return 'Carmelo Santana';
    }

    public function getPluginVersion(): string
    {
        return '1.4.1';
    }

    public function getPluginHomepage(): string
    {
        return 'https://github.com/carmelosantana/kanboard-subtask-generator';
    }

    public function getCompatibleVersion(): string
    {
        return '>=1.2.47';
    }
}
