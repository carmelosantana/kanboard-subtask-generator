<div class="page-header">
    <h2><?= t('Subtask Generator — Settings') ?></h2>
</div>

<div data-slot="settings-page" data-layout="split">
    <div data-slot="settings-intro">
        <p>
            <?= t('Provider setup (Anthropic, OpenAI, Grok, Gemini, Mistral, Ollama, …) now lives in the AI Connector plugin.') ?>
            <?= $this->url->link(t('Open AI Connector settings'), 'AiConnectorSettingsController', 'show', ['plugin' => 'AiConnector']) ?>
        </p>
    </div>

    <form method="post" data-settings-form
          action="<?= $this->url->href('SubtaskGeneratorSettingsController', 'save', ['plugin' => 'SubtaskGenerator']) ?>">
        <?= $this->form->csrf() ?>

        <section data-slot="settings-section">
            <header><h3><?= t('Generation Limits') ?></h3></header>
            <div data-part="body">
                <div data-slot="setting" data-width="xs">
                    <?= $this->form->label(t('Maximum subtasks to generate'), 'sg_max_subtasks') ?>
                    <p class="form-help" data-part="desc" id="sg-max-subtasks-desc">
                        <?= t('Maximum number of subtasks the AI may suggest (1–20). Default: 8.') ?>
                    </p>
                    <div data-part="control">
                        <input type="number" name="sg_max_subtasks" id="form-sg_max_subtasks"
                               value="<?= (int) $sg_max_subtasks ?>" min="1" max="20" aria-describedby="sg-max-subtasks-desc">
                        <p data-part="error" id="sg-max-subtasks-error" hidden></p>
                    </div>
                </div>
            </div>
        </section>

        <div class="form-actions" data-slot="save-bar">
            <span data-part="state" role="status"><?= t('All changes saved') ?></span>
            <button type="reset" class="btn" data-action="discard"><?= t('Discard') ?></button>
            <button type="submit" class="btn btn-blue"><?= t('Save') ?></button>
        </div>
    </form>
</div>
