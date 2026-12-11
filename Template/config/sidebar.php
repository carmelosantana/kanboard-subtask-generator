<li <?= $this->app->checkMenuSelection('SubtaskGeneratorSettingsController', '', 'SubtaskGenerator') ?>>
    <?= $this->url->link(t('Subtask Generator'), 'SubtaskGeneratorSettingsController', 'show', ['plugin' => 'SubtaskGenerator']) ?>
</li>
