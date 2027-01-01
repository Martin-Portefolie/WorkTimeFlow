<?php

declare(strict_types=1);

namespace App\Tests\Form;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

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
            $form = $container->get(FormFactoryInterface::class)->create(FormType::class);
            $token = $form->createView()->children['_token']->vars['value'];
            $form->submit($includeToken ? ['_token' => $token] : []);
            self::assertSame($accepted, $form->isValid());
        } finally {
            $requests->pop();
        }
    }
}
