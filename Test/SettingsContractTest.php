<?php

require_once 'tests/units/Base.php';

use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Plugin\SubtaskGenerator\Controller\SubtaskGeneratorSettingsController;
use Kanboard\Plugin\SubtaskGenerator\Plugin;
use KanboardTests\units\Base;

final class SettingsContractTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();
        (new Plugin($this->container))->initialize();
    }

    public function testSettingsRendersTheSettingsContract(): void
    {
        $this->container['userSession']->initialize($this->container['userModel']->getById(1));
        $this->assertTrue($this->container['configModel']->save(['sg_max_subtasks' => '12']));
        $this->container['memoryCache']->flush();
        $this->route('SubtaskGeneratorSettingsController', 'show', 'SubtaskGenerator');

        $html = '';
        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('html')->willReturnCallback(
            static function (string $body) use (&$html): void {
                $html = $body;
            }
        );
        $this->container['response'] = $response;
        (new SubtaskGeneratorSettingsController($this->container))->show();

        $this->assertSettingsContract($html, 'split', '#config-section .sidebar-content');

        $document = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $page = $document->querySelector('#config-section .sidebar-content [data-slot="settings-page"]');
        $intro = $page->querySelector('[data-slot="settings-intro"] a');
        $this->assertNotNull($intro);
        $this->assertSame('Open AI Connector settings', trim($intro->textContent));

        $form = $page->querySelector('form[data-settings-form]');
        $sections = $form->querySelectorAll('[data-slot="settings-section"]');
        $this->assertCount(1, $sections);
        $row = $sections->item(0)->querySelector('[data-slot="setting"]');
        $this->assertNotNull($row);
        $this->assertSame('xs', $row->getAttribute('data-width'));
        $label = $row->querySelector('label[for]');
        $this->assertNotNull($label);
        $input = $row->querySelector('[data-part="control"] input[type="number"][name="sg_max_subtasks"]');
        $this->assertNotNull($input);
        $this->assertSame($input->id, $label->getAttribute('for'));
        $this->assertSame('12', $input->getAttribute('value'));
        $this->assertSame('1', $input->getAttribute('min'));
        $this->assertSame('20', $input->getAttribute('max'));
        $this->assertFalse($input->classList->contains('form-text'));
        $this->assertSame($row->querySelector('[data-part="desc"]')->id, $input->getAttribute('aria-describedby'));

        $bar = $form->querySelector('[data-slot="save-bar"]');
        $state = $bar->querySelector('[data-part="state"][role="status"]');
        $this->assertNotNull($state);
        $this->assertSame('All changes saved', trim($state->textContent));
        $discard = $bar->querySelector('button[data-action="discard"]');
        $this->assertNotNull($discard);
        $this->assertSame('Discard', trim($discard->textContent));
        $this->assertCount(0, $form->querySelectorAll('a'));
    }

    public function testKitModulesRequestSettingsOnlyForTheSettingsController(): void
    {
        foreach ([
            ['SubtaskGeneratorSettingsController', 'show', 'SubtaskGenerator', ['settings']],
            ['SubtaskGeneratorSettingsController', 'save', 'SubtaskGenerator', ['settings']],
            ['GeneratorController', 'show', 'SubtaskGenerator', []],
            ['DashboardController', 'show', '', []],
            ['SubtaskGeneratorSettingsController', 'show', 'OtherPlugin', []],
        ] as [$controller, $action, $plugin, $expected]) {
            $this->route($controller, $action, $plugin);
            $router = $this->container['router'];
            $requested = [];
            $this->container['hook']->merge('kit:modules', $requested, [$router->getController(), $router->getPlugin() ?: null]);
            $this->assertSame($expected, $requested, "$controller::$action ($plugin)");
        }
    }

    private function route(string $controller, string $action, string $plugin): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/index.php', 'PHP_SELF' => '/index.php'],
            ['controller' => $controller, 'action' => $action, 'plugin' => $plugin]
        );
        $this->container['router']->dispatch();
    }

    private function assertSettingsContract(string $html, string $layout, string $contentSelector): void
    {
        $document = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $content = $document->querySelector($contentSelector);
        $this->assertNotNull($content);
        $pages = $content->querySelectorAll('[data-slot="settings-page"]');
        $this->assertCount(1, $pages);
        $page = $pages->item(0);
        $this->assertContains($layout, ['split', 'indexed']);
        $this->assertSame($layout, $page->getAttribute('data-layout'));

        $forms = $content->querySelectorAll('form[data-settings-form]');
        $this->assertCount(1, $forms);
        $form = $forms->item(0);
        $this->assertTrue($page->contains($form));
        $bars = $content->querySelectorAll('[data-slot="save-bar"]');
        $this->assertCount(1, $bars);
        $bar = $bars->item(0);
        $this->assertTrue($form->contains($bar));
        $this->assertTrue($bar->classList->contains('form-actions'));
        $submit = $bar->querySelector('button[type="submit"]');
        $this->assertNotNull($submit);
        $this->assertSame('Save', trim($submit->textContent));

        $settings = $page->querySelectorAll('[data-slot="setting"]');
        $this->assertGreaterThan(0, $settings->length);
        foreach ($settings as $setting) {
            $description = $setting->querySelector('[data-part="desc"].form-help');
            $this->assertNotNull($description);
            $this->assertNotSame('', trim($description->textContent));
            $width = $setting->getAttribute('data-width');
            $widthOptional = in_array($setting->getAttribute('data-kind'), ['toggle', 'action', 'readonly'], true);
            if (!$widthOptional || $setting->hasAttribute('data-width')) {
                $this->assertContains($width, ['xs', 'sm', 'md', 'lg', 'full']);
            }
        }

        foreach ($content->querySelectorAll('label[for]') as $label) {
            $id = $label->getAttribute('for');
            $this->assertNotNull($document->getElementById($id), 'Missing control for label targeting ' . $id);
        }
        $this->assertCount(0, $content->querySelectorAll('[style]'));
    }
}
