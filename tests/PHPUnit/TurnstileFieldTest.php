<?php

namespace WebbuildersGroup\Turnstile\Tests;

use SilverStripe\Dev\SapphireTest;
use WebbuildersGroup\Turnstile\Forms\TurnstileField;

class TurnstileFieldTest extends SapphireTest
{
    protected function setUp(): void
    {
        parent::setUp();

        // Class-level (default) keys — represent the "Managed" widget.
        TurnstileField::config()->set('site_key', 'MANAGED_SITE_KEY');
        TurnstileField::config()->set('secret_key', 'MANAGED_SECRET_KEY');
    }

    public function testSiteKeyFallsBackToConfig(): void
    {
        $field = TurnstileField::create('Captcha');
        $attributes = $field->getAttributes();

        $this->assertSame(
            'MANAGED_SITE_KEY',
            $attributes['data-sitekey'],
            'With no per-instance key, the field should use the class config site key'
        );
    }

    public function testSetSiteKeyOverridesConfig(): void
    {
        $field = TurnstileField::create('Captcha')
            ->setSiteKey('INVISIBLE_SITE_KEY');

        $attributes = $field->getAttributes();

        $this->assertSame(
            'INVISIBLE_SITE_KEY',
            $attributes['data-sitekey'],
            'A per-instance site key must override the class config'
        );
    }

    public function testTwoFieldsCanUseDifferentSiteKeys(): void
    {
        $managed = TurnstileField::create('ManagedCaptcha');
        $invisible = TurnstileField::create('InvisibleCaptcha')
            ->setSiteKey('INVISIBLE_SITE_KEY');

        $this->assertSame('MANAGED_SITE_KEY', $managed->getAttributes()['data-sitekey']);
        $this->assertSame('INVISIBLE_SITE_KEY', $invisible->getAttributes()['data-sitekey']);
    }

    public function testInvisibleFlagEmitsDataAttribute(): void
    {
        $field = TurnstileField::create('Captcha')->setInvisible();
        $attributes = $field->getAttributes();

        $this->assertArrayHasKey('data-invisible', $attributes);
        $this->assertSame('1', $attributes['data-invisible']);
    }

    public function testNoInvisibleAttributeByDefault(): void
    {
        $field = TurnstileField::create('Captcha');

        $this->assertArrayNotHasKey('data-invisible', $field->getAttributes());
    }

    public function testSizeIsOnlyEmittedWhenSet(): void
    {
        $field = TurnstileField::create('Captcha');
        $this->assertArrayNotHasKey('data-size', $field->getAttributes());

        $field->setSize('compact');
        $this->assertSame('compact', $field->getAttributes()['data-size']);
    }

    public function testInvisibleWidgetDoesNotEmitInvalidSize(): void
    {
        // Invisible mode must NOT produce data-size="invisible" — that value is
        // rejected by Cloudflare's turnstile.render().
        $field = TurnstileField::create('Captcha')->setInvisible();
        $attributes = $field->getAttributes();

        $this->assertArrayNotHasKey(
            'data-size',
            $attributes,
            'Invisible widgets must not emit a size attribute'
        );
    }
}
