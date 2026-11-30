<?php

require_once 'tests/units/Base.php';

use Kanboard\Core\Http\Request;
use Kanboard\Plugin\SubtaskGenerator\Plugin;
use KanboardTests\units\Base;
use Symfony\Contracts\EventDispatcher\Event;

final class HarborTokensTest extends Base
{
    public function testTemplatesHaveNoStaticStyle(): void
    {
        $templates = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../Template'));
        foreach ($templates as $template) {
            if ($template->getExtension() !== 'php') {
                continue;
            }
            $html = file_get_contents($template->getPathname());
            preg_match_all(
                '~(?<![\w-])style\s*=\s*["\x27](?!--[\w-]+:\s*<\?=)~i',
                $html,
                $matches
            );
            $this->assertSame([], $matches[0], $template->getPathname());
        }
    }

    public function testModalVisibilityUsesHiddenWithoutRuntimeStyles(): void
    {
        $html = $this->container['template']->render('SubtaskGenerator:generator/modal', [
            'task' => ['id' => 1],
            'sg_prompt' => 'Draft subtasks',
        ]);
        $document = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
        foreach (['sg-results', 'sg-error', 'sg-loading'] as $id) {
            $this->assertNotNull($document->querySelector("#{$id}[hidden]"), $id);
        }

        $script = file_get_contents(__DIR__ . '/../Assets/js/subtask-generator.js');
        $this->assertDoesNotMatchRegularExpression('~\.style\s*\.|<style\b~i', $script);
    }

    /** @dataProvider assetRoutes */
    public function testAssetsLoadOnlyOnOwnRoutes(string $controller, string $action, string $plugin, bool $loads): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/index.php', 'PHP_SELF' => '/index.php'],
            ['controller' => $controller, 'action' => $action, 'plugin' => $plugin]
        );
        // Core loads plugins before routing, then dispatches app.bootstrap for the resolved route.
        (new Plugin($this->container))->initialize();
        $this->container['router']->dispatch();
        $this->container['dispatcher']->dispatch(new Event(), 'app.bootstrap');

        foreach (['js', 'css'] as $type) {
            $html = $this->container['helper']->hook->asset($type, 'template:layout:' . $type);
            $path = "plugins/SubtaskGenerator/Assets/$type/subtask-generator.$type";
            $this->assertSame($loads ? 1 : 0, substr_count($html, $path), $path);
        }
    }

    public static function assetRoutes(): array
    {
        return [
            'task' => ['TaskViewController', 'show', '', true],
            'task activity' => ['ActivityController', 'task', '', true],
            'task comment' => ['CommentController', 'create', '', true],
            'task email' => ['TaskMailController', 'create', '', true],
            'task comment email' => ['CommentMailController', 'create', '', true],
            'modal' => ['GeneratorController', 'show', 'SubtaskGenerator', true],
            'generate' => ['GeneratorController', 'generate', 'SubtaskGenerator', true],
            'create' => ['GeneratorController', 'create', 'SubtaskGenerator', true],
            'dashboard' => ['DashboardController', 'show', '', false],
            'project activity' => ['ActivityController', 'project', '', false],
            'public task' => ['TaskViewController', 'readonly', '', false],
            'settings' => ['SubtaskGeneratorSettingsController', 'show', 'SubtaskGenerator', false],
            'another plugin' => ['GeneratorController', 'show', 'OtherPlugin', false],
        ];
    }
}
