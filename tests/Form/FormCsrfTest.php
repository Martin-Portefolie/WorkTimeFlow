<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\Profile\TodoDetailsType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\CsrfToken;

final class FormCsrfTest extends KernelTestCase
{
    public static function submissions(): iterable
    {
        yield 'same origin with form token' => ['https://workspace.test', true, true];
        yield 'same origin without token' => ['https://workspace.test', false, false];
        yield 'foreign origin with form token' => ['https://other.test', true, false];
    }

    #[DataProvider('submissions')]
    public function testDefaultFormProtection(string $origin, bool $includeToken, bool $accepted): void
    {
        $container = self::getContainer();
        $requests = $container->get(RequestStack::class);
        $request = Request::create('https://workspace.test/', 'POST');
        $request->headers->set('Origin', $origin);
        $requests->push($request);

        try {
            // Symfony 8.2 applies the default token ID to autoconfigured application form types.
            $form = $container->get(FormFactoryInterface::class)->create(TodoDetailsType::class);
            $token = $form->createView()->children['_token']->vars['value'];
            $data = ['description' => 'Check the project dashboard'];
            if ($includeToken) {
                $data['_token'] = $token;
            }
            $form->submit($data);
            self::assertSame($accepted, $form->isValid());
            if (!$accepted) {
                self::assertCount(1, $form->getErrors(true));
                self::assertInstanceOf(CsrfToken::class, $form->getErrors()[0]->getCause());
            }
        } finally {
            $requests->pop();
        }
    }
}
