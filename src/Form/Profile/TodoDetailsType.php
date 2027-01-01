<?php

declare(strict_types=1);

namespace App\Form\Profile;

use App\Form\RichTextEditorType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\UX\Dropzone\Form\DropzoneType;

final class TodoDetailsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('description', RichTextEditorType::class, [
                'label' => 'todo_details.description',
            ])
            ->add('attachments', DropzoneType::class, [
                'label' => 'todo_details.attachments',
                'required' => false,
                'multiple' => true,
                'placeholder' => 'todo_details.drop',
                'remove_label' => 'todo_details.remove',
                'accept_message' => 'todo_details.invalid',
                'max_files_message' => 'todo_details.too_many',
                'attr' => [
                    'accept' => '.pdf,.txt,.csv,.log,.png,.jpg,.jpeg',
                    'data-testid' => 'todo-attachments',
                ],
            ]);
    }
}
