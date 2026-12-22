<?php

declare(strict_types=1);

require_once __DIR__.'/Support/MediaAssetsAcceptanceTrait.php';

/**
 * E2E: with the published plugin, selecting a landing-page text component
 * must leave inline CKEditor able to open.
 */
final class MediaAssetsCkeditorCest
{
    use MediaAssetsAcceptanceTrait;

    public function _before(AcceptanceTester $I): void
    {
        $this->loginAsAdmin($I);
        $this->ensureMediaAssetsPluginEnabled($I);
    }

    public function landingPageTextOpensCkeditor(AcceptanceTester $I): void
    {
        $this->openPageBuilder($I);
        $I->waitForJS('return window.__lfMediaAssetsBasicInstalled === true && !!(window.__lfMediaAssetsEditor && window.__lfMediaAssetsEditor.getWrapper);', 15);
        $I->executeJS(<<<'JS'
            window.__lfMediaAssetsErrors = [];
            window.addEventListener('error', (event) => {
              window.__lfMediaAssetsErrors.push(String(event.message || ''));
            });
            const editor = window.__lfMediaAssetsEditor;
            const texts = editor.getWrapper().findType('text');
            if (!texts || !texts.length) {
              throw new Error('The landing page builder has no text component');
            }
            editor.select(texts[0]);
        JS);

        $errors = $I->executeJS('return window.__lfMediaAssetsErrors || [];');
        $I->assertIsArray($errors);
        foreach ($errors as $error) {
            $I->assertStringNotContainsString("reading 'type'", (string) $error);
        }

        $I->switchToIFrame('iframe.gjs-frame');
        $I->waitForElementVisible('body', AcceptanceTester::TIMEOUT);
        $I->doubleClick('(//*[normalize-space(text()) and not(self::script) and not(self::style) and not(self::html) and not(self::head) and not(self::body)])[1]');
        $I->waitForElementVisible('[contenteditable="true"]', AcceptanceTester::TIMEOUT);
        $I->switchToIFrame();

        $errors = $I->executeJS('return window.__lfMediaAssetsErrors || [];');
        $I->assertIsArray($errors);
        foreach ($errors as $error) {
            $I->assertStringNotContainsString("reading 'type'", (string) $error);
        }
    }
}
