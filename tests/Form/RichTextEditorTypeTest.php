<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\Profile\TodoDetailsType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

final class RichTextEditorTypeTest extends KernelTestCase
{
    public function testFormattingSurvivesButActiveContentAndRemoteImagesDoNot(): void
    {
        $form = self::getContainer()->get(FormFactoryInterface::class)
            ->create(TodoDetailsType::class)->get('description');
        $form->submit(<<<'HTML'
            <p onclick="alert(1)"><strong>404</strong><a href="javascript:alert(2)">link</a></p>
            <script>alert(3)</script>
            <img src="https://example.invalid/tracker" data-attachment="0123456789abcdef0123456789abcdef">
            <pre><code class="language-css">body { color: red }</code></pre>
            HTML);

        self::assertTrue($form->isValid());
        $content = $form->getData();
        self::assertStringContainsString('<strong>404</strong>', $content);
        self::assertStringContainsString('language-css', $content);
        self::assertStringContainsString('data-attachment="0123456789abcdef0123456789abcdef"', $content);
        self::assertStringNotContainsString('onclick', $content);
        self::assertStringNotContainsString('javascript:', $content);
        self::assertStringNotContainsString('<script', $content);
        self::assertStringNotContainsString('example.invalid', $content);
    }
}
